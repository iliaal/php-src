--TEST--
session rfc1867: upload progress leaves no SID constant or trans-sid scanner
--EXTENSIONS--
session
--SKIPIF--
<?php
include('skipif.inc');
if (!getenv('TEST_PHP_CGI_EXECUTABLE')) {
    die('skip CGI not available');
}
if (!function_exists('proc_open')) {
    die('skip proc_open not available');
}
?>
--FILE--
<?php
$dir = __DIR__ . '/rfc1867_no_sid_constant';
@mkdir($dir);
foreach (glob("$dir/sess_*") as $file) {
    unlink($file);
}
file_put_contents("$dir/sess_knownsid23", 'auth|i:1;');
$worker = "$dir/worker.php";
file_put_contents($worker, <<<'PHP'
<?php
echo "status: ", session_status(), "\n";
echo "SID defined: ", defined('SID') ? "yes\n" : "no\n";
echo '<a href="x.php">x</a>', "\n";
PHP);

$boundary = 'sessionprogresstest';
$fields = ['PHP_SESSION_UPLOAD_PROGRESS' => 'k'];
$body = '';
foreach ($fields as $name => $value) {
    $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"$name\"\r\n\r\n$value\r\n";
}
$body .= "--$boundary\r\nContent-Disposition: form-data; name=\"file1\"; filename=\"f.txt\"\r\n\r\nhello\r\n"
    . "--$boundary--\r\n";

$ini = [
    'error_reporting' => 'E_ALL&~E_DEPRECATED',
    'display_errors' => '1',
    'html_errors' => '0',
    'expose_php' => '0',
    'file_uploads' => '1',
    'session.save_path' => $dir,
    'session.name' => 'PHPSESSID',
    'session.use_strict_mode' => '0',
    'session.use_cookies' => '1',
    'session.use_only_cookies' => '0',
    'session.cache_limiter' => '',
    'session.save_handler' => 'files',
    'session.serialize_handler' => 'php',
    'session.gc_probability' => '0',
    'session.upload_progress.enabled' => '1',
    'session.upload_progress.cleanup' => '0',
    'session.upload_progress.prefix' => 'upload_progress_',
    'session.upload_progress.freq' => '0',
    'session.upload_progress.min_freq' => '0',
    'session.use_trans_sid' => '1',
    'session.use_cookies' => '0',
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
$env['QUERY_STRING'] = 'PHPSESSID=knownsid23';
$proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $dir, $env);
fwrite($pipes[0], $body);
fclose($pipes[0]);
$out = stream_get_contents($pipes[1]);
$err = stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
proc_close($proc);
[$headers, $content] = explode("\r\n\r\n", $out, 2) + [1 => ''];
echo 'Set-Cookie: ', str_contains($headers, 'Set-Cookie:') ? "yes\n" : "no\n";
echo $content;
if ($err !== '') {
    echo "stderr: $err";
}
$files = glob("$dir/sess_*");
sort($files);
echo 'sessions: ', count($files), "\n";
foreach ($files as $file) {
    $data = file_get_contents($file);
    echo basename($file), ' auth=', str_contains($data, 'auth|i:1;') ? 'yes' : 'no',
        ' progress=', str_contains($data, 'upload_progress_') ? "yes\n" : "no\n";
}
?>
--CLEAN--
<?php
$dir = __DIR__ . '/rfc1867_no_sid_constant';
foreach (glob("$dir/*") as $file) {
    unlink($file);
}
@rmdir($dir);
?>
--EXPECT--
Set-Cookie: no
status: 1
SID defined: no
<a href="x.php">x</a>
sessions: 1
sess_knownsid23 auth=yes progress=yes
