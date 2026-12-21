--TEST--
Persistent pdo_pgsql connection is reset when the backend has terminated
--EXTENSIONS--
pdo_pgsql
--SKIPIF--
<?php
require __DIR__ . '/config.inc';
require __DIR__ . '/../../../ext/pdo/tests/pdo_test.inc';
PDOTest::skip();
?>
--FILE--
<?php
require __DIR__ . '/../../../ext/pdo/tests/pdo_test.inc';
foreach (PDOTest::get_config(__DIR__ . '/common.phpt')['ENV'] as $k => $v) {
    putenv("$k=$v");
}
putenv('PDOTEST_ATTR=' . serialize([PDO::ATTR_PERSISTENT => true]));
$pdo = PDOTest::factory();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->beginTransaction();
$oid1 = $pdo->pgsqlLOBCreate();
$oid2 = $pdo->pgsqlLOBCreate();
$stream = $pdo->pgsqlLOBOpen($oid2, 'r+b');
fwrite($stream, 'NEW-CONTENT-1111');
fclose($stream);
$pdo->commit();
$pdo->beginTransaction();
$old = $pdo->pgsqlLOBOpen($oid1, 'r+b');
$pid = $pdo->pgsqlGetPid();

putenv('PDOTEST_ATTR=');
$killer = PDOTest::factory();
$killer->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$killer->query("SELECT pg_terminate_backend($pid)")->fetchColumn();
while ($killer->query("SELECT count(*) FROM pg_stat_activity WHERE pid = $pid")->fetchColumn()) {
    usleep(10000);
}

putenv('PDOTEST_ATTR=' . serialize([PDO::ATTR_PERSISTENT => true]));
$pdo2 = PDOTest::factory();
$pdo2->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
echo 'first query: ';
var_dump($pdo2->query('SELECT 1')->fetchColumn());
echo 'old LOB stream open: ';
var_dump(is_resource($old));
echo 'in transaction: ';
var_dump($pdo2->inTransaction());
$pdo2->beginTransaction();
$new = $pdo2->pgsqlLOBOpen($oid2, 'r+b');
echo 'new LOB: ';
var_dump(fread($new, 64));
fclose($new);
$pdo2->pgsqlLOBUnlink($oid1);
$pdo2->pgsqlLOBUnlink($oid2);
$pdo2->commit();
?>
--EXPECT--
first query: string(1) "1"
old LOB stream open: bool(false)
in transaction: bool(false)
new LOB: string(16) "NEW-CONTENT-1111"
