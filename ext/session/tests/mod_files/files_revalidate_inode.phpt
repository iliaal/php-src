--TEST--
files session handler reopens a session file replaced during the request
--EXTENSIONS--
session
--SKIPIF--
<?php
include(__DIR__ . '/../skipif.inc');
if (PHP_OS_FAMILY === 'Windows') {
    die('skip an open file cannot be unlinked on Windows');
}
?>
--INI--
session.gc_probability=0
session.use_strict_mode=0
session.use_cookies=0
session.cache_limiter=
--FILE--
<?php
ob_start();
$base = __DIR__ . '/files_revalidate_inode';
mkdir("$base/one/sessions", 0777, true);
mkdir("$base/two/sessions", 0777, true);
mkdir("$base/real/sessions", 0777, true);
mkdir("$base/real/sub");
symlink("$base/real/sub", "$base/link");
session_save_path($base);

session_id('replaced');
session_start();
$_SESSION['v'] = 'before';
unlink("$base/sess_replaced");
file_put_contents("$base/sess_replaced", 'NEW-INODE');
$_SESSION['v'] = 'written';
session_write_close();
echo "replaced: ", file_get_contents("$base/sess_replaced"), "\n";

session_id('removed');
session_start();
unlink("$base/sess_removed");
$_SESSION['v'] = 'written';
session_write_close();
echo "removed: ", file_get_contents("$base/sess_removed"), "\n";

session_id('removed');
session_start();
unlink("$base/sess_removed");
file_put_contents("$base/sess_removed", 'NEW-INODE');
session_write_close();
echo "lazy: ", file_get_contents("$base/sess_removed"), "\n";

chdir("$base/one");
session_save_path('sessions');
session_id('relative');
session_start();
$_SESSION['v'] = 'written';
chdir("$base/two");
session_write_close();
echo "relative: ", file_get_contents("$base/one/sessions/sess_relative"), "\n";
echo "relative decoy: ";
var_dump(file_exists("$base/two/sessions/sess_relative"));

chdir("$base/one");
session_id('relocated');
session_start();
unlink("$base/one/sessions/sess_relocated");
file_put_contents("$base/one/sessions/sess_relocated", 'NEW-INODE');
chdir("$base/two");
$_SESSION['v'] = 'written';
session_write_close();
echo "relocated: ", file_get_contents("$base/one/sessions/sess_relocated"), "\n";
echo "relocated decoy: ";
var_dump(file_exists("$base/two/sessions/sess_relocated"));

session_save_path("$base/link/../sessions");
session_id('dotted');
session_start();
$_SESSION['v'] = 'written';
session_write_close();
echo "dotted: ", file_get_contents("$base/real/sessions/sess_dotted"), "\n";
?>
--CLEAN--
<?php
$base = __DIR__ . '/files_revalidate_inode';
foreach (glob("$base/sess_*") ?: [] as $file) {
    unlink($file);
}
foreach (['one', 'two', 'real'] as $dir) {
    foreach (glob("$base/$dir/sessions/sess_*") ?: [] as $file) {
        unlink($file);
    }
    @rmdir("$base/$dir/sessions");
}
@unlink("$base/link");
@rmdir("$base/real/sub");
@rmdir("$base/one");
@rmdir("$base/two");
@rmdir("$base/real");
@rmdir($base);
?>
--EXPECT--
replaced: v|s:7:"written";
removed: v|s:7:"written";
lazy: v|s:7:"written";
relative: v|s:7:"written";
relative decoy: bool(false)
relocated: v|s:7:"written";
relocated decoy: bool(false)
dotted: v|s:7:"written";
