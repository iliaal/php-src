--TEST--
session rfc1867: cancel_upload reports UPLOAD_ERR_EXTENSION and keeps the remaining fields
--EXTENSIONS--
session
--SKIPIF--
<?php
include('skipif.inc');
if (!getenv('TEST_PHP_CGI_EXECUTABLE')) {
    die('skip CGI not available');
}
?>
--FILE--
<?php
$dir = __DIR__ . '/rfc1867_cancel_upload';
@mkdir($dir);
$sid = 'rfc1867cancelupload';
file_put_contents("$dir/sess_$sid", 'upload_progress_x|a:1:{s:13:"cancel_upload";b:1;}auth|i:1;');
$worker = "$dir/worker.php";
file_put_contents($worker, <<<'PHP'
<?php
echo "after: ";
var_dump($_POST['after'] ?? null);
echo "after2: ";
var_dump($_POST['after2'] ?? null);
foreach (['f', 'g', 'h'] as $name) {
    echo "$name error: ";
    var_dump($_FILES[$name]['error'] ?? null);
    echo "$name is UPLOAD_ERR_EXTENSION: ";
    var_dump(($_FILES[$name]['error'] ?? null) === UPLOAD_ERR_EXTENSION);
}
PHP);

$boundary = '---------------------------20896060251896012921717172737';
$part = fn($headers, $value) => "--$boundary\r\nContent-Disposition: form-data; $headers\r\n\r\n$value\r\n";
$body = $part('name="PHPSESSID"', $sid)
      . $part('name="PHP_SESSION_UPLOAD_PROGRESS"', 'x')
      . $part('name="f"; filename="a.txt"', 'hello')
      . $part('name="after"', 'KEEPME')
      . $part('name="g"; filename="b.txt"', 'world')
      . $part('name="h"; filename="empty.txt"', '')
      . $part('name="after2"', 'KEEP2')
      . "--$boundary--\r\n";

$ini = [
    'expose_php' => '0',
    'error_reporting' => 'E_ALL&~E_DEPRECATED',
    'file_uploads' => '1',
    'session.save_path' => $dir,
    'session.name' => 'PHPSESSID',
    'session.use_strict_mode' => '0',
    'session.use_cookies' => '0',
    'session.use_only_cookies' => '0',
    'session.cache_limiter' => '',
    'session.save_handler' => 'files',
    'session.serialize_handler' => 'php',
    'session.upload_progress.enabled' => '1',
    'session.upload_progress.prefix' => 'upload_progress_',
    'session.upload_progress.name' => 'PHP_SESSION_UPLOAD_PROGRESS',
    'session.upload_progress.freq' => '1%',
    'session.upload_progress.min_freq' => '0.000000001',
];
$extension_dir = ini_get('extension_dir');
foreach (['session.' . PHP_SHLIB_SUFFIX, 'php_session.' . PHP_SHLIB_SUFFIX] as $module) {
    if ($extension_dir !== false && file_exists("$extension_dir/$module")) {
        $ini['extension_dir'] = $extension_dir;
        $ini['extension'] = $module;
        break;
    }
}
$cmd = [getenv('TEST_PHP_CGI_EXECUTABLE'), '-n', '-q'];
foreach ($ini as $name => $value) {
    $cmd[] = '-d';
    $cmd[] = "$name=$value";
}
$cmd[] = '-f';
$cmd[] = $worker;
$env = getenv();
$env['REDIRECT_STATUS'] = '1';
$env['REQUEST_METHOD'] = 'POST';
$env['CONTENT_TYPE'] = "multipart/form-data; boundary=$boundary";
$env['CONTENT_LENGTH'] = (string) strlen($body);
$env['SCRIPT_FILENAME'] = $worker;
$env['PATH_TRANSLATED'] = $worker;
$env['QUERY_STRING'] = '';
$proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $dir, $env);
fwrite($pipes[0], $body);
fclose($pipes[0]);
echo stream_get_contents($pipes[1]);
$err = stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
proc_close($proc);
if ($err !== '') {
    echo "--- stderr:\n$err";
}
?>
--CLEAN--
<?php
$dir = __DIR__ . '/rfc1867_cancel_upload';
@unlink("$dir/worker.php");
foreach (glob("$dir/sess_*") as $f) {
    unlink($f);
}
@rmdir($dir);
?>
--EXPECT--
Content-type: text/html; charset=UTF-8

after: string(6) "KEEPME"
after2: string(5) "KEEP2"
f error: int(8)
f is UPLOAD_ERR_EXTENSION: bool(true)
g error: int(8)
g is UPLOAD_ERR_EXTENSION: bool(true)
h error: int(8)
h is UPLOAD_ERR_EXTENSION: bool(true)
