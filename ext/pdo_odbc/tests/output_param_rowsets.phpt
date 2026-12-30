--TEST--
PDO ODBC output parameters are read after the last rowset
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
$db->exec('CREATE PROCEDURE output_param_rowsets @o VARCHAR(50) OUTPUT AS BEGIN'
    . " SET NOCOUNT ON; SELECT 1 AS a; SELECT 2 AS b; SET @o = 'final-value'; END");
$db->exec('CREATE PROCEDURE output_param_rowsets_null @o VARCHAR(50) OUTPUT AS BEGIN'
    . ' SET NOCOUNT ON; SELECT 1 AS a; SET @o = NULL; END');
$db->exec('CREATE PROCEDURE output_param_rowsets_none @o VARCHAR(50) OUTPUT AS BEGIN'
    . " SET NOCOUNT ON; SET @o = 'no-rowset'; END");

$st = $db->prepare('{call output_param_rowsets(?)}');
$out = 'initial';
$st->bindParam(1, $out, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
$st->execute();
do {
    var_dump($st->fetchAll(PDO::FETCH_ASSOC));
} while ($st->nextRowset());
var_dump($out);

$st = $db->prepare('{call output_param_rowsets_null(?)}');
$out = 'initial';
$st->bindParam(1, $out, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
$st->execute();
do {
    $st->fetchAll(PDO::FETCH_ASSOC);
} while ($st->nextRowset());
var_dump($out);

$st = $db->prepare('{call output_param_rowsets_none(?)}');
$out = 'initial';
$st->bindParam(1, $out, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
$st->execute();
var_dump($out);

$st = $db->prepare('{call output_param_rowsets(?)}');
$out = 'initial';
$st->bindParam(1, $out, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
var_dump($st->nextRowset(), $out);

$st = $db->prepare('{call output_param_rowsets(?)}');
$out = 'initial';
$st->bindParam(1, $out, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
$st->execute();
$replacement = 'replacement';
$st->bindParam(1, $replacement, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
while ($st->nextRowset());
var_dump($replacement);

$st = $db->prepare('{call output_param_rowsets(?)}');
$out = 'initial';
$st->bindParam(1, $out, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 50);
$st->execute();
$out = new class($st) {
    public function __construct(private PDOStatement $st) {}
    public function __destruct() {
        try {
            $this->st->nextRowset();
        } catch (Error $e) {
            echo $e::class, ': ', $e->getMessage(), "\n";
        }
    }
};
while ($st->nextRowset());
var_dump($out);
?>
--CLEAN--
<?php
require 'ext/pdo/tests/pdo_test.inc';
$db = PDOTest::test_factory(__DIR__ . '/common.phpt');
$db->exec('DROP PROCEDURE IF EXISTS output_param_rowsets');
$db->exec('DROP PROCEDURE IF EXISTS output_param_rowsets_null');
$db->exec('DROP PROCEDURE IF EXISTS output_param_rowsets_none');
?>
--EXPECT--
array(1) {
  [0]=>
  array(1) {
    ["a"]=>
    string(1) "1"
  }
}
array(1) {
  [0]=>
  array(1) {
    ["b"]=>
    string(1) "2"
  }
}
string(11) "final-value"
NULL
string(9) "no-rowset"
bool(false)
string(7) "initial"
string(11) "replacement"
Error: Cannot modify a PDOStatement while parameter hooks are running
string(11) "final-value"
