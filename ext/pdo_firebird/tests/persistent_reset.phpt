--TEST--
PDO_Firebird: persistent connections reset transaction state and formats on reuse
--EXTENSIONS--
pdo_firebird
--SKIPIF--
<?php require('skipif.inc'); ?>
--XLEAK--
A bug in firebird causes a memory leak when calling `isc_attach_database()`.
See https://github.com/FirebirdSQL/firebird/issues/7849
--FILE--
<?php
require("testdb.inc");
$table = "persistent_reset_pdo_firebird";
function persistent_connection(array $options = []) {
    return new PDO(PDO_FIREBIRD_TEST_DSN, PDO_FIREBIRD_TEST_USER, PDO_FIREBIRD_TEST_PASS,
        $options + [PDO::ATTR_PERSISTENT => true]);
}

$dbh = getDbConnection();
$dbh->exec("CREATE TABLE {$table} (val INT, d DATE)");
unset($dbh);

$dbh = persistent_connection();
$id = $dbh->query('SELECT CURRENT_CONNECTION FROM RDB$DATABASE')->fetchColumn();
$dbh->setAttribute(Pdo\Firebird::ATTR_DATE_FORMAT, 'Y----m----d');
$dbh->setAttribute(Pdo\Firebird::ATTR_TIME_FORMAT, 'H::::i::::s');
$dbh->setAttribute(Pdo\Firebird::ATTR_TIMESTAMP_FORMAT, 'Y----m----d....H::::i::::s');
$dbh->setAttribute(PDO::ATTR_FETCH_TABLE_NAMES, true);
$dbh->setAttribute(Pdo\Firebird::TRANSACTION_ISOLATION_LEVEL, Pdo\Firebird::SERIALIZABLE);
$dbh->setAttribute(Pdo\Firebird::WRITABLE_TRANSACTION, false);
$dbh->setAttribute(PDO::ATTR_AUTOCOMMIT, false);
unset($dbh);

$dbh = persistent_connection();
echo "same connection: "; var_dump($dbh->query('SELECT CURRENT_CONNECTION FROM RDB$DATABASE')->fetchColumn() === $id);
echo "autocommit: "; var_dump($dbh->getAttribute(PDO::ATTR_AUTOCOMMIT));
echo "writable: "; var_dump($dbh->getAttribute(Pdo\Firebird::WRITABLE_TRANSACTION));
echo "repeatable read: "; var_dump($dbh->getAttribute(Pdo\Firebird::TRANSACTION_ISOLATION_LEVEL) === Pdo\Firebird::REPEATABLE_READ);
echo "date format: ", $dbh->getAttribute(Pdo\Firebird::ATTR_DATE_FORMAT), "\n";
echo "time format: ", $dbh->getAttribute(Pdo\Firebird::ATTR_TIME_FORMAT), "\n";
echo "timestamp format: ", $dbh->getAttribute(Pdo\Firebird::ATTR_TIMESTAMP_FORMAT), "\n";
echo "fetch table names: "; var_dump($dbh->getAttribute(PDO::ATTR_FETCH_TABLE_NAMES));
$dbh->exec("INSERT INTO {$table} VALUES (1, DATE '2026-12-19')");
echo "inserted after reset: "; var_dump($dbh->query("SELECT val, d FROM {$table}")->fetch(PDO::FETCH_NUM));

$dbh->beginTransaction();
$dbh->exec("INSERT INTO {$table} VALUES (2, DATE '2026-12-20')");
unset($dbh);

$dbh = persistent_connection([PDO::ATTR_AUTOCOMMIT => false]);
echo "constructor autocommit off: "; var_dump($dbh->getAttribute(PDO::ATTR_AUTOCOMMIT));
try {
    $dbh->exec("INSERT INTO {$table} VALUES (3, DATE '2026-12-21')");
    echo "insert without transaction unexpectedly succeeded\n";
} catch (PDOException $e) {
    echo "insert without transaction rejected\n";
}
$dbh->beginTransaction();
$dbh->exec("INSERT INTO {$table} VALUES (3, DATE '2026-12-21')");
$dbh->commit();
unset($dbh);

$dbh = persistent_connection();
echo "rows after manual commit: "; var_dump($dbh->query("SELECT val FROM {$table} ORDER BY val")->fetchAll(PDO::FETCH_COLUMN));
?>
--CLEAN--
<?php
require 'testdb.inc';
$dbh = getDbConnection();
@$dbh->exec("DROP TABLE persistent_reset_pdo_firebird");
?>
--EXPECT--
same connection: bool(true)
autocommit: bool(true)
writable: bool(true)
repeatable read: bool(true)
date format: %Y-%m-%d
time format: %H:%M:%S
timestamp format: %Y-%m-%d %H:%M:%S
fetch table names: bool(false)
inserted after reset: array(2) {
  [0]=>
  int(1)
  [1]=>
  string(10) "2026-12-19"
}
constructor autocommit off: bool(false)
insert without transaction rejected
rows after manual commit: array(2) {
  [0]=>
  int(1)
  [1]=>
  int(3)
}
