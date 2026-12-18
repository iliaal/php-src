--TEST--
Per-directory configuration is applied before the POST data is read
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php
include "include.inc";

$dir = __DIR__ . '/per-dir-config-post';
mkdir($dir);
file_put_contents($dir . '/x.php', "<?php echo ini_get('post_max_size'), '|', strlen(\$_POST['a'] ?? '');");
$iniPath = str_replace('\\', '/', $dir);
file_put_contents($dir . '/php.ini', "cgi.force_redirect=0\ndisplay_errors=0\nlog_errors=0\npost_max_size=8M\n[PATH=$iniPath]\npost_max_size=10\n");

$body = 'a=' . str_repeat('x', 100);
$env = [
    'REQUEST_METHOD' => 'POST',
    'SCRIPT_FILENAME' => $dir . '/x.php',
    'SCRIPT_NAME' => '/x.php',
    'DOCUMENT_ROOT' => $dir,
    'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
    'CONTENT_LENGTH' => (string) strlen($body),
    'QUERY_STRING' => '',
    'REDIRECT_STATUS' => '200',
    'SERVER_NAME' => 'localhost',
    'GATEWAY_INTERFACE' => 'CGI/1.1',
    'PATH' => getenv('PATH'),
];
$process = proc_open([get_cgi_path(), '-c', $dir . '/php.ini'],
    [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, null, $env);
fwrite($pipes[0], $body);
fclose($pipes[0]);
$output = stream_get_contents($pipes[1]);
fclose($pipes[1]);
fclose($pipes[2]);
proc_close($process);
$parts = preg_split("/\r?\n\r?\n/", $output, 2);
echo $parts[1] ?? $output, "\n";
?>
Done
--EXPECT--
10|0
Done
--CLEAN--
<?php
$dir = __DIR__ . '/per-dir-config-post';
@unlink($dir . '/x.php');
@unlink($dir . '/php.ini');
@rmdir($dir);
?>
