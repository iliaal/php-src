--TEST--
Pdo\Mysql::ATTR_READ_TIMEOUT bounds reading a server response
--EXTENSIONS--
pdo_mysql
--SKIPIF--
<?php
require_once __DIR__ . '/inc/mysql_pdo_test.inc';
MySQLPDOTest::skip();
?>
--FILE--
<?php
require_once __DIR__ . '/inc/mysql_pdo_test.inc';

$db = MySQLPDOTest::factoryWithAttr([Pdo\Mysql::ATTR_READ_TIMEOUT => 1]);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
echo "constructor value: ";
var_dump($db->getAttribute(Pdo\Mysql::ATTR_READ_TIMEOUT));
$start = microtime(true);
try {
    $db->query("SELECT SLEEP(3)");
    echo "slow query: completed\n";
} catch (PDOException $e) {
    echo "slow query: PDOException\n";
}
echo "slow query stopped early: ";
var_dump(microtime(true) - $start < 2.5);

$db = MySQLPDOTest::factory();
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
echo "default value: ";
var_dump($db->getAttribute(Pdo\Mysql::ATTR_READ_TIMEOUT));
try {
    $db->setAttribute(Pdo\Mysql::ATTR_READ_TIMEOUT, -1);
} catch (Throwable $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}

?>
--EXPECT--
constructor value: int(1)
slow query: PDOException
slow query stopped early: bool(true)
default value: int(0)
ValueError: Pdo\Mysql::ATTR_READ_TIMEOUT must be between 0 and 2147482
