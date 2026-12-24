--TEST--
Pdo\Mysql::ATTR_READ_TIMEOUT is cumulative with mysqlnd
--EXTENSIONS--
pdo_mysql
--SKIPIF--
<?php
require_once __DIR__ . '/inc/mysql_pdo_test.inc';
MySQLPDOTest::skip();
$db = MySQLPDOTest::factory();
if (!str_contains($db->getAttribute(PDO::ATTR_CLIENT_VERSION), 'mysqlnd')) {
    die("skip libmysqlclient applies the read timeout to each network read");
}
?>
--FILE--
<?php
require_once __DIR__ . '/inc/mysql_pdo_test.inc';

$db = MySQLPDOTest::factory();
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("DROP TABLE IF EXISTS pdo_mysql_read_timeout");
$db->exec("CREATE TABLE pdo_mysql_read_timeout(x INT)");
$db->exec("INSERT INTO pdo_mysql_read_timeout VALUES(1),(2),(3),(4),(5),(6)");

$db = MySQLPDOTest::factoryWithAttr([
    Pdo\Mysql::ATTR_READ_TIMEOUT => 1,
    Pdo\Mysql::ATTR_USE_BUFFERED_QUERY => false,
]);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$start = microtime(true);
$rows = 0;
try {
    $stmt = $db->query("SELECT x, REPEAT('a', 100000), SLEEP(0.4) FROM pdo_mysql_read_timeout");
    while ($stmt->fetch(PDO::FETCH_NUM)) {
        $rows++;
    }
    echo "trickling query: completed\n";
} catch (PDOException $e) {
    echo "trickling query: PDOException\n";
}
echo "trickling query stopped early: ";
var_dump($rows < 6 && microtime(true) - $start < 2.0);
?>
--CLEAN--
<?php
require_once __DIR__ . '/inc/mysql_pdo_test.inc';
$db = MySQLPDOTest::factory();
$db->exec("DROP TABLE IF EXISTS pdo_mysql_read_timeout");
?>
--EXPECT--
trickling query: PDOException
trickling query stopped early: bool(true)
