--TEST--
PDO_ODBC a failing LOB stream does not loop forever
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

class FailStream {
    public $context;
    public static $reads = 0;
    public function stream_open($path, $mode, $options, &$opened_path) { return true; }
    public function stream_read($count) {
        self::$reads++;
        return self::$reads <= 100 ? false : "";
    }
    public function stream_eof() { return self::$reads > 100; }
    public function stream_stat() { return ['size' => 100, 'mode' => 0100644]; }
}
stream_wrapper_register('failstream', FailStream::class);

$pdo = new PDO(PDO_ODBC_SQLITE_DSN, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE TABLE t (x BLOB)");
$file = fopen('failstream://x', 'r');
$stmt = $pdo->prepare("INSERT INTO t VALUES (?)");
$stmt->bindParam(1, $file, PDO::PARAM_LOB);
try {
    $stmt->execute();
} catch (Throwable $e) {
    echo $e::class, ": ", $e->getMessage(), PHP_EOL;
}
echo "reads: "; var_dump(FailStream::$reads);
unset($stmt);
echo "rows: "; var_dump($pdo->query("SELECT count(*) FROM t")->fetchColumn());
?>
--EXPECTF--
PDOException: SQLSTATE[HY000]: General error: Failed to read LOB stream (PDOStatement::execute[0] at %s:%d)
reads: int(1)
rows: string(1) "0"
