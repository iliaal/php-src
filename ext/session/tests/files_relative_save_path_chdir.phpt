--TEST--
Relative session.save_path stays anchored to the directory where the handler opened it after chdir()
--EXTENSIONS--
session
--INI--
session.use_cookies=0
session.cache_limiter=
session.gc_probability=0
session.use_strict_mode=0
--FILE--
<?php
$base = __DIR__ . '/files_relative_save_path_chdir';
mkdir($base . '/a/sessions', 0777, true);
mkdir($base . '/b/sessions', 0777, true);
file_put_contents($base . '/b/sessions/sess_relativechdir1', 'other directory');

chdir($base . '/a');
session_save_path('sessions');
session_id('relativechdir1');
session_start();
$_SESSION['x'] = 1;

chdir($base . '/b');
echo "destroy: ";
var_dump(session_destroy());
echo "opened directory file removed: ";
var_dump(!file_exists($base . '/a/sessions/sess_relativechdir1'));
echo "other directory file kept: ";
var_dump(file_exists($base . '/b/sessions/sess_relativechdir1'));
?>
--CLEAN--
<?php
$base = __DIR__ . '/files_relative_save_path_chdir';
@unlink($base . '/a/sessions/sess_relativechdir1');
@unlink($base . '/b/sessions/sess_relativechdir1');
@rmdir($base . '/a/sessions');
@rmdir($base . '/b/sessions');
@rmdir($base . '/a');
@rmdir($base . '/b');
@rmdir($base);
?>
--EXPECT--
destroy: bool(true)
opened directory file removed: bool(true)
other directory file kept: bool(true)
