--TEST--
pdo_sqlite: an authorizer cannot veto the persistent shutdown rollback
--EXTENSIONS--
pdo_sqlite
--FILE--
<?php
$options = [PDO::ATTR_PERSISTENT => true, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
$db = new Pdo\Sqlite('sqlite::memory:', null, null, $options);
$db->exec('CREATE TABLE t (x)');
$db->beginTransaction();
$db->exec('INSERT INTO t VALUES (42)');
$db->setAuthorizer(fn($action, $arg1 = null) => $action === 22 && $arg1 === 'ROLLBACK' ? Pdo\Sqlite::DENY : Pdo\Sqlite::OK);
unset($db);

$db = new Pdo\Sqlite('sqlite::memory:', null, null, $options);
var_dump($db->inTransaction());
var_dump($db->query('SELECT x FROM t')->fetchAll(PDO::FETCH_COLUMN));
$db->exec('INSERT INTO t VALUES (1)');
var_dump($db->query('SELECT x FROM t')->fetchAll(PDO::FETCH_COLUMN));
?>
--EXPECT--
bool(false)
array(0) {
}
array(1) {
  [0]=>
  int(1)
}
