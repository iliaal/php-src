--TEST--
PDO_Firebird: repeating a named parameter is refused
--EXTENSIONS--
pdo_firebird
--SKIPIF--
<?php require('skipif.inc'); ?>
--XLEAK--
A bug in firebird causes a memory leak when calling `isc_attach_database()`.
See https://github.com/FirebirdSQL/firebird/issues/7849
--FILE--
<?php
require("testdb.inc");

$dbh = getDbConnection();
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try {
    $dbh->prepare('SELECT CAST(:x AS INTEGER), CAST(:x AS INTEGER) FROM RDB$DATABASE');
    echo "duplicate accepted\n";
} catch (PDOException $e) {
    echo $e::class, ": ", $e->getCode(), ": ",
        str_contains($e->getMessage(), 'repeating the same :named parameter')
            ? 'repeating the same :named parameter' : $e->getMessage(), "\n";
}

$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
$dbh->prepare('SELECT FROM RDB$DATABASE');
var_dump($dbh->prepare('SELECT CAST(:x AS INTEGER), CAST(:x AS INTEGER) FROM RDB$DATABASE'));
echo $dbh->errorCode(), "\n";

$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$stmt = $dbh->prepare('SELECT CAST(:x AS INTEGER), CAST(:X AS INTEGER) FROM RDB$DATABASE');
$stmt->execute(['x' => 1, 'X' => 2]);
var_dump($stmt->fetch(PDO::FETCH_NUM));
$stmt = $dbh->prepare('SELECT \':x\', CAST(:x AS INTEGER) FROM RDB$DATABASE');
$stmt->execute(['x' => 42]);
var_dump($stmt->fetch(PDO::FETCH_NUM));
?>
--EXPECT--
PDOException: IM001: repeating the same :named parameter
bool(false)
IM001
array(2) {
  [0]=>
  int(1)
  [1]=>
  int(2)
}
array(2) {
  [0]=>
  string(2) ":x"
  [1]=>
  int(42)
}
