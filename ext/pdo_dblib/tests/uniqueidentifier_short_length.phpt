--TEST--
PDO_DBLIB: a uniqueidentifier shorter than 16 bytes keeps its length
--EXTENSIONS--
pdo_dblib
--FILE--
<?php
$server = <<<'PHP'
$packet = fn($data) => pack('CCnnCC', 4, 1, strlen($data) + 8, 0, 1, 0) . $data;
$login = "\xad\x0a\0\x01\x07\0\0\0\0\x08\0\0\0\xfd\0\0\0\0\0\0\0\0";
$done = "\xfd\0\0\0\0\0\0\0\0";
$columns = "\x81\x02\0" . "\0\0\x01\0\x2d\x10\0" . "\0\0\x01\0\x24\x05\0";
$row = "\xd1\x10" . str_repeat('b', 16) . "\x05ABCDE";

$server = stream_socket_server('tcp://127.0.0.1:0');
echo parse_url('tcp://' . stream_socket_get_name($server, false), PHP_URL_PORT), "\n";
$client = stream_socket_accept($server, 10);
while ($header = fread($client, 8)) {
    $request = unpack('Ctype/Clast/nlength', $header);
    $body = stream_get_contents($client, $request['length'] - 8);
    if ($request['type'] === 0x10) {
        fwrite($client, $packet($login));
    } elseif (str_contains($body, "S\0E\0L\0E\0C\0T")) {
        fwrite($client, $packet($columns . $row . "\xfd\x10\0\xc1\0\x01\0\0\0"));
    } else {
        fwrite($client, $packet($done));
    }
}
PHP;

$process = proc_open([getenv('TEST_PHP_EXECUTABLE'), '-n', '-r', $server], [1 => ['pipe', 'w']], $pipes);
$port = (int) fgets($pipes[1]);

$db = new PDO("dblib:host=127.0.0.1:$port;version=7.0", 'user', 'password');
var_dump($db->query('SELECT b, u')->fetchColumn(1));
unset($db);

proc_terminate($process);
proc_close($process);
?>
--EXPECT--
string(5) "ABCDE"
