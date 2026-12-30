--TEST--
PDO ODBC exec() processes every result in a batch
--EXTENSIONS--
pdo_odbc
--SKIPIF--
<?php
require 'ext/pdo/tests/pdo_test.inc';
PDOTest::skip();
$db = PDOTest::test_factory(__DIR__ . '/common.phpt');
if ($db->getAttribute(PDO::ATTR_SERVER_INFO) !== 'Microsoft SQL Server') {
    die('skip MS SQL Server specific test');
}
?>
--FILE--
<?php
require 'ext/pdo/tests/pdo_test.inc';
$db = PDOTest::test_factory(__DIR__ . '/common.phpt');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE exec_batch_results (id INT)');
$db->exec('CREATE TABLE exec_batch_results_str (s VARCHAR(5))');
$db->exec("INSERT INTO exec_batch_results_str VALUES ('1'), ('f')");

var_dump($db->exec('INSERT INTO exec_batch_results VALUES (1), (2);'
    . ' INSERT INTO exec_batch_results VALUES (3)'));
var_dump($db->exec('SELECT id FROM exec_batch_results;'
    . ' UPDATE exec_batch_results SET id = id + 10'));
var_dump($db->query('SELECT id FROM exec_batch_results ORDER BY id')
    ->fetchAll(PDO::FETCH_COLUMN));

foreach ([
    'INSERT INTO exec_batch_results VALUES (4); INSERT INTO exec_batch_results_missing VALUES (5)',
    'UPDATE exec_batch_results SET id = 0 WHERE id = -1; INSERT INTO exec_batch_results VALUES (5);'
        . " UPDATE exec_batch_results SET id = 'f'",
    'INSERT INTO exec_batch_results VALUES (6); SELECT CAST(s AS INT) FROM exec_batch_results_str',
] as $sql) {
    try {
        $db->exec($sql);
        echo "later error hidden\n";
    } catch (PDOException $e) {
        echo $e::class, "\n";
    }
}

$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
var_dump($db->exec("INSERT INTO exec_batch_results VALUES (7); UPDATE exec_batch_results SET id = 'f'"));
echo $db->errorCode(), "\n";
var_dump($db->query('SELECT COUNT(*) FROM exec_batch_results')->fetchColumn());
?>
--CLEAN--
<?php
require 'ext/pdo/tests/pdo_test.inc';
$db = PDOTest::test_factory(__DIR__ . '/common.phpt');
$db->exec('DROP TABLE IF EXISTS exec_batch_results');
$db->exec('DROP TABLE IF EXISTS exec_batch_results_str');
?>
--EXPECT--
int(2)
int(0)
array(3) {
  [0]=>
  string(2) "11"
  [1]=>
  string(2) "12"
  [2]=>
  string(2) "13"
}
PDOException
PDOException
PDOException
bool(false)
22018
string(1) "7"
