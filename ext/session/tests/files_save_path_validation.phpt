--TEST--
Files handler rejects a malformed session.save_path instead of silently using another depth, mode or directory
--EXTENSIONS--
session
--INI--
session.use_cookies=0
session.cache_limiter=
session.gc_probability=0
session.use_strict_mode=0
--FILE--
<?php
$base = __DIR__ . '/files_save_path_validation';
$dir = $base . '/sessions';
mkdir($dir, 0777, true);
mkdir($base . '/a;b', 0777, true);

session_save_path($dir);
session_id('validationmain1');
$handler = new SessionHandler();
session_set_save_handler($handler);
session_start();
$handler->close();

$invalid = [
    'junk depth' => "junk;$dir",
    'trailing junk after depth' => "1junk;$dir",
    'empty depth' => ";$dir",
    'negative depth' => "-1;$dir",
    'depth out of range' => "99999999999999999999999999;$dir",
    'junk mode' => "0;junk;$dir",
    'trailing junk after mode' => "0;0600junk;$dir",
    'non-octal mode' => "0;08;$dir",
    'empty mode' => "0;;$dir",
    'negative mode' => "0;-1;$dir",
    'mode above 07777' => "0;010000;$dir",
    'mode wrapping a 32-bit long' => "0;040000000600;$dir",
    'mode out of range' => "0;7777777777777777777777777777;$dir",
    'semicolon only' => ";",
    'empty directory after depth' => "0;",
    'empty directory after mode' => "0;0600;",
];
foreach ($invalid as $label => $path) {
    echo "$label:\n";
    var_dump($handler->open($path, 'PHPSESSID'));
}

$valid = [
    'plain directory' => "$dir",
    'depth and directory' => "0;$dir",
    'depth, mode and directory' => "0;0600;$dir",
    'mode with special bits' => "0;07777;$dir",
    'deep directory splitting' => "2;0600;$dir",
    'large depth without an invented cap' => "2147483647;$dir",
];
foreach ($valid as $label => $path) {
    echo "$label:\n";
    var_dump($handler->open($path, 'PHPSESSID'));
}

echo "directory containing semicolons:\n";
var_dump($handler->open('0;0600;' . $base . '/a;b', 'PHPSESSID'));
$handler->write('probe0000001', 'semi');
var_dump($handler->read('probe0000001'));

$handler->open($dir, 'PHPSESSID');
session_write_close();
?>
--CLEAN--
<?php
$base = __DIR__ . '/files_save_path_validation';
foreach ([$base . '/sessions', $base . '/a;b'] as $dir) {
    foreach (glob($dir . '/sess_*') ?: [] as $file) {
        unlink($file);
    }
    @rmdir($dir);
}
@rmdir($base);
?>
--EXPECTF--
junk depth:

Warning: The first parameter in session.save_path is invalid in %s on line %d
bool(false)
trailing junk after depth:

Warning: The first parameter in session.save_path is invalid in %s on line %d
bool(false)
empty depth:

Warning: The first parameter in session.save_path is invalid in %s on line %d
bool(false)
negative depth:

Warning: The first parameter in session.save_path is invalid in %s on line %d
bool(false)
depth out of range:

Warning: The first parameter in session.save_path is invalid in %s on line %d
bool(false)
junk mode:

Warning: The second parameter in session.save_path is invalid in %s on line %d
bool(false)
trailing junk after mode:

Warning: The second parameter in session.save_path is invalid in %s on line %d
bool(false)
non-octal mode:

Warning: The second parameter in session.save_path is invalid in %s on line %d
bool(false)
empty mode:

Warning: The second parameter in session.save_path is invalid in %s on line %d
bool(false)
negative mode:

Warning: The second parameter in session.save_path is invalid in %s on line %d
bool(false)
mode above 07777:

Warning: The second parameter in session.save_path is invalid in %s on line %d
bool(false)
mode wrapping a 32-bit long:

Warning: The second parameter in session.save_path is invalid in %s on line %d
bool(false)
mode out of range:

Warning: The second parameter in session.save_path is invalid in %s on line %d
bool(false)
semicolon only:

Warning: The first parameter in session.save_path is invalid in %s on line %d
bool(false)
empty directory after depth:

Warning: The directory in session.save_path is invalid in %s on line %d
bool(false)
empty directory after mode:

Warning: The directory in session.save_path is invalid in %s on line %d
bool(false)
plain directory:
bool(true)
depth and directory:
bool(true)
depth, mode and directory:
bool(true)
mode with special bits:
bool(true)
deep directory splitting:
bool(true)
large depth without an invented cap:
bool(true)
directory containing semicolons:
bool(true)
string(4) "semi"
