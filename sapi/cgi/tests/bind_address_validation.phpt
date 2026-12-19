--TEST--
php-cgi -b validates the wildcard host, port and allowed addresses
--SKIPIF--
<?php
include "skipif.inc";
if (PHP_OS_FAMILY === 'Windows') {
    die("skip Unix sockets and TCP bind errors differ on Windows");
}
?>
--FILE--
<?php

include "include.inc";

$php = get_cgi_path();
reset_env_vars();

function free_port(): int
{
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    return $port;
}

function start_cgi(string $php, string $bind, array $env = [])
{
    $env = $env + ['PHP_FCGI_CHILDREN' => '0', 'PATH' => getenv('PATH')];
    return proc_open([$php, '-n', '-b', $bind], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
}

function check_bind(string $php, string $name, string $bind, ?int $port): void
{
    $proc = start_cgi($php, $bind);
    $listening = false;
    for ($i = 0; $i < 100; $i++) {
        if (!proc_get_status($proc)['running']) {
            break;
        }
        if ($port !== null) {
            $socket = @stream_socket_client("tcp://127.0.0.1:$port", $errno, $error, 0.2);
            if ($socket) {
                fclose($socket);
                $listening = proc_get_status($proc)['running'];
                break;
            }
        } elseif (file_exists($bind)) {
            $listening = true;
            break;
        }
        usleep(100000);
    }
    echo $name, ': ', $listening ? "listening\n" : "rejected\n";
    if (proc_get_status($proc)['running']) {
        proc_terminate($proc);
    }
    proc_close($proc);
}

function check_rejected(string $php, string $name, string $bind): void
{
    $proc = start_cgi($php, $bind);
    for ($i = 0; $i < 100 && proc_get_status($proc)['running']; $i++) {
        usleep(100000);
    }
    echo $name, ': ', proc_get_status($proc)['running'] ? "listening\n" : "rejected\n";
    if (proc_get_status($proc)['running']) {
        proc_terminate($proc);
    }
    proc_close($proc);
}

$port = free_port();
check_rejected($php, 'wildcard prefix', '*' . str_repeat('e', 300) . ":$port");
$port = free_port();
check_rejected($php, 'port trailing junk', "127.0.0.1:{$port}junk");
$port = free_port();
check_rejected($php, 'port extra field', "127.0.0.1:$port:extra");
$port = free_port();
check_bind($php, 'wildcard', "*:$port", $port);
$port = free_port();
check_bind($php, 'address', "127.0.0.1:$port", $port);
$port = free_port();
check_bind($php, 'port only', (string) $port, $port);
chdir(__DIR__);
$socket = 'bind_address_validation.sock:0-1';
@unlink($socket);
check_bind($php, 'unix path with colon', $socket, null);
@unlink($socket);

foreach (['spaced allowed' => "203.0.113.1, \t127.0.0.1 ,,", 'denied' => '203.0.113.1', 'all invalid' => 'xxx, yyy'] as $name => $addrs) {
    $port = free_port();
    $proc = start_cgi($php, "127.0.0.1:$port", ['FCGI_WEB_SERVER_ADDRS' => $addrs]);
    $socket = null;
    for ($i = 0; $i < 100 && !$socket; $i++) {
        $socket = @stream_socket_client("tcp://127.0.0.1:$port", $errno, $error, 0.2);
        if (!$socket) {
            usleep(100000);
        }
    }
    if (!$socket) {
        echo $name, ": no listener\n";
        proc_close($proc);
        continue;
    }
    stream_set_timeout($socket, 10);
    $pair = chr(15) . chr(0) . 'FCGI_MPXS_CONNS';
    @fwrite($socket, pack('CCnnCC', 1, 9, 0, strlen($pair), 0, 0) . $pair);
    $response = @fread($socket, 1024);
    echo $name, ': ', $response ? "allowed\n" : "dropped\n";
    fclose($socket);
    if (proc_get_status($proc)['running']) {
        proc_terminate($proc);
    }
    proc_close($proc);
}

?>
Done
--EXPECT--
wildcard prefix: rejected
port trailing junk: rejected
port extra field: rejected
wildcard: listening
address: listening
port only: listening
unix path with colon: listening
spaced allowed: allowed
denied: dropped
all invalid: dropped
Done
--CLEAN--
<?php
@unlink(__DIR__ . '/bind_address_validation.sock:0-1');
?>
