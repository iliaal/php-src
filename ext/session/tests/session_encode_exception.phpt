--TEST--
session_write_close() does not overwrite the stored session when serialization throws
--EXTENSIONS--
session
--SKIPIF--
<?php include('skipif.inc'); ?>
--INI--
session.use_cookies=0
session.cache_limiter=
session.save_handler=files
session.gc_probability=0
session.use_strict_mode=0
--FILE--
<?php
ob_start();
class Thrower {
    public function __serialize(): array {
        throw new Exception('db down');
    }
}

$dir = __DIR__ . '/session_encode_exception';
@mkdir($dir);
session_save_path($dir);

foreach (['php', 'php_binary', 'php_serialize'] as $i => $codec) {
    ini_set('session.serialize_handler', $codec);
    session_id('encodeexception' . $i);
    session_start();
    $_SESSION['user'] = 'alice';
    session_write_close();
    $file = $dir . '/sess_encodeexception' . $i;
    $before = file_get_contents($file);

    session_start();
    $_SESSION['cb'] = function () {};
    $_SESSION['y'] = 1;
    try {
        session_write_close();
    } catch (Exception $e) {
        echo $codec, ': ', $e::class, ': ', $e->getMessage(), "\n";
    }
    var_dump(file_get_contents($file) === $before);
    session_start();
    var_dump($_SESSION);
    session_write_close();
}

ini_set('session.serialize_handler', 'php');
session_id('encodeexceptionthrower');
session_start();
$_SESSION['user'] = 'alice';
session_write_close();
$file = $dir . '/sess_encodeexceptionthrower';
$before = file_get_contents($file);
session_start();
$_SESSION['t'] = new Thrower;
$_SESSION['y'] = 1;
try {
    session_write_close();
} catch (Exception $e) {
    echo 'thrower: ', $e::class, ': ', $e->getMessage(), "\n";
}
var_dump(file_get_contents($file) === $before);

session_id('encodeexceptionregen');
session_start();
$_SESSION['user'] = 'alice';
session_write_close();
$file = $dir . '/sess_encodeexceptionregen';
$before = file_get_contents($file);
session_start();
$_SESSION['cb'] = function () {};
$_SESSION['y'] = 1;
try {
    session_regenerate_id(false);
} catch (Exception $e) {
    echo 'regenerate: ', $e::class, ': ', $e->getMessage(), "\n";
}
var_dump(file_get_contents($file) === $before);
var_dump(session_status() === PHP_SESSION_NONE);
?>
--CLEAN--
<?php
$dir = __DIR__ . '/session_encode_exception';
foreach (glob($dir . '/sess_*') ?: [] as $file) {
    unlink($file);
}
@rmdir($dir);
?>
--EXPECT--
php: Exception: Serialization of 'Closure' is not allowed
bool(true)
array(1) {
  ["user"]=>
  string(5) "alice"
}
php_binary: Exception: Serialization of 'Closure' is not allowed
bool(true)
array(1) {
  ["user"]=>
  string(5) "alice"
}
php_serialize: Exception: Serialization of 'Closure' is not allowed
bool(true)
array(1) {
  ["user"]=>
  string(5) "alice"
}
thrower: Exception: db down
bool(true)
regenerate: Exception: Serialization of 'Closure' is not allowed
bool(true)
bool(true)
