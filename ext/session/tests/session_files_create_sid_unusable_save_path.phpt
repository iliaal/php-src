--TEST--
Files create_sid() must fail when the save path cannot hold the session
--EXTENSIONS--
session
--INI--
session.save_handler=files
session.gc_probability=0
session.use_cookies=0
session.cache_limiter=
session.sid_length=32
--FILE--
<?php
ob_start();

$base = __DIR__ . '/session_files_create_sid_unusable_save_path';
mkdir($base . '/tree', 0777, true);
touch($base . '/afile');
ini_set('session.save_handler', 'files');

ini_set('session.save_path', '1;' . $base . '/tree');
echo "missing tree start: ";
var_dump(session_start());
echo "status after missing tree: ";
var_dump(session_status() === PHP_SESSION_NONE);

ini_set('session.save_path', $base . '/tree');
echo "normal start: ";
var_dump(session_start());
echo "normal id length: ";
var_dump(strlen(session_id()));

$h = new SessionHandler;
$cases = [
    'missing subdir' => '1;' . $base . '/tree',
    'depth beyond id' => '40;' . $base . '/tree',
    'missing basedir' => $base . '/nope',
    'basedir is a file' => $base . '/afile',
];
foreach ($cases as $name => $path) {
    $h->open($path, 'x');
    try {
        echo "$name id: ";
        var_dump($h->create_sid());
    } catch (Throwable $e) {
        echo $e::class, ': ', $e->getMessage(), PHP_EOL;
    }
}

$h->open($base . '/tree', 'x');
echo "existing dir, absent file id length: ";
var_dump(strlen($h->create_sid()));
session_abort();
?>
--CLEAN--
<?php
$base = __DIR__ . '/session_files_create_sid_unusable_save_path';
foreach (glob($base . '/tree/*') ?: [] as $file) {
    @unlink($file);
}
@rmdir($base . '/tree');
@unlink($base . '/afile');
@rmdir($base);
?>
--EXPECTF--
missing tree start: 
Warning: session_start(): Failed to create session ID: files (path: 1;%s) in %s on line %d
bool(false)
status after missing tree: bool(true)
normal start: bool(true)
normal id length: int(32)
missing subdir id: Error: Failed to create session ID: files
depth beyond id id: Error: Failed to create session ID: files
missing basedir id: Error: Failed to create session ID: files
basedir is a file id: Error: Failed to create session ID: files
existing dir, absent file id length: int(32)
