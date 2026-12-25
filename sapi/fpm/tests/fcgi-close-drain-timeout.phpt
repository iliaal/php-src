--TEST--
FPM: FastCGI close drain does not hold a worker indefinitely
--SKIPIF--
<?php
include "skipif.inc";
if (getenv("SKIP_SLOW_TESTS")) {
    die("skip slow test: the close drain runs for five seconds");
}
?>
--FILE--
<?php

require_once "tester.inc";

function fcgi_record(int $type, int $id, string $content = '', int $version = 1, int $padding = 0): string
{
    return pack('CCnnCC', $version, $type, $id, strlen($content), $padding, 0) . $content . str_repeat("\0", $padding);
}

function fcgi_pair(string $name, string $value): string
{
    $length = fn(int $n): string => $n < 128 ? chr($n) : pack('N', $n | 0x80000000);
    return $length(strlen($name)) . $length(strlen($value)) . $name . $value;
}

function fcgi_params(string $script, string $method = 'GET', int $contentLength = 0): string
{
    $params = [
        'GATEWAY_INTERFACE' => 'FastCGI/1.0',
        'REQUEST_METHOD' => $method,
        'SCRIPT_FILENAME' => $script,
        'SCRIPT_NAME' => '/script.php',
        'QUERY_STRING' => '',
        'REQUEST_URI' => '/script.php',
        'DOCUMENT_URI' => '/script.php',
        'SERVER_SOFTWARE' => 'php/fcgiclient',
        'REMOTE_ADDR' => '127.0.0.1',
        'REMOTE_PORT' => '7777',
        'SERVER_ADDR' => '127.0.0.1',
        'SERVER_PORT' => '80',
        'SERVER_NAME' => 'localhost',
        'SERVER_PROTOCOL' => 'HTTP/1.1',
        'DOCUMENT_ROOT' => __DIR__,
        'CONTENT_TYPE' => $contentLength ? 'text/plain' : '',
        'CONTENT_LENGTH' => (string) $contentLength,
        'REDIRECT_STATUS' => '200',
    ];
    $data = '';
    foreach ($params as $name => $value) {
        $data .= fcgi_pair($name, $value);
    }
    return $data;
}

function fcgi_begin(int $id = 1, int $role = 1, int $keep = 0, int $version = 1): string
{
    return fcgi_record(1, $id, pack('nCx5', $role, $keep), $version);
}

function fcgi_request(string $script, int $id = 1, int $keep = 0, int $role = 1, string $body = '', int $paramsPadding = 0, int $stdinPadding = 0): string
{
    $data = fcgi_begin($id, $role, $keep);
    $data .= fcgi_record(4, $id, fcgi_params($script, $body === '' ? 'GET' : 'POST', strlen($body)));
    $data .= fcgi_record(4, $id, '', 1, $paramsPadding);
    if ($body !== '') {
        $data .= fcgi_record(5, $id, $body);
    }
    $data .= fcgi_record(5, $id, '', 1, $stdinPadding);
    return $data;
}

function fcgi_read_response($socket, int $timeout = 10): string
{
    stream_set_timeout($socket, $timeout);
    $data = '';
    $result = '';
    while (true) {
        while (strlen($data) >= 8) {
            $header = unpack('Cversion/Ctype/nid/nlength/Cpadding/Creserved', $data);
            if (strlen($data) < 8 + $header['length'] + $header['padding']) {
                break;
            }
            $content = substr($data, 8, $header['length']);
            $data = substr($data, 8 + $header['length'] + $header['padding']);
            if ($header['type'] === 6) {
                $body = strstr($content, "\r\n\r\n");
                $result .= 'STDOUT ' . $header['id'] . ' ' . ($body === false ? $content : substr($body, 4)) . "\n";
            } elseif ($header['type'] === 10) {
                $result .= 'GET_VALUES_RESULT ' . $header['id'] . ' ' . bin2hex($content) . "\n";
                return $result;
            } elseif ($header['type'] === 3) {
                $result .= 'END ' . $header['id'] . "\n";
                return $result;
            } elseif ($header['type'] !== 7) {
                $result .= 'TYPE ' . $header['type'] . ' ' . $header['id'] . "\n";
            }
        }
        $chunk = @fread($socket, 65536);
        if ($chunk === false || $chunk === '') {
            $result .= stream_get_meta_data($socket)['timed_out'] ? "TIMEOUT\n" : "EOF\n";
            return $result;
        }
        $data .= $chunk;
    }
}

$cfg = <<<EOT
[global]
error_log = {{FILE:LOG}}
[unconfined]
listen = {{ADDR}}
pm = static
pm.max_children = 1
catch_workers_output = yes
EOT;

$code = <<<'EOT'
<?php
echo 'RUN:', getenv('FCGI_ROLE'), ':', file_get_contents('php://input'), ':END';
EOT;

$tester = new FPM\Tester($cfg, $code);
$tester->start();
$tester->expectLogStartNotices();
$script = $tester->makeSourceFile();
$address = 'tcp://' . $tester->getAddr();

$first = stream_socket_client($address);
fwrite($first, fcgi_request($script, 1));
echo "first:\n", fcgi_read_response($first);
$second = stream_socket_client($address);
fwrite($second, fcgi_request($script, 2));
$deadline = microtime(true) + 20;
while (microtime(true) < $deadline) {
    $read = [$second];
    $write = $except = null;
    if (stream_select($read, $write, $except, 0, 500000)) {
        break;
    }
    @fwrite($first, 'x');
}
echo "second while first trickles:\n", fcgi_read_response($second, 20);
fclose($first);
fclose($second);

$tester->request()->expectBody('RUN:RESPONDER::END');
$tester->terminate();
$tester->close();

?>
Done
--EXPECT--
first:
STDOUT 1 RUN:RESPONDER::END
END 1
second while first trickles:
STDOUT 2 RUN:RESPONDER::END
END 2
Done
--CLEAN--
<?php
require_once "tester.inc";
FPM\Tester::clean();
?>
