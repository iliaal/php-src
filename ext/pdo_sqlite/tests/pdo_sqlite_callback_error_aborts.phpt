--TEST--
PDO SQLite function and aggregate errors abort the operation
--EXTENSIONS--
pdo_sqlite
--FILE--
<?php
$db = new Pdo\Sqlite('sqlite::memory:');
$db->exec("CREATE TABLE t(x); INSERT INTO t VALUES(0)");
$db->createFunction('f', fn ($x) => new stdClass, 1);
try {
    $db->exec("UPDATE t SET x=f(x)");
} catch (Throwable $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
echo "scalar value: ";
var_dump($db->query("SELECT x FROM t")->fetchColumn());

$db->exec("CREATE TABLE o(x); INSERT INTO o VALUES(42)");
$db->createAggregate('b', fn ($c, $r, $v) => $v, fn () => new stdClass, 1);
try {
    $db->exec("UPDATE o SET x=(SELECT b(x) FROM t)");
} catch (Throwable $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
echo "aggregate final value: ";
var_dump($db->query("SELECT x FROM o")->fetchColumn());

$db->createAggregate('a', function ($c, $r, $v) { throw new RuntimeException('step'); }, fn () => 1, 1);
try {
    $db->query("WITH c(n) AS (VALUES (1), (-9223372036854775808)) SELECT a(abs(n)) FROM c")->fetchColumn();
} catch (Throwable $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
echo "aggregate step error: ";
var_dump($db->errorInfo()[2]);
echo "usable: ";
var_dump($db->query("SELECT count(*) FROM t")->fetchColumn());
$db->createFunction('ok', fn ($x) => $x + 10, 1);
echo "valid function: ";
var_dump($db->query("SELECT ok(5)")->fetchColumn());
?>
--EXPECT--
Error: Object of class stdClass could not be converted to string
scalar value: int(0)
Error: Object of class stdClass could not be converted to string
aggregate final value: int(42)
RuntimeException: step
aggregate step error: string(25) "failed to invoke callback"
usable: int(1)
valid function: int(15)
