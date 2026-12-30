--TEST--
Files create_sid() must fail when the save path directory is not writable
--EXTENSIONS--
session
--SKIPIF--
<?php
if (PHP_OS_FAMILY === 'Windows') {
    die('skip directory permissions do not work this way on Windows');
}
$dir = __DIR__ . '/session_files_create_sid_readonly_save_path_skip';
@mkdir($dir);
chmod($dir, 0555);
$writable = is_writable($dir);
chmod($dir, 0755);
@rmdir($dir);
if ($writable) {
    die('skip running as a user who can write to a read-only directory');
}
?>
--INI--
session.save_handler=files
session.gc_probability=0
session.use_cookies=0
session.cache_limiter=
--FILE--
<?php
ob_start();

$base = __DIR__ . '/session_files_create_sid_readonly_save_path';
mkdir($base, 0777, true);
ini_set('session.save_path', $base);
chmod($base, 0555);
echo 'read-only start: ';
var_dump(session_start());
chmod($base, 0755);
?>
--CLEAN--
<?php
$base = __DIR__ . '/session_files_create_sid_readonly_save_path';
@chmod($base, 0755);
@rmdir($base);
?>
--EXPECTF--
read-only start: 
Warning: session_start(): Failed to create session ID: files (path: %s) in %s on line %d
bool(false)
