--TEST--
SessionHandler::open() checks a runtime files path against open_basedir but keeps the configured directory working
--EXTENSIONS--
session
--INI--
session.use_cookies=0
session.cache_limiter=
session.gc_probability=0
session.use_strict_mode=0
--FILE--
<?php
$base = __DIR__ . '/handler_open_basedir';
foreach (['allowed', 'configured/sub', 'outside'] as $name) {
    mkdir($base . '/' . $name, 0777, true);
}
foreach (['allowed', 'configured', 'configured/sub', 'outside'] as $name) {
    file_put_contents($base . '/' . $name . '/sess_probe0000001', $name);
}

session_save_path('0;0600;' . $base . '/configured');
session_id('main00000001');
ini_set('open_basedir', $base . '/allowed');

$handler = new SessionHandler();
session_set_save_handler($handler);
session_start();
echo "configured directory at session start: ";
var_dump($handler->read('probe0000001'));
$handler->close();

foreach ([
    'outside' => $base . '/outside',
    'outside with depth and mode' => '0;0600;' . $base . '/outside',
    'subdirectory of the configured directory' => $base . '/configured/sub',
    'empty directory' => '0;',
] as $label => $path) {
    echo "$label:\n";
    var_dump($handler->open($path, 'PHPSESSID'));
}

echo "inside open_basedir:\n";
var_dump($handler->open($base . '/allowed', 'PHPSESSID'));
var_dump($handler->read('probe0000001'));
$handler->close();

echo "configured directory spelled without depth and mode:\n";
var_dump($handler->open($base . '/configured', 'PHPSESSID'));
var_dump($handler->read('probe0000001'));
$handler->close();

echo "configured directory rebuilt with another mode:\n";
var_dump($handler->open('0;0700;' . $base . '/configured', 'PHPSESSID'));
var_dump($handler->read('probe0000001'));
$handler->close();

echo "configured directory with a trailing slash:\n";
var_dump($handler->open($base . '/configured/', 'PHPSESSID'));
var_dump($handler->read('probe0000001'));
$handler->close();

echo "null byte in the path:\n";
try {
    $handler->open($base . "/allowed\0evil", 'PHPSESSID');
    echo "accepted\n";
} catch (ValueError $e) {
    echo $e::class, ': ', $e->getMessage(), PHP_EOL;
}

$handler->open($base . '/configured', 'PHPSESSID');
session_write_close();
?>
--CLEAN--
<?php
$base = __DIR__ . '/handler_open_basedir';
foreach (['allowed', 'configured/sub', 'configured', 'outside'] as $name) {
    foreach (glob($base . '/' . $name . '/sess_*') ?: [] as $file) {
        unlink($file);
    }
    @rmdir($base . '/' . $name);
}
@rmdir($base);
?>
--EXPECTF--
configured directory at session start: string(10) "configured"
outside:

Warning: SessionHandler::open(): open_basedir restriction in effect. File(%s) is not within the allowed path(s): (%s) in %s on line %d
bool(false)
outside with depth and mode:

Warning: SessionHandler::open(): open_basedir restriction in effect. File(%s) is not within the allowed path(s): (%s) in %s on line %d
bool(false)
subdirectory of the configured directory:

Warning: SessionHandler::open(): open_basedir restriction in effect. File(%s) is not within the allowed path(s): (%s) in %s on line %d
bool(false)
empty directory:

Warning: SessionHandler::open(): open_basedir restriction in effect. File() is not within the allowed path(s): (%s) in %s on line %d
bool(false)
inside open_basedir:
bool(true)
string(7) "allowed"
configured directory spelled without depth and mode:
bool(true)
string(10) "configured"
configured directory rebuilt with another mode:
bool(true)
string(10) "configured"
configured directory with a trailing slash:
bool(true)
string(10) "configured"
null byte in the path:
ValueError: SessionHandler::open(): Argument #1 ($path) must not contain any null bytes
