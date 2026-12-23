--TEST--
A filter on a persistent stream must not keep its request resource past request shutdown
--FILE--
<?php
$server = stream_socket_server("tcp://127.0.0.1:0", $errno, $errstr);
$address = stream_socket_get_name($server, false);
$client = stream_socket_client("tcp://$address", $errno, $errstr, 5, STREAM_CLIENT_CONNECT | STREAM_CLIENT_PERSISTENT);
var_dump(stream_filter_append($client, "string.rot13", STREAM_FILTER_WRITE) !== false);
$conn = stream_socket_accept($server);
fwrite($client, "hello\n");
var_dump(fgets($conn));
echo "done\n";
?>
--EXPECT--
bool(true)
string(6) "uryyb
"
done
