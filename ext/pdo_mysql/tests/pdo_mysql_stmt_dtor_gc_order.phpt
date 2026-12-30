--TEST--
PDO MySQL statement destruction after its connection in a cycle
--EXTENSIONS--
pdo_mysql
--SKIPIF--
<?php
require_once __DIR__ . '/inc/mysql_pdo_test.inc';
MySQLPDOTest::skip();
?>
--FILE--
<?php
require_once __DIR__ . '/inc/config.inc';
$low = new stdClass;
$db = new PDO($env['PDO_MYSQL_TEST_DSN'], $env['PDO_MYSQL_TEST_USER'], $env['PDO_MYSQL_TEST_PASS'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]);
unset($low);
$stmt = $db->prepare("THIS IS NOT VALID SQL");
var_dump($stmt->execute());
$a = [];
$a['self'] = &$a;
$a[] = $db;
$a[] = $stmt;
unset($db, $stmt, $a);
var_dump(gc_collect_cycles() > 0);
echo "done\n";
?>
--EXPECT--
bool(false)
bool(true)
done
