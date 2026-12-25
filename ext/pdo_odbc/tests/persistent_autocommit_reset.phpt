--TEST--
PDO_ODBC a persistent connection does not leak an autocommit-off transaction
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
$file = __DIR__ . '/persistent_autocommit_reset.db';
@unlink($file);
$dsn = 'odbc:Driver=SQLite3;Database=' . $file;
$options = [PDO::ATTR_PERSISTENT => true, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];

$pdo = new PDO($dsn, null, null, $options);
$pdo->exec("CREATE TABLE t (id INT)");
$pdo->setAttribute(PDO::ATTR_AUTOCOMMIT, false);
$pdo->exec("INSERT INTO t VALUES (1)");
unset($pdo);

$pdo = new PDO($dsn, null, null, $options + [PDO::ATTR_AUTOCOMMIT => true]);
echo "autocommit: "; var_dump($pdo->getAttribute(PDO::ATTR_AUTOCOMMIT));
echo "after reuse: "; var_dump($pdo->query("SELECT id FROM t ORDER BY id")->fetchAll(PDO::FETCH_COLUMN));
$pdo->exec("INSERT INTO t VALUES (2)");
$pdo->beginTransaction();
$pdo->rollBack();
echo "after rollback: "; var_dump($pdo->query("SELECT id FROM t ORDER BY id")->fetchAll(PDO::FETCH_COLUMN));
unset($pdo);

$pdo = new PDO($dsn, null, null, $options + [PDO::ATTR_AUTOCOMMIT => false]);
echo "autocommit off: "; var_dump($pdo->getAttribute(PDO::ATTR_AUTOCOMMIT));
$pdo->exec("INSERT INTO t VALUES (3)");
unset($pdo);

$pdo = new PDO($dsn, null, null, $options);
echo "final: "; var_dump($pdo->query("SELECT id FROM t ORDER BY id")->fetchAll(PDO::FETCH_COLUMN));
$pdo->exec("INSERT INTO t VALUES (4)");
unset($pdo);

$pdo = new PDO($dsn, null, null, $options);
echo "default autocommit commits: "; var_dump($pdo->query("SELECT id FROM t ORDER BY id")->fetchAll(PDO::FETCH_COLUMN));
?>
--CLEAN--
<?php
@unlink(__DIR__ . '/persistent_autocommit_reset.db');
?>
--EXPECT--
autocommit: bool(true)
after reuse: array(0) {
}
after rollback: array(1) {
  [0]=>
  string(1) "2"
}
autocommit off: bool(false)
final: array(1) {
  [0]=>
  string(1) "2"
}
default autocommit commits: array(2) {
  [0]=>
  string(1) "2"
  [1]=>
  string(1) "4"
}
