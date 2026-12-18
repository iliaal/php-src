--TEST--
PDO_ODBC a throwing parameter conversion does not execute the statement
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
$pdo = new PDO(PDO_ODBC_SQLITE_DSN, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE TABLE t (x TEXT)");

class Boom {
    public function __toString(): string {
        throw new RuntimeException("boom");
    }
}

$value = new Boom;
$stmt = $pdo->prepare("INSERT INTO t VALUES (?)");
$stmt->bindParam(1, $value, PDO::PARAM_LOB);
try {
    $stmt->execute();
} catch (Throwable $e) {
    echo $e::class, ": ", $e->getMessage(), PHP_EOL;
}
unset($stmt);

$value = "ok";
$stmt = $pdo->prepare("INSERT INTO t VALUES (?)");
$stmt->bindParam(1, $value, PDO::PARAM_STR);
$value = new Boom;
try {
    $stmt->execute();
} catch (Throwable $e) {
    echo $e::class, ": ", $e->getMessage(), PHP_EOL;
}
unset($stmt);

echo "rows: "; var_dump($pdo->query("SELECT count(*) FROM t")->fetchColumn());
?>
--EXPECT--
RuntimeException: boom
RuntimeException: boom
rows: string(1) "0"
