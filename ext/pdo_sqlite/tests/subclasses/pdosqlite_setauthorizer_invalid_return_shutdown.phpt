--TEST--
Pdo\Sqlite authorizer returning an invalid value during shutdown rollback
--EXTENSIONS--
pdo_sqlite
--FILE--
<?php
$db = new Pdo\Sqlite('sqlite::memory:');
$db->exec('CREATE TABLE t(x)');
$db->beginTransaction();
$db->exec('INSERT INTO t VALUES(1)');
$db->setAuthorizer(function () {
    echo "authorizer called\n";
    return "invalid-string";
});
$db2 = new Pdo\Sqlite('sqlite::memory:');
$db2->exec('CREATE TABLE t(x)');
$db2->beginTransaction();
$db2->exec('INSERT INTO t VALUES(1)');
$db2->setAuthorizer(function () {
    echo "authorizer called\n";
    return 999;
});
echo "ending\n";
?>
--EXPECT--
ending
authorizer called
authorizer called
