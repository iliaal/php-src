--TEST--
CGI: FastCGI parent reaps a child that does not stop on SIGTERM
--EXTENSIONS--
posix
pcntl
--SKIPIF--
<?php
include "skipif.inc";
if (PHP_OS_FAMILY === 'Windows') die("skip pre-fork parent needs fork");
if (getenv('SKIP_SLOW_TESTS')) die("skip slow test");
if (!shell_exec("which pgrep")) die("skip Missing pgrep command");
?>
--FILE--
<?php

include "include.inc";

$workDir = __DIR__ . '/fastcgi-reap';
@mkdir($workDir);
file_put_contents($workDir . '/loop.php',
    '<?php file_put_contents(__DIR__ . "/ready", "1"); while (true) {}');

function fcgi_record(int $type, string $content = ''): string
{
    $padding = (8 - strlen($content) % 8) % 8;
    return pack('CCnnCC', 1, $type, 1, strlen($content), $padding, 0)
        . $content . str_repeat("\0", $padding);
}

function fcgi_params(array $params): string
{
    $result = '';
    foreach ($params as $name => $value) {
        foreach ([$name, $value] as $part) {
            $result .= strlen($part) < 128 ? chr(strlen($part)) : pack('N', strlen($part) | 0x80000000);
        }
        $result .= $name . $value;
    }
    return $result;
}

$server = stream_socket_server('tcp://127.0.0.1:0');
$address = stream_socket_get_name($server, false);
fclose($server);

$process = proc_open(
    [get_cgi_path(), '-n', '-d', 'max_execution_time=0', '-b', $address],
    [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
    $pipes,
    null,
    ['PATH' => getenv('PATH'), 'PHP_FCGI_CHILDREN' => '1'],
);
$parent = proc_get_status($process)['pid'];
register_shutdown_function(function () use ($parent) {
    @posix_kill(-$parent, SIGKILL);
});

$socket = false;
for ($i = 0; $i < 100 && !$socket; $i++) {
    $socket = @stream_socket_client('tcp://' . $address, $errno, $error, 1);
    if (!$socket) {
        usleep(50000);
    }
}
if (!$socket) {
    throw new Exception('Could not connect to php-cgi');
}
$script = $workDir . '/loop.php';
fwrite($socket, fcgi_record(1, pack('nC', 1, 0) . str_repeat("\0", 5)));
fwrite($socket, fcgi_record(4, fcgi_params([
    'SCRIPT_FILENAME' => $script,
    'PATH_TRANSLATED' => $script,
    'DOCUMENT_ROOT' => $workDir,
    'REQUEST_METHOD' => 'GET',
    'QUERY_STRING' => '',
    'SERVER_NAME' => 'localhost',
    'SERVER_PROTOCOL' => 'HTTP/1.1',
    'GATEWAY_INTERFACE' => 'CGI/1.1',
    'REDIRECT_STATUS' => '1',
    'CONTENT_LENGTH' => '0',
])));
fwrite($socket, fcgi_record(4));
fwrite($socket, fcgi_record(5));
for ($i = 0; $i < 100 && !file_exists($workDir . '/ready'); $i++) {
    usleep(50000);
}
if (!file_exists($workDir . '/ready')) {
    throw new Exception('The child did not start the script');
}

$children = preg_split('/\s+/', trim(shell_exec('pgrep -P ' . $parent) ?? ''), flags: PREG_SPLIT_NO_EMPTY);
if (count($children) !== 1) {
    throw new Exception('Could not find the child pid');
}
$child = (int) $children[0];

$start = hrtime(true);
posix_kill($parent, SIGTERM);
$running = true;
for ($i = 0; $i < 200; $i++) {
    if (!proc_get_status($process)['running']) {
        $running = false;
        break;
    }
    usleep(100000);
}
echo "parent still running: "; var_dump($running);
echo "grace period kept: "; var_dump((hrtime(true) - $start) / 1e9 >= 4);
$childRunning = posix_kill($child, 0);
echo "child still running: "; var_dump($childRunning);
if ($childRunning) {
    posix_kill($child, SIGKILL);
}
if ($running) {
    posix_kill($parent, SIGKILL);
}
fclose($socket);
proc_close($process);

echo "Done\n";
?>
--EXPECT--
parent still running: bool(false)
grace period kept: bool(true)
child still running: bool(false)
Done
--CLEAN--
<?php
@unlink(__DIR__ . '/fastcgi-reap/ready');
@unlink(__DIR__ . '/fastcgi-reap/loop.php');
@rmdir(__DIR__ . '/fastcgi-reap');
?>
