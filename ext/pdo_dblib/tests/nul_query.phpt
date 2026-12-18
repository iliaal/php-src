--TEST--
PDO_DBLIB: SQL containing NUL bytes is rejected instead of truncated
--EXTENSIONS--
pdo_dblib
--SKIPIF--
<?php
require __DIR__ . '/config.inc';
getDbConnection();
?>
--FILE--
<?php
require __DIR__ . '/config.inc';

$db = getDbConnection();
$db->exec('CREATE TABLE #nul_query (id INT, tenant INT)');
$db->exec('INSERT INTO #nul_query VALUES (1, 1), (1, 2)');

foreach ([
    fn() => $db->exec("DELETE FROM #nul_query WHERE id = 1\0 AND tenant = 2"),
    fn() => $db->prepare("SELECT 1\0")->execute(),
    fn() => $db->prepare('SELECT ?')->execute(["a\0b"]),
] as $fn) {
    try {
        $fn();
        echo "NUL accepted\n";
    } catch (PDOException $e) {
        echo $e::class, ": ", $e->getCode(), ": ",
            str_contains($e->getMessage(), 'NUL bytes') ? 'NUL bytes' : $e->getMessage(), "\n";
    }
}
var_dump($db->query('SELECT COUNT(*) FROM #nul_query')->fetchAll(PDO::FETCH_NUM)[0]);
var_dump($db->exec('DELETE FROM #nul_query WHERE tenant = 2'));
var_dump($db->query('SELECT COUNT(*) FROM #nul_query')->fetchAll(PDO::FETCH_NUM)[0]);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
var_dump($db->exec("SELECT 1\0"), $db->errorCode(), str_contains($db->errorInfo()[2], 'NUL bytes'));
$stmt = $db->prepare('SELECT ?');
var_dump($stmt->execute(["a\0b"]), $stmt->errorCode(), str_contains($stmt->errorInfo()[2], 'NUL bytes'));
$warnings = 0;
set_error_handler(function () use (&$warnings) { $warnings++; return true; });
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_WARNING);
$db->exec("SELECT 1\0");
$db->prepare('SELECT ?')->execute(["a\0b"]);
restore_error_handler();
echo "warnings: $warnings\n";
?>
--EXPECT--
PDOException: HY000: NUL bytes
PDOException: HY000: NUL bytes
PDOException: HY000: NUL bytes
array(1) {
  [0]=>
  int(2)
}
int(1)
array(1) {
  [0]=>
  int(1)
}
bool(false)
string(5) "HY000"
bool(true)
bool(false)
string(5) "HY000"
bool(true)
warnings: 2
