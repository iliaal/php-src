--TEST--
PDO_ODBC re-execute after a failed nextRowset() restores the result shape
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
$pdo->exec("CREATE TABLE t (a INT, b TEXT)");
$pdo->exec("INSERT INTO t VALUES (1, 'one'), (2, 'two')");

$stmt = $pdo->prepare("SELECT a, b FROM t ORDER BY a");
var_dump($stmt->execute(), $stmt->columnCount(), $stmt->fetch(PDO::FETCH_ASSOC));
var_dump($stmt->nextRowset(), $stmt->columnCount());
var_dump($stmt->execute(), $stmt->columnCount(), $stmt->fetchAll(PDO::FETCH_ASSOC));
?>
--EXPECT--
bool(true)
int(2)
array(2) {
  ["a"]=>
  string(1) "1"
  ["b"]=>
  string(3) "one"
}
bool(false)
int(0)
bool(true)
int(2)
array(2) {
  [0]=>
  array(2) {
    ["a"]=>
    string(1) "1"
    ["b"]=>
    string(3) "one"
  }
  [1]=>
  array(2) {
    ["a"]=>
    string(1) "2"
    ["b"]=>
    string(3) "two"
  }
}
