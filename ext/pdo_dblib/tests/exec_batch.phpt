--TEST--
PDO_DBLIB: exec() drains a batch and reports later errors
--EXTENSIONS--
pdo_dblib
--SKIPIF--
<?php
require __DIR__ . '/config.inc';
$db = getDbConnection();
if (!driver_supports_batch_statements_without_select($db)) die('xfail test will fail with this version of FreeTDS');
?>
--FILE--
<?php
require __DIR__ . '/config.inc';

$db = getDbConnection();
$db->exec('CREATE TABLE #exec_batch (id INT)');

try {
    $db->exec("INSERT INTO #exec_batch VALUES (1); UPDATE #exec_batch SET id = 'f'");
    echo "later error hidden\n";
} catch (PDOException $e) {
    echo $e::class, "\n";
}
var_dump($db->query('SELECT id FROM #exec_batch')->fetchAll(PDO::FETCH_COLUMN));

var_dump($db->exec('INSERT INTO #exec_batch VALUES (2); INSERT INTO #exec_batch VALUES (3), (4)'));
var_dump($db->exec('SELECT id FROM #exec_batch; INSERT INTO #exec_batch VALUES (5)'));
var_dump($db->query('SELECT id FROM #exec_batch ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
var_dump($db->exec('UPDATE #exec_batch SET id = id'));
var_dump($db->exec('CREATE TABLE #exec_batch_ddl (id INT)'));

$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
var_dump($db->exec("INSERT INTO #exec_batch VALUES (6); UPDATE #exec_batch SET id = 'f'"));
echo $db->errorCode(), "\n";
var_dump($db->query('SELECT COUNT(*) FROM #exec_batch')->fetchAll(PDO::FETCH_COLUMN));
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE #exec_batch_pk (id INT PRIMARY KEY)');
$db->exec('INSERT INTO #exec_batch_pk VALUES (1)');
foreach ([
    'INSERT INTO #exec_batch_pk VALUES (1); SELECT 1',
    'INSERT INTO #exec_batch_pk VALUES (2); INSERT INTO #exec_batch_pk VALUES (1); SELECT 1',
] as $sql) {
    try {
        $db->exec($sql);
        echo "PK error hidden\n";
    } catch (PDOException $e) {
        echo $e::class, "\n";
    }
    var_dump($db->exec('INSERT INTO #exec_batch_pk VALUES (3)'));
    $db->exec('DELETE FROM #exec_batch_pk WHERE id = 3');
}
$db->exec('CREATE TABLE #exec_batch_cast (s VARCHAR(5))');
$db->exec("INSERT INTO #exec_batch_cast VALUES ('f')");
try {
    $db->exec("INSERT INTO #exec_batch_cast VALUES ('2'); SELECT CAST(s AS INT) FROM #exec_batch_cast");
    echo "rowset error hidden\n";
} catch (PDOException $e) {
    echo $e::class, "\n";
}
var_dump($db->query('SELECT COUNT(*) FROM #exec_batch_cast')->fetchAll(PDO::FETCH_COLUMN));
?>
--EXPECT--
PDOException
array(1) {
  [0]=>
  int(1)
}
int(1)
int(4)
array(5) {
  [0]=>
  int(1)
  [1]=>
  int(2)
  [2]=>
  int(3)
  [3]=>
  int(4)
  [4]=>
  int(5)
}
int(5)
bool(false)
bool(false)
HY000
array(1) {
  [0]=>
  int(6)
}
PDOException
int(1)
PDOException
int(1)
PDOException
array(1) {
  [0]=>
  int(2)
}
