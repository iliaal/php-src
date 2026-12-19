--TEST--
Relative session.save_path with .. after a symlinked parent resolves the symlink instead of collapsing the path textually
--EXTENSIONS--
session
--SKIPIF--
<?php
if (PHP_OS_FAMILY === 'Windows') {
    die('skip symlink() needs privileges that Windows CI does not grant');
}
?>
--INI--
session.use_cookies=0
session.cache_limiter=
session.gc_probability=0
session.use_strict_mode=0
--FILE--
<?php
$base = __DIR__ . '/files_relative_save_path_symlink';
mkdir($base . '/real/deep', 0777, true);
mkdir($base . '/real/sessions', 0777, true);
mkdir($base . '/a/sessions', 0777, true);
mkdir($base . '/b/real/deep', 0777, true);
mkdir($base . '/b/real/sessions', 0777, true);
symlink($base . '/real/deep', $base . '/a/link');
symlink($base . '/b/real/deep', $base . '/b/link');
file_put_contents($base . '/b/real/sessions/sess_relativesymlink1', 'other directory');

chdir($base . '/a');
session_save_path('link/../sessions');
session_id('relativesymlink1');
session_start();
$_SESSION['x'] = 1;
echo "session file in the symlink target: ";
var_dump(file_exists($base . '/real/sessions/sess_relativesymlink1'));
echo "no session file in the textually collapsed directory: ";
var_dump(!file_exists($base . '/a/sessions/sess_relativesymlink1'));

chdir($base . '/b');
echo "destroy: ";
var_dump(session_destroy());
echo "opened directory file removed: ";
var_dump(!file_exists($base . '/real/sessions/sess_relativesymlink1'));
echo "other directory file kept: ";
var_dump(file_exists($base . '/b/real/sessions/sess_relativesymlink1'));
?>
--CLEAN--
<?php
$base = __DIR__ . '/files_relative_save_path_symlink';
@unlink($base . '/real/sessions/sess_relativesymlink1');
@unlink($base . '/a/sessions/sess_relativesymlink1');
@unlink($base . '/b/real/sessions/sess_relativesymlink1');
@unlink($base . '/a/link');
@unlink($base . '/b/link');
@rmdir($base . '/real/sessions');
@rmdir($base . '/real/deep');
@rmdir($base . '/real');
@rmdir($base . '/a/sessions');
@rmdir($base . '/a');
@rmdir($base . '/b/real/sessions');
@rmdir($base . '/b/real/deep');
@rmdir($base . '/b/real');
@rmdir($base . '/b');
@rmdir($base);
?>
--EXPECT--
session file in the symlink target: bool(true)
no session file in the textually collapsed directory: bool(true)
destroy: bool(true)
opened directory file removed: bool(true)
other directory file kept: bool(true)
