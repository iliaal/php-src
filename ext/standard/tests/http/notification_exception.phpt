--TEST--
A throwing stream notification callback aborts the HTTP request
--INI--
allow_url_fopen=1
--SKIPIF--
<?php require 'server.inc'; http_server_skipif(); ?>
--FILE--
<?php
require 'server.inc';

function do_test(string $label, array $responses, int $code) {
    ['pid' => $pid, 'uri' => $uri] = http_server($responses, $output);
    $ctx = stream_context_create(['http' => ['timeout' => 5]], [
        'notification' => function ($n) use ($code) {
            if ($n === $code) {
                throw new Exception("notify $n");
            }
        },
    ]);
    try {
        var_dump(file_get_contents($uri . '/one', false, $ctx));
    } catch (Throwable $e) {
        echo "$label caught: ", $e->getMessage(), "\n";
    }
    http_server_kill($pid);
    fseek($output, 0);
    $requests = stream_get_contents($output);
    preg_match_all('#^(?:GET|POST) \S+#m', $requests, $m);
    echo "$label requests: ", json_encode($m[0]), "\n";
}

do_test('connect', ["data://text/plain,HTTP/1.0 200 Ok\r\n\r\nbody"], STREAM_NOTIFY_CONNECT);
do_test('redirected', [
    "data://text/plain,HTTP/1.1 302 Found\r\nLocation: /target\r\n\r\n",
    "data://text/plain,HTTP/1.0 200 Ok\r\n\r\ntarget",
], STREAM_NOTIFY_REDIRECTED);
do_test('mime', ["data://text/plain,HTTP/1.0 200 Ok\r\nContent-Type: text/plain\r\n\r\nbody"], STREAM_NOTIFY_MIME_TYPE_IS);
do_test('progress', ["data://text/plain,HTTP/1.0 200 Ok\r\nContent-Length: 4\r\n\r\nbody"], STREAM_NOTIFY_PROGRESS);
?>
--EXPECTF--
connect caught: notify %d
connect requests: []
redirected caught: notify %d
redirected requests: ["GET \/one"]
mime caught: notify %d
mime requests: ["GET \/one"]
progress caught: notify %d
progress requests: ["GET \/one"]
