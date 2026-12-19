--TEST--
session GC closes its directories when a notice handler bails out
--EXTENSIONS--
session
zend_test
--SKIPIF--
<?php
include __DIR__ . '/../skipif.inc';
if (PHP_OS_FAMILY !== 'Linux' || !is_dir('/proc/self/fd')) {
    die('skip requires /proc/self/fd');
}
$probe = __DIR__ . '/gc_bailout_probe';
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
$base = realpath(__DIR__) . '/gc_bailout_closes';
@mkdir("$base/a/0", 0777, true);
@mkdir("$base/x/y", 0777, true);
chmod("$base/x/y", 0000);

register_shutdown_function(function () use ($base) {
    $open = 0;
    foreach (scandir('/proc/self/fd') as $fd) {
        $target = @readlink("/proc/self/fd/$fd");
        if ($target === $base || $target === "$base/x") {
            $open++;
        }
    }
    echo "open GC directories: $open\n";
});

session_save_path("2;$base");
session_id('a0000000000000000000000000');
session_start();
set_error_handler(function () {
    zend_trigger_bailout();
    return true;
}, E_NOTICE);
session_gc();
echo "unreachable\n";
?>
--CLEAN--
<?php
$base = realpath(__DIR__) . '/gc_bailout_closes';
@chmod("$base/x/y", 0700);
@rmdir("$base/x/y");
@rmdir("$base/x");
@unlink("$base/a/0/sess_a0000000000000000000000000");
@rmdir("$base/a/0");
@rmdir("$base/a");
@rmdir($base);
?>
--EXPECTF--
Fatal error: Bailout in %s on line %d
open GC directories: 0
