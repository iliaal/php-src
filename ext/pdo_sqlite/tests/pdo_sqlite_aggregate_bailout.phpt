--TEST--
PDO SQLite aggregate finalizer bailout does not re-enter userland at shutdown
--EXTENSIONS--
pdo_sqlite
zend_test
--FILE--
<?php
$db = new Pdo\Sqlite('sqlite::memory:');
$db->exec('CREATE TABLE t(x)');
$db->exec('INSERT INTO t VALUES(1),(2),(3)');
$db->createAggregate('a', fn ($c, $r, $v) => new stdClass, function ($c, $r) {
    echo "fini bail\n";
    zend_trigger_bailout();
});
$db->query('SELECT a(x) FROM t');
echo "unreachable\n";
?>
--EXPECTF--
fini bail

Fatal error: Bailout in %s on line %d
