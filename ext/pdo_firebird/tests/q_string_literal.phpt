--TEST--
PDO_Firebird: q-string literals are not scanned for parameters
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

$stmt = $dbh->prepare("SELECT q'{a' :ghost ?}', Q'!b'c!', q'{a}b}', CAST(:x AS INTEGER) FROM RDB\$DATABASE");
$stmt->execute(['x' => 42]);
var_dump($stmt->fetch(PDO::FETCH_NUM));
var_dump($dbh->query('SELECT 1 AS q, 2 AS q1 FROM RDB$DATABASE')->fetch(PDO::FETCH_NUM));

$dbh->exec('CREATE OR ALTER PROCEDURE q (s VARCHAR(10)) RETURNS (r VARCHAR(10)) AS BEGIN r = s; SUSPEND; END');
var_dump($dbh->query("EXECUTE PROCEDURE q'abc'")->fetch(PDO::FETCH_NUM));

try {
    $dbh->prepare("SELECT q'{unterminated FROM RDB\$DATABASE");
    echo "unterminated accepted\n";
} catch (PDOException $e) {
    echo $e::class, "\n";
}
?>
--CLEAN--
<?php
require("testdb.inc");
$dbh = getDbConnection();
$dbh->exec('DROP PROCEDURE q');
?>
--EXPECT--
array(4) {
  [0]=>
  string(11) "a' :ghost ?"
  [1]=>
  string(3) "b'c"
  [2]=>
  string(3) "a}b"
  [3]=>
  int(42)
}
array(2) {
  [0]=>
  int(1)
  [1]=>
  int(2)
}
array(1) {
  [0]=>
  string(3) "abc"
}
PDOException
