--TEST--
A LOB stream callback freeing another bound parameter does not cause a use-after-free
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

$db = MySQLPDOTest::factory();
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
$db->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, true);

class Evil {
    public $context;
    private bool $done = false;
    public function stream_open($path, $mode, $options, &$opened_path): bool {
        return true;
    }
    public function stream_read($count): string {
        if ($this->done) {
            return '';
        }
        $this->done = true;
        $GLOBALS['a'] = 'x';
        $GLOBALS['i'] = 222;
        $GLOBALS['d'] = 9.5;
        $GLOBALS['keep'] = [];
        for ($k = 0; $k < 8; $k++) {
            $GLOBALS['keep'][] = str_repeat('B', 8192);
        }
        return 'y';
    }
    public function stream_eof(): bool {
        return $this->done;
    }
    public function stream_stat(): array {
        return [];
    }
}
stream_wrapper_register('evilboundparam', Evil::class);

$GLOBALS['a'] = str_repeat('A', 8192);
$GLOBALS['i'] = 111;
$GLOBALS['d'] = 'placeholder';
$lob = fopen('evilboundparam://x', 'r');
$stmt = $db->prepare('SELECT ?, ?, ?, ?');
$stmt->bindParam(1, $GLOBALS['a']);
$stmt->bindParam(2, $GLOBALS['i'], PDO::PARAM_INT);
$stmt->bindParam(3, $GLOBALS['d']);
$stmt->bindParam(4, $lob, PDO::PARAM_LOB);
// Assign after binding, which would otherwise convert it to a string.
$GLOBALS['d'] = 1.5;
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_NUM);
echo "string intact: ";
var_dump($row[0] === str_repeat('A', 8192));
var_dump(array_slice($row, 1));

$GLOBALS['a'] = 'z';
$GLOBALS['i'] = 333;
$GLOBALS['d'] = 2.5;
$stmt->execute();
var_dump($stmt->fetch(PDO::FETCH_NUM));

$GLOBALS['a'] = null;
$stmt->execute();
var_dump($stmt->fetch(PDO::FETCH_NUM));
?>
--EXPECT--
string intact: bool(true)
array(3) {
  [0]=>
  string(3) "111"
  [1]=>
  string(3) "1.5"
  [2]=>
  string(1) "y"
}
array(4) {
  [0]=>
  string(1) "z"
  [1]=>
  string(3) "333"
  [2]=>
  string(3) "2.5"
  [3]=>
  string(1) "y"
}
array(4) {
  [0]=>
  NULL
  [1]=>
  string(3) "333"
  [2]=>
  string(3) "2.5"
  [3]=>
  string(1) "y"
}
