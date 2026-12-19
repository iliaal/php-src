--TEST--
files session strict mode checks the real directory under a symlinked parent with ..
--EXTENSIONS--
session
--SKIPIF--
<?php
include(__DIR__ . '/../skipif.inc');
if (PHP_OS_FAMILY === 'Windows') {
    die('skip Windows resolves .. after a reparse point differently');
}
?>
--INI--
session.gc_probability=0
session.use_strict_mode=1
session.use_cookies=0
session.cache_limiter=
--FILE--
<?php
ob_start();
$base = __DIR__ . '/files_strict_mode_symlinked_parent';
mkdir("$base/real/sessions", 0777, true);
mkdir("$base/real/sub");
symlink("$base/real/sub", "$base/link");
file_put_contents("$base/real/sessions/sess_dotted", 'v|s:6:"dotted";');
mkdir("$base/real/sessions/sess_directory");

session_save_path("$base/link/../sessions");
session_id('directory');
echo "directory start: ";
var_dump(session_start());
echo "directory regenerated: ";
var_dump(session_id() !== 'directory');
session_write_close();

session_id('dotted');
echo "absolute start: ";
var_dump(session_start());
echo "absolute kept: ";
var_dump(session_id() === 'dotted');
echo "absolute data: ", $_SESSION['v'], "\n";
session_write_close();

chdir($base);
session_save_path('link/../sessions');
session_id('dotted');
echo "relative start: ";
var_dump(session_start());
echo "relative kept: ";
var_dump(session_id() === 'dotted');
session_write_close();
?>
--CLEAN--
<?php
$base = __DIR__ . '/files_strict_mode_symlinked_parent';
foreach (glob("$base/real/sessions/sess_*") ?: [] as $file) {
    if (is_file($file)) {
        unlink($file);
    }
}
@rmdir("$base/real/sessions/sess_directory");
@unlink("$base/link");
@rmdir("$base/real/sessions");
@rmdir("$base/real/sub");
@rmdir("$base/real");
@rmdir($base);
?>
--EXPECT--
directory start: bool(true)
directory regenerated: bool(true)
absolute start: bool(true)
absolute kept: bool(true)
absolute data: dotted
relative start: bool(true)
relative kept: bool(true)
