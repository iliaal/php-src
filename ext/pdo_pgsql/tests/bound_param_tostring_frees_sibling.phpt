--TEST--
A __toString() conversion freeing another bound parameter does not cause a use-after-free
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
$pdo = PDOTest::test_factory(__DIR__ . '/common.phpt');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

class Evil {
    public function __toString(): string {
        $GLOBALS['a'] = 'x';
        return 'y';
    }
}
$GLOBALS['a'] = str_repeat('A', 8192);
$b = 'placeholder';
$stmt = $pdo->prepare('SELECT octet_length(?::bytea), ?::text');
$stmt->bindParam(1, $GLOBALS['a'], PDO::PARAM_LOB);
$stmt->bindParam(2, $b);
$b = new Evil;
$stmt->execute();
var_dump($stmt->fetch(PDO::FETCH_NUM));
?>
--EXPECT--
array(2) {
  [0]=>
  string(4) "8192"
  [1]=>
  string(1) "y"
}
