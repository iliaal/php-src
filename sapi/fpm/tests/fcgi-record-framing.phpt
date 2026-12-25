--TEST--
FPM: FastCGI record framing is validated
--SKIPIF--
<?php include "skipif.inc"; ?>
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
$send = function (string $name, string $data) use ($address): void {
    $socket = stream_socket_client($address);
    for ($written = 0; $written < strlen($data); $written += fwrite($socket, substr($data, $written))) {
    }
    echo $name, ":\n", fcgi_read_response($socket, 5);
    fclose($socket);
};
$params = fcgi_params($script);
$post = fcgi_params($script, 'POST', 4);

$send('control id 4242', fcgi_request($script, 4242));
$send('control padded post', fcgi_request($script, 11, 0, 1, 'DATA', 8, 8));
$send('control authorizer', fcgi_request($script, 12, 0, 2));
$send('control filter', fcgi_request($script, 13, 0, 3));
$send('control get values', fcgi_record(9, 0, fcgi_pair('FCGI_MPXS_CONNS', ''), 1, 5));

$socket = stream_socket_client($address);
fwrite($socket, fcgi_request($script, 21, 1, 1, '', 0, 8));
echo "keepalive padded get:\n", fcgi_read_response($socket, 5);
fwrite($socket, fcgi_record(9, 0, fcgi_pair('FCGI_MPXS_CONNS', '')));
echo "keepalive get values:\n", fcgi_read_response($socket, 5);
fwrite($socket, fcgi_request($script, 22, 0, 1, 'DATA', 8, 8));
echo "keepalive post:\n", fcgi_read_response($socket, 5);
fclose($socket);

$socket = stream_socket_client($address);
fwrite($socket, fcgi_begin(23, 1, 1) . fcgi_record(4, 23, $params) . fcgi_record(4, 23) . fcgi_record(5, 99));
echo "keepalive wrong stdin terminator:\n", fcgi_read_response($socket, 5);
fwrite($socket, fcgi_request($script, 24));
echo "keepalive after wrong terminator:\n", fcgi_read_response($socket, 5);
fclose($socket);

$big = $params . fcgi_pair('X_BIG', str_repeat('x', 65530 - strlen($params) - strlen(fcgi_pair('X_BIG', '')) - 3));
$send('control maximum padded params', fcgi_begin(25) . fcgi_record(4, 25, $big, 1, 6) . fcgi_record(4, 25) . fcgi_record(5, 25));
$socket = stream_socket_client($address);
fwrite($socket, fcgi_begin(26, 1, 1) . fcgi_record(4, 26, fcgi_params($script, 'POST', 10)) . fcgi_record(4, 26) . fcgi_record(5, 26, 'AB') . fcgi_record(5, 26, '', 1, 8));
echo "keepalive short body:\n", fcgi_read_response($socket, 5);
fwrite($socket, fcgi_request($script, 27, 1, 1, 'DATA'));
echo "keepalive exact body:\n", fcgi_read_response($socket, 5);
fwrite($socket, fcgi_request($script, 28));
echo "keepalive after exact body:\n", fcgi_read_response($socket, 5);
fclose($socket);

$send('params for another id', fcgi_begin(1) . fcgi_record(4, 99, $params) . fcgi_record(4, 99) . fcgi_record(5, 1));
$send('stdin for another id', fcgi_begin(1) . fcgi_record(4, 1, $post) . fcgi_record(4, 1) . fcgi_record(5, 77, 'EVIL') . fcgi_record(5, 77));
$send('version 2 begin', fcgi_begin(1, 1, 0, 2) . fcgi_record(4, 1, $params) . fcgi_record(4, 1) . fcgi_record(5, 1));
$send('version 2 params', fcgi_begin(1) . fcgi_record(4, 1, $params, 2) . fcgi_record(4, 1) . fcgi_record(5, 1));
$send('version 2 stdin', fcgi_begin(1) . fcgi_record(4, 1, $post) . fcgi_record(4, 1) . fcgi_record(5, 1, 'EVIL', 2));
$send('abort instead of params terminator', fcgi_begin(1) . fcgi_record(4, 1, $params) . fcgi_record(2, 1));
$send('begin with id 0', fcgi_begin(0) . fcgi_record(4, 0, $params) . fcgi_record(4, 0) . fcgi_record(5, 0));
$send('params terminator for another id', fcgi_begin(1) . fcgi_record(4, 1, $params) . fcgi_record(4, 99) . fcgi_record(5, 1));
$send('stdin instead of params terminator', fcgi_begin(1) . fcgi_record(4, 1, $post) . fcgi_record(5, 1, 'DATA') . fcgi_record(5, 1));
$send('second begin request', fcgi_begin(1) . fcgi_record(4, 1, $params) . fcgi_begin(2));
$send('get values with a request id', fcgi_record(9, 7, fcgi_pair('FCGI_MPXS_CONNS', '')));
$send('valid then wrong stdin', fcgi_begin(1) . fcgi_record(4, 1, fcgi_params($script, 'POST', 6)) . fcgi_record(4, 1) . fcgi_record(5, 1, 'AB', 1, 6) . fcgi_record(5, 77, 'EVIL'));
$send('body after empty stdin', fcgi_begin(1) . fcgi_record(4, 1, fcgi_params($script, 'POST', 10)) . fcgi_record(4, 1) . fcgi_record(5, 1, 'AB') . fcgi_record(5, 1) . fcgi_record(5, 1, 'EVIL'));
$send('unknown role', fcgi_begin(1, 9));
$send('control after malformed records', fcgi_request($script, 31));

$tester->terminate();
$tester->close();

?>
Done
--EXPECT--
control id 4242:
STDOUT 4242 RUN:RESPONDER::END
END 4242
control padded post:
STDOUT 11 RUN:RESPONDER:DATA:END
END 11
control authorizer:
STDOUT 12 RUN:AUTHORIZER::END
END 12
control filter:
STDOUT 13 RUN:FILTER::END
END 13
control get values:
GET_VALUES_RESULT 0 0f01464347495f4d5058535f434f4e4e5330
keepalive padded get:
STDOUT 21 RUN:RESPONDER::END
END 21
keepalive get values:
GET_VALUES_RESULT 0 0f01464347495f4d5058535f434f4e4e5330
keepalive post:
STDOUT 22 RUN:RESPONDER:DATA:END
END 22
keepalive wrong stdin terminator:
STDOUT 23 RUN:RESPONDER::END
END 23
keepalive after wrong terminator:
EOF
control maximum padded params:
STDOUT 25 RUN:RESPONDER::END
END 25
keepalive short body:
STDOUT 26 RUN:RESPONDER:AB:END
END 26
keepalive exact body:
STDOUT 27 RUN:RESPONDER:DATA:END
END 27
keepalive after exact body:
STDOUT 28 RUN:RESPONDER::END
END 28
params for another id:
EOF
stdin for another id:
STDOUT 1 RUN:RESPONDER::END
END 1
version 2 begin:
EOF
version 2 params:
EOF
version 2 stdin:
STDOUT 1 RUN:RESPONDER::END
END 1
abort instead of params terminator:
EOF
begin with id 0:
EOF
params terminator for another id:
EOF
stdin instead of params terminator:
EOF
second begin request:
EOF
get values with a request id:
EOF
valid then wrong stdin:
STDOUT 1 RUN:RESPONDER:AB:END
END 1
body after empty stdin:
STDOUT 1 RUN:RESPONDER:AB:END
END 1
unknown role:
EOF
control after malformed records:
STDOUT 31 RUN:RESPONDER::END
END 31
Done
--CLEAN--
<?php
require_once "tester.inc";
FPM\Tester::clean();
?>
