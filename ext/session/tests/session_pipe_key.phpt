--TEST--
session_write_close() does not overwrite the stored session when a key contains the delimiter
--EXTENSIONS--
session
--SKIPIF--
<?php include('skipif.inc'); ?>
--INI--
session.use_cookies=0
session.cache_limiter=
session.save_handler=files
session.serialize_handler=php
session.gc_probability=0
session.use_strict_mode=0
--FILE--
<?php
ob_start();
$dir = __DIR__ . '/session_pipe_key';
@mkdir($dir);
session_save_path($dir);
session_id('pipekey');
session_start();
$_SESSION['user'] = 'alice';
session_write_close();
$file = $dir . '/sess_pipekey';
$before = file_get_contents($file);

session_start();
$_SESSION['c|d'] = 1;
var_dump(session_write_close());
var_dump(file_get_contents($file) === $before);

session_start();
$_SESSION['a|b'] = 1;
var_dump(session_regenerate_id(false));
var_dump(file_get_contents($file) === $before);
var_dump(session_status() === PHP_SESSION_NONE);

session_id('pipekey');
session_start();
var_dump($_SESSION);
$_SESSION = [];
var_dump(session_write_close());
var_dump(file_get_contents($file));
?>
--CLEAN--
<?php
$dir = __DIR__ . '/session_pipe_key';
foreach (glob($dir . '/sess_*') ?: [] as $file) {
    unlink($file);
}
@rmdir($dir);
?>
--EXPECTF--
Warning: session_write_close(): Failed to write session data. Data contains invalid key "c|d" in %s on line %d
bool(true)
bool(true)

Warning: session_regenerate_id(): Failed to write session data. Data contains invalid key "a|b" in %s on line %d
bool(false)
bool(true)
bool(true)
array(1) {
  ["user"]=>
  string(5) "alice"
}
bool(true)
string(0) ""
