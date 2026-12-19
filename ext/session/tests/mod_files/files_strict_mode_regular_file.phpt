--TEST--
files session strict mode regenerates an ID whose file is not a regular file
--EXTENSIONS--
session
--SKIPIF--
<?php
include(__DIR__ . '/../skipif.inc');
$probe = __DIR__ . '/files_strict_mode_regular_file_probe';
@file_put_contents($probe, 'probe');
$ok = @symlink($probe, "$probe.lnk");
@unlink("$probe.lnk");
@unlink($probe);
if (!$ok) {
    die('skip cannot create symlinks, so the symlinked session file cannot be planted');
}
?>
--INI--
session.gc_probability=0
session.gc_maxlifetime=10
session.use_strict_mode=1
session.use_cookies=0
session.cache_limiter=
--FILE--
<?php
ob_start();
$base = __DIR__ . '/files_strict_mode_regular_file';
mkdir("$base/sess_directory", 0777, true);
file_put_contents("$base/target", 'v|s:6:"target";');
symlink("$base/target", "$base/sess_symlinked");
file_put_contents("$base/sess_normal", 'v|s:6:"normal";');
file_put_contents("$base/sess_emptyfile", '');
file_put_contents("$base/sess_expired", 'v|s:7:"expired";');
touch("$base/sess_expired", time() - 100000);
session_save_path($base);

session_id('directory');
echo "directory start: ";
var_dump(session_start());
echo "directory regenerated: ";
var_dump(session_id() !== 'directory');
session_write_close();

session_id('symlinked');
echo "symlink start: ";
var_dump(session_start());
echo "symlink regenerated: ";
var_dump(session_id() !== 'symlinked');
session_write_close();

session_id('normal');
echo "normal start: ";
var_dump(session_start());
echo "normal kept: ";
var_dump(session_id() === 'normal');
echo "normal data: ", $_SESSION['v'], "\n";
session_write_close();

session_id('emptyfile');
echo "empty start: ";
var_dump(session_start());
echo "empty kept: ";
var_dump(session_id() === 'emptyfile');
session_write_close();

session_id('expired');
echo "expired start: ";
var_dump(session_start());
echo "expired kept: ";
var_dump(session_id() === 'expired');
echo "expired data: ", $_SESSION['v'], "\n";
session_write_close();
?>
--CLEAN--
<?php
$base = __DIR__ . '/files_strict_mode_regular_file';
foreach (glob("$base/sess_*") ?: [] as $file) {
    if (is_link($file) || is_file($file)) {
        unlink($file);
    }
}
@rmdir("$base/sess_directory");
@unlink("$base/target");
@rmdir($base);
?>
--EXPECT--
directory start: bool(true)
directory regenerated: bool(true)
symlink start: bool(true)
symlink regenerated: bool(true)
normal start: bool(true)
normal kept: bool(true)
normal data: normal
empty start: bool(true)
empty kept: bool(true)
expired start: bool(true)
expired kept: bool(true)
expired data: expired
