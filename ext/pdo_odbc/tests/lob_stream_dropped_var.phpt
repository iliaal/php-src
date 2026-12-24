--TEST--
PDO_ODBC execute sends the values it declared when a wrapper callback changes them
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

class ChangingLobWrapper {
    public $context;
    public static ?Closure $onStat = null;
    public static ?Closure $onRead = null;
    public static ?Closure $onClose = null;
    private int $pos = 0;
    private string $data = 'hello-lob';

    public function stream_open($path, $mode, $options, &$opened_path): bool {
        return true;
    }
    public function stream_stat(): array {
        if (self::$onStat) {
            $callback = self::$onStat;
            self::$onStat = null;
            $callback();
        }
        return ['dev' => 0, 'ino' => 0, 'mode' => 0100644, 'nlink' => 1,
            'uid' => 0, 'gid' => 0, 'rdev' => 0, 'size' => strlen($this->data),
            'atime' => 0, 'mtime' => 0, 'ctime' => 0, 'blksize' => -1, 'blocks' => -1];
    }
    public function stream_read(int $count): string {
        if (self::$onRead) {
            $callback = self::$onRead;
            self::$onRead = null;
            $callback();
        }
        $chunk = substr($this->data, $this->pos, $count);
        $this->pos += strlen($chunk);
        return $chunk;
    }
    public function stream_eof(): bool {
        return $this->pos >= strlen($this->data);
    }
    public function stream_close(): void {
        if (self::$onClose) {
            $callback = self::$onClose;
            self::$onClose = null;
            $callback();
        }
    }
}
stream_wrapper_register('changinglob', ChangingLobWrapper::class);

$pdo = new PDO(PDO_ODBC_SQLITE_DSN, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE TABLE t (x BLOB, y BLOB)");

foreach (['read', 'stat'] as $mode) {
    $GLOBALS['fp'] = fopen('changinglob://x', 'rb');
    $drop = function () { $GLOBALS['fp'] = null; };
    if ($mode === 'stat') {
        ChangingLobWrapper::$onStat = $drop;
    } else {
        ChangingLobWrapper::$onRead = $drop;
    }
    $stmt = $pdo->prepare("INSERT INTO t VALUES (?, NULL)");
    $stmt->bindParam(1, $GLOBALS['fp'], PDO::PARAM_LOB);
    echo "dropped in $mode: ";
    var_dump($stmt->execute());
    unset($stmt);
}

$GLOBALS['value'] = '123456789';
$GLOBALS['fp'] = fopen('changinglob://x', 'rb');
ChangingLobWrapper::$onStat = function () {
    ChangingLobWrapper::$onRead = function () { $GLOBALS['value'] = null; };
    $GLOBALS['value'] = fopen('changinglob://victim', 'rb');
};
$stmt = $pdo->prepare("INSERT INTO t VALUES (?, ?)");
$stmt->bindParam(1, $GLOBALS['value'], PDO::PARAM_STR);
$stmt->bindParam(2, $GLOBALS['fp'], PDO::PARAM_LOB);
echo "string replaced by a stream: ";
var_dump($stmt->execute());
unset($stmt);
$GLOBALS['value'] = null;
$GLOBALS['fp'] = null;

$GLOBALS['value'] = str_repeat('A', 100);
$GLOBALS['fp'] = fopen('changinglob://x', 'rb');
ChangingLobWrapper::$onStat = function () { $GLOBALS['value'] = 'x'; };
$stmt = $pdo->prepare("INSERT INTO t VALUES (?, ?)");
$stmt->bindParam(1, $GLOBALS['value'], PDO::PARAM_STR);
$stmt->bindParam(2, $GLOBALS['fp'], PDO::PARAM_LOB);
echo "string shortened: ";
var_dump($stmt->execute());
unset($stmt);
$GLOBALS['fp'] = null;

foreach ($pdo->query("SELECT x, y FROM t") as $row) {
    var_dump($row['x'], $row['y']);
}

$pdo->exec("CREATE TABLE checked (x BLOB CHECK (length(x) < 2))");
$fp = fopen('php://memory', 'w+');
fwrite($fp, 'hello');
rewind($fp);
$id = (int) $fp;
$stmt = $pdo->prepare("INSERT INTO checked VALUES (?)");
$stmt->bindParam(1, $fp, PDO::PARAM_LOB);
try {
    $stmt->execute();
    echo "check did not fail\n";
} catch (PDOException $e) {
    echo "PDOException\n";
}
$fp = null;
echo "stream kept after failed execute: ";
var_dump(isset(get_resources()[$id]));

ChangingLobWrapper::$onStat = function () { throw new RuntimeException('stat boom'); };
$fp = fopen('changinglob://x', 'rb');
$id = (int) $fp;
$second = 'second';
$stmt = $pdo->prepare("INSERT INTO t VALUES (?, ?)");
$stmt->bindParam(1, $fp, PDO::PARAM_LOB);
$stmt->bindParam(2, $second, PDO::PARAM_STR);
try {
    $stmt->execute();
    echo "stat did not throw\n";
} catch (RuntimeException $e) {
    echo $e::class, ': ', $e->getMessage(), "\n";
}
$fp = null;
echo "stream kept after throwing stat: ";
var_dump(isset(get_resources()[$id]));

ChangingLobWrapper::$onRead = function () { throw new RuntimeException('read boom'); };
$fp = fopen('changinglob://x', 'rb');
$id = (int) $fp;
$stmt = $pdo->prepare("INSERT INTO t VALUES (?, NULL)");
$stmt->bindParam(1, $fp, PDO::PARAM_LOB);
try {
    $stmt->execute();
    echo "read did not throw\n";
} catch (RuntimeException $e) {
    echo $e::class, ': ', $e->getMessage(), "\n";
}
$fp = null;
echo "stream kept after throwing read: ";
var_dump(isset(get_resources()[$id]));
$fp = fopen('changinglob://x', 'rb');
echo "statement reusable after throwing read: ";
var_dump($stmt->execute());
$fp = null;

$GLOBALS['fp'] = fopen('changinglob://x', 'rb');
$second = fopen('changinglob://y', 'rb');
$GLOBALS['stmt'] = $pdo->prepare("INSERT INTO t VALUES (?, ?)");
$GLOBALS['stmt']->bindParam(1, $GLOBALS['fp'], PDO::PARAM_LOB);
$GLOBALS['stmt']->bindParam(2, $second, PDO::PARAM_LOB);
ChangingLobWrapper::$onRead = function () { $GLOBALS['fp'] = null; };
ChangingLobWrapper::$onClose = function () {
    try {
        $GLOBALS['stmt']->execute([]);
    } catch (Throwable $e) {
        echo "nested: ", $e::class, "\n";
    }
};
echo "close callback reenters: ";
var_dump($GLOBALS['stmt']->execute());

$GLOBALS['fp'] = fopen('changinglob://x', 'rb');
$second = fopen('changinglob://y', 'rb');
$stmt = $pdo->prepare("INSERT INTO t VALUES (?, ?)");
$stmt->bindParam(1, $GLOBALS['fp'], PDO::PARAM_LOB);
$stmt->bindParam(2, $second, PDO::PARAM_LOB);
ChangingLobWrapper::$onStat = function () {
    ChangingLobWrapper::$onStat = function () {
        fclose($GLOBALS['fp']);
        $GLOBALS['fp'] = fopen('changinglob://replacement', 'rb');
    };
};
try {
    $stmt->execute();
    echo "closed stream did not fail\n";
} catch (Throwable $e) {
    echo "closed stream: ", $e::class, "\n";
}
echo "statement reusable after closed stream: ";
var_dump($stmt->execute());

$GLOBALS['fp'] = fopen('changinglob://x', 'rb');
$GLOBALS['stmt'] = $pdo->prepare("INSERT INTO checked VALUES (?)");
$GLOBALS['stmt']->bindParam(1, $GLOBALS['fp'], PDO::PARAM_LOB);
ChangingLobWrapper::$onRead = function () { $GLOBALS['fp'] = null; };
ChangingLobWrapper::$onClose = function () {
    try {
        $GLOBALS['stmt']->execute(['x']);
    } catch (Throwable $e) {
        echo "nested after failure: ", $e::class, "\n";
    }
};
try {
    $GLOBALS['stmt']->execute();
    echo "check did not fail\n";
} catch (PDOException $e) {
    echo "outer failure kept: PDOException\n";
}

$fp = fopen('changinglob://x', 'rb');
$GLOBALS['value'] = 'first';
$GLOBALS['stmt'] = $pdo->prepare("INSERT INTO t VALUES (?, ?)");
$GLOBALS['stmt']->bindParam(1, $fp, PDO::PARAM_LOB);
$GLOBALS['stmt']->bindParam(2, $GLOBALS['value'], PDO::PARAM_STR);
ChangingLobWrapper::$onRead = function () {
    $GLOBALS['value'] = 'other';
    try {
        $GLOBALS['stmt']->execute();
    } catch (Throwable $e) {
        echo "read reenters: ", $e::class, "\n";
    }
};
var_dump($GLOBALS['stmt']->execute());
var_dump($pdo->query("SELECT y FROM t ORDER BY rowid DESC LIMIT 1")->fetchColumn());
?>
--EXPECT--
dropped in read: bool(true)
dropped in stat: bool(true)
string replaced by a stream: bool(true)
string shortened: bool(true)
string(9) "hello-lob"
NULL
string(9) "hello-lob"
NULL
string(9) "123456789"
string(9) "hello-lob"
string(100) "AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA"
string(9) "hello-lob"
PDOException
stream kept after failed execute: bool(false)
RuntimeException: stat boom
stream kept after throwing stat: bool(false)
RuntimeException: read boom
stream kept after throwing read: bool(false)
statement reusable after throwing read: bool(true)
close callback reenters: nested: Error
bool(true)
closed stream: TypeError
statement reusable after closed stream: bool(true)
nested after failure: Error
outer failure kept: PDOException
read reenters: Error
bool(true)
string(5) "first"
