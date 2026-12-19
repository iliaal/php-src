--TEST--
Files session handler keeps every session it opened locked until it closes
--EXTENSIONS--
session
--SKIPIF--
<?php
include __DIR__ . '/../skipif.inc';
if (PHP_OS_FAMILY === 'Windows') {
    die('skip a second descriptor in this process does not probe a Windows file lock');
}
if (PHP_OS_FAMILY === 'Solaris') {
    die('skip fcntl() locks are per-process on Solaris');
}
?>
--INI--
session.gc_probability=0
session.use_strict_mode=0
session.use_cookies=0
session.cache_limiter=
session.save_handler=files
--FILE--
<?php
$base = __DIR__ . '/files_per_key_lock';
@mkdir($base);
file_put_contents("$base/sess_ownid123", 'v|s:3:"own";');
file_put_contents("$base/sess_otherid123", 'v|s:5:"other";');
file_put_contents("$base/sess_neverid123", 'v|s:5:"never";');
session_save_path($base);

function locked(string $base, string $id): bool {
    $fp = fopen("$base/sess_$id", 'r+');
    $got = flock($fp, LOCK_EX | LOCK_NB);
    if ($got) {
        flock($fp, LOCK_UN);
    }
    fclose($fp);
    return !$got;
}

class Handler extends SessionHandler {}
$handler = new Handler;
session_set_save_handler($handler, true);
session_id('ownid123');
session_start();
echo "own locked after start: ";
var_dump(locked($base, 'ownid123'));

echo "other data: ";
var_dump($handler->read('otherid123'));
echo "own still locked, other locked: ";
var_dump(locked($base, 'ownid123'), locked($base, 'otherid123'));

var_dump($handler->write('thirdid123', 'third-data'));
echo "all three locked after third write: ";
var_dump(locked($base, 'ownid123'), locked($base, 'otherid123'), locked($base, 'thirdid123'));

var_dump($handler->destroy('otherid123'));
echo "other gone, own and third still locked: ";
var_dump(!file_exists("$base/sess_otherid123"), locked($base, 'ownid123'), locked($base, 'thirdid123'));

echo "own data through its own descriptor: ";
var_dump($handler->read('ownid123'));

touch("$base/sess_thirdid123", time() - 5000);
echo "gc removed third: ";
var_dump($handler->gc(100), !file_exists("$base/sess_thirdid123"));
var_dump($handler->write('thirdid123', 'recreated'));
echo "third recreated and locked, own still locked: ";
var_dump(file_get_contents("$base/sess_thirdid123"), locked($base, 'thirdid123'), locked($base, 'ownid123'));

set_error_handler(fn() => true);
echo "invalid key refused, own still locked: ";
var_dump($handler->read('../bad'), locked($base, 'ownid123'));
restore_error_handler();

link("$base/sess_ownid123", "$base/sess_aliasid123");
echo "alias reads the same file without hanging: ";
var_dump($handler->read('aliasid123'));
var_dump($handler->destroy('aliasid123'));
echo "alias gone, own still locked: ";
var_dump(!file_exists("$base/sess_aliasid123"), locked($base, 'ownid123'));

var_dump($handler->destroy('ownid123'));
var_dump($handler->destroy('thirdid123'));
var_dump($handler->destroy('neverid123'));
echo "never-opened session destroyed too: ";
var_dump(!file_exists("$base/sess_neverid123"));

var_dump($handler->write('ownid123', 'own-again'), $handler->write('thirdid123', 'third-again'));
echo "both locked again: ";
var_dump(locked($base, 'ownid123'), locked($base, 'thirdid123'));
session_abort();
echo "close released both: ";
var_dump(locked($base, 'ownid123'), locked($base, 'thirdid123'));
?>
--CLEAN--
<?php
$base = __DIR__ . '/files_per_key_lock';
foreach (glob("$base/sess_*") ?: [] as $file) {
    unlink($file);
}
@rmdir($base);
?>
--EXPECT--
own locked after start: bool(true)
other data: string(14) "v|s:5:"other";"
own still locked, other locked: bool(true)
bool(true)
bool(true)
all three locked after third write: bool(true)
bool(true)
bool(true)
bool(true)
other gone, own and third still locked: bool(true)
bool(true)
bool(true)
own data through its own descriptor: string(12) "v|s:3:"own";"
gc removed third: int(1)
bool(true)
bool(true)
third recreated and locked, own still locked: string(9) "recreated"
bool(true)
bool(true)
invalid key refused, own still locked: bool(false)
bool(true)
alias reads the same file without hanging: string(12) "v|s:3:"own";"
bool(true)
alias gone, own still locked: bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
never-opened session destroyed too: bool(true)
bool(true)
bool(true)
both locked again: bool(true)
bool(true)
close released both: bool(false)
bool(false)
