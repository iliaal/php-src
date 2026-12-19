--TEST--
session GC keeps collecting when a notice handler aborts the session
--EXTENSIONS--
session
--SKIPIF--
<?php
include __DIR__ . '/../skipif.inc';
$probe = __DIR__ . '/gc_notice_handler_probe';
@mkdir($probe);
chmod($probe, 0000);
$unreadable = @scandir($probe) === false;
chmod($probe, 0700);
@rmdir($probe);
if (!$unreadable) {
    die('skip cannot make a directory unreadable');
}
?>
--INI--
session.gc_probability=0
session.gc_maxlifetime=10
session.use_strict_mode=0
--FILE--
<?php
$base = __DIR__ . '/gc_notice_handler_aborts';
@mkdir("$base/a", 0777, true);
file_put_contents("$base/a/sess_aexpired", 'x');
touch("$base/a/sess_aexpired", time() - 1000);
foreach (range('b', 'k') as $dir) {
    @mkdir("$base/$dir");
    chmod("$base/$dir", 0000);
}

session_save_path("1;$base");
session_id('a0000000000000000000000000');
session_start();

$notices = 0;
set_error_handler(function () use (&$notices) {
    $notices++;
    if ($notices === 1) {
        echo "abort in notice handler: ";
        var_dump(session_abort());
    }
    return true;
}, E_NOTICE);
$result = session_gc();
restore_error_handler();

echo "notices: $notices\n";
echo "session_gc() return value: ";
var_dump($result);
echo "expired file removed: ";
var_dump(!file_exists("$base/a/sess_aexpired"));
echo "session is none: ";
var_dump(session_status() === PHP_SESSION_NONE);
?>
--CLEAN--
<?php
$base = __DIR__ . '/gc_notice_handler_aborts';
foreach (range('b', 'k') as $dir) {
    @chmod("$base/$dir", 0700);
    @rmdir("$base/$dir");
}
@unlink("$base/a/sess_aexpired");
@unlink("$base/a/sess_a0000000000000000000000000");
@rmdir("$base/a");
@rmdir($base);
?>
--EXPECT--
abort in notice handler: bool(true)
notices: 10
session_gc() return value: int(1)
expired file removed: bool(true)
session is none: bool(true)
