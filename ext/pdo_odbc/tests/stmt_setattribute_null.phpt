--TEST--
PDO_ODBC PDOStatement::setAttribute() with null does not crash
--EXTENSIONS--
pdo_odbc
--SKIPIF--
<?php
require __DIR__ . '/config.inc';
try {
    $pdo = new PDO(PDO_ODBC_SQLITE_DSN);
} catch (PDOException $e) {
    die("skip requires the SQLite3 ODBC driver");
}
?>
--FILE--
<?php
require __DIR__ . '/config.inc';
$pdo = new PDO(PDO_ODBC_SQLITE_DSN, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]);
$stmt = $pdo->prepare("SELECT 1");
echo "null: "; var_dump($stmt->setAttribute(PDO::ODBC_ATTR_ASSUME_UTF8, null));
echo "done\n";
?>
--EXPECT--
null: bool(false)
done
