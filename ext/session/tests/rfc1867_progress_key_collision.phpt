--TEST--
session rfc1867: upload progress cleanup restores an application value it displaced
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

$dir = __DIR__ . '/rfc1867_progress_key_collision';
@mkdir($dir);
$sid = 'rfc1867keycollision';
$file = "$dir/sess_$sid";
$worker = "$dir/worker.php";
file_put_contents($worker, <<<'PHP'
<?php
session_start();
$key = getenv('TEST_PROGRESS_KEY') ?: 'upload_progress_key';
$value = $_SESSION[$key] ?? null;
if (!array_key_exists($key, $_SESSION)) {
    $shown = 'absent';
} elseif (is_array($value) && isset($value['bytes_processed'])) {
    $shown = 'progress done=' . var_export($value['done'], true);
} else {
    $shown = serialize($value);
}
echo "RESULT key: $shown, other: ", var_export($_SESSION['other'] ?? null, true), "\n";
PHP);

$progress = [
    'start_time' => 1,
    'content_length' => 2,
    'bytes_processed' => 2,
    'done' => true,
    'files' => [],
];
$cases = [
    'app string' => ['app-data', '1'],
    'app array' => [['done' => true, 'note' => 'mine'], '1'],
    'app object' => [(object) ['a' => 1], '1'],
    'stale progress' => [$progress, '1'],
    'stale cancel' => [$progress + ['cancel_upload' => false], '1'],
    'cancel only' => [['cancel_upload' => false], '1'],
    'stale cancel int' => [$progress + ['cancel_upload' => 1], '1'],
    'numeric key' => ['app-data', '1'],
    'cleanup off' => ['app-data', '0'],
];

$boundary = '---------------------------20896060251896012921717172737';
$body = "--$boundary\r\n"
      . "Content-Disposition: form-data; name=\"PHPSESSID\"\r\n\r\n$sid\r\n"
      . "--$boundary\r\n"
      . "Content-Disposition: form-data; name=\"PHP_SESSION_UPLOAD_PROGRESS\"\r\n\r\nkey\r\n"
      . "--$boundary\r\n"
      . "Content-Disposition: form-data; name=\"file1\"; filename=\"file1.txt\"\r\n\r\n1\r\n"
      . "--$boundary--\r\n";

foreach ($cases as $label => [$value, $cleanup]) {
    $numeric = $label === 'numeric key';
    $case_body = $numeric ? str_replace("\r\nkey\r\n", "\r\n23\r\n", $body) : $body;
    file_put_contents($file, $numeric
        ? serialize([123 => $value, 'other' => 1])
        : 'upload_progress_key|' . serialize($value) . 'other|i:1;');

    $ini = [
        'error_reporting' => 'E_ALL&~E_DEPRECATED',
        'html_errors' => '0',
        'file_uploads' => '1',
        'upload_max_filesize' => '1024',
        'session.save_path' => $dir,
        'session.name' => 'PHPSESSID',
        'session.use_strict_mode' => '0',
        'session.use_cookies' => '0',
        'session.use_only_cookies' => '0',
        'session.cache_limiter' => '',
        'session.save_handler' => 'files',
        'session.serialize_handler' => $numeric ? 'php_serialize' : 'php',
        'session.upload_progress.enabled' => '1',
        'session.upload_progress.cleanup' => $cleanup,
        'session.upload_progress.prefix' => $numeric ? '1' : 'upload_progress_',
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
    foreach ($ini as $name => $ini_value) {
        $cmd[] = '-d';
        $cmd[] = "$name=$ini_value";
    }
    $cmd[] = '-f';
    $cmd[] = $worker;

    $env = getenv();
    $env['REDIRECT_STATUS'] = '1';
    $env['REQUEST_METHOD'] = 'POST';
    $env['CONTENT_TYPE'] = "multipart/form-data; boundary=$boundary";
    $env['CONTENT_LENGTH'] = (string) strlen($case_body);
    $env['TEST_PROGRESS_KEY'] = $numeric ? '123' : 'upload_progress_key';
    $env['SCRIPT_FILENAME'] = $worker;
    $env['PATH_TRANSLATED'] = $worker;
    $env['QUERY_STRING'] = '';

    $pipes = [];
    $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $dir, $env);
    fwrite($pipes[0], $case_body);
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);

    preg_match('/^RESULT (.*)$/m', $out, $match);
    echo "$label: ", $match[1] ?? trim($out), "\n";
}

?>
--CLEAN--
<?php
$dir = __DIR__ . '/rfc1867_progress_key_collision';
@unlink("$dir/worker.php");
foreach (glob("$dir/sess_*") as $f) {
    unlink($f);
}
@rmdir($dir);
?>
--EXPECT--
app string: key: s:8:"app-data";, other: 1
app array: key: a:2:{s:4:"done";b:1;s:4:"note";s:4:"mine";}, other: 1
app object: key: O:8:"stdClass":1:{s:1:"a";i:1;}, other: 1
stale progress: key: absent, other: 1
stale cancel: key: absent, other: 1
cancel only: key: absent, other: 1
stale cancel int: key: absent, other: 1
numeric key: key: s:8:"app-data";, other: 1
cleanup off: key: progress done=true, other: 1
