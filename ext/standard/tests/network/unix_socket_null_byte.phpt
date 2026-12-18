--TEST--
Unix socket pathname with an embedded null byte is rejected
--SKIPIF--
<?php
if (!in_array("unix", stream_get_transports()) || !in_array("udg", stream_get_transports())) {
    die("skip unix domain sockets unavailable");
}
?>
--FILE--
<?php
$path = sys_get_temp_dir() . "/php-unix-null-byte.sock";
$server = stream_socket_server("unix://" . $path);
var_dump($server !== false);

$client = @stream_socket_client("unix://" . $path . "\0/other", $errno, $errstr);
echo "client: "; var_dump($client);
echo "client error: "; var_dump($errstr);

$other = @stream_socket_server("unix://" . $path . "2\0/other", $errno, $errstr);
echo "server: "; var_dump($other);
echo "server error: "; var_dump($errstr);

$other = @stream_socket_server("udg://" . $path . "3\0/other", $errno, $errstr, STREAM_SERVER_BIND);
echo "udg server: "; var_dump($other);
echo "udg server error: "; var_dump($errstr);

$client = stream_socket_client("unix://" . $path);
echo "plain client: "; var_dump($client !== false);
fclose($client);
fclose($server);
?>
--EXPECT--
bool(true)
client: bool(false)
client error: string(43) "The socket path must not contain null bytes"
server: bool(false)
server error: string(43) "The socket path must not contain null bytes"
udg server: bool(false)
udg server error: string(43) "The socket path must not contain null bytes"
plain client: bool(true)
--CLEAN--
<?php
foreach (["", "2", "3"] as $suffix) {
    @unlink(sys_get_temp_dir() . "/php-unix-null-byte.sock" . $suffix);
}
?>
