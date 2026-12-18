--TEST--
PDO_ODBC a seeked LOB stream sends only the remaining bytes
--EXTENSIONS--
pdo_odbc
--SKIPIF--
<?php
require __DIR__ . '/config.inc';
try {
    $pdo = new PDO(PDO_ODBC_SQLITE_DSN);
} catch (PDOException $e) {
    die("skip requires the SQLite3 ODBC driver");
}
?>
--FILE--
<?php
require __DIR__ . '/config.inc';
$pdo = new PDO(PDO_ODBC_SQLITE_DSN, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE TABLE t (x BLOB)");
$path = __DIR__ . "/lob_stream_position.bin";
file_put_contents($path, str_repeat("A", 90) . str_repeat("B", 10));
$file = fopen($path, "rb");
fseek($file, 90);
$stmt = $pdo->prepare("INSERT INTO t VALUES (?)");
$stmt->bindParam(1, $file, PDO::PARAM_LOB);
var_dump($stmt->execute());
unset($stmt);
fclose($file);
var_dump($pdo->query("SELECT length(x), x FROM t")->fetch(PDO::FETCH_NUM));
?>
--CLEAN--
<?php
@unlink(__DIR__ . "/lob_stream_position.bin");
?>
--EXPECT--
bool(true)
array(2) {
  [0]=>
  string(2) "10"
  [1]=>
  string(10) "BBBBBBBBBB"
}
