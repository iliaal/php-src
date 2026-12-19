--TEST--
PDO_DBLIB: timeouts are range checked and apply process-wide
--EXTENSIONS--
pdo_dblib
--SKIPIF--
<?php
if (getenv("SKIP_SLOW_TESTS")) die("skip slow test");
require __DIR__ . '/config.inc';
getDbConnection();
?>
--FILE--
<?php
require __DIR__ . '/config.inc';
[$dsn, $user, $pass] = getCredentials();
$invalid = [-1, -5];
$invalid_types = [-0.5, 18446744073709551616.0, '99999999999999999999'];
if (PHP_INT_SIZE > 4) {
    $invalid[] = 2147483648;
    $invalid[] = 4294967297;
}

$rejected = 0;
$message = null;
foreach ([PDO::ATTR_TIMEOUT, PDO::DBLIB_ATTR_QUERY_TIMEOUT, PDO::DBLIB_ATTR_CONNECTION_TIMEOUT] as $attr) {
    foreach ($invalid as $value) {
        try {
            new PDO($dsn, $user, $pass, [$attr => $value]);
            echo "constructor accepted invalid timeout\n";
        } catch (ValueError $e) {
            $rejected++;
            $message = $e::class . ": " . $e->getMessage();
        }
    }
}
foreach ($invalid_types as $value) {
    try {
        new PDO($dsn, $user, $pass, [PDO::DBLIB_ATTR_CONNECTION_TIMEOUT => $value]);
        echo "constructor accepted coerced timeout\n";
    } catch (TypeError $e) {
        $rejected++;
    }
}
echo "constructor rejections: "; var_dump($rejected === 3 * count($invalid) + count($invalid_types));
echo $message, PHP_EOL;

$db = getDbConnection();
$rejected = 0;
foreach ([PDO::ATTR_TIMEOUT, PDO::DBLIB_ATTR_QUERY_TIMEOUT, PDO::DBLIB_ATTR_CONNECTION_TIMEOUT] as $attr) {
    foreach ($invalid as $value) {
        try {
            $db->setAttribute($attr, $value);
            echo "setAttribute accepted invalid timeout\n";
        } catch (ValueError $e) {
            $rejected++;
        }
    }
}
echo "setAttribute rejections: "; var_dump($rejected === 3 * count($invalid));
echo "zero timeout: "; var_dump($db->setAttribute(PDO::ATTR_TIMEOUT, 0));
echo "usable: "; var_dump($db->query('SELECT 1')->fetchColumn());

$other = getDbConnection(PDO::class, []);
$other->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_TIMEOUT, 1);
try {
    $other->exec("WAITFOR DELAY '00:00:02'");
    echo "process-wide timeout did not apply\n";
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? null) !== 20003) {
        throw $e;
    }
    echo "process-wide timeout applied\n";
}
$db->setAttribute(PDO::ATTR_TIMEOUT, 30);
$persistent = new PDO($dsn, $user, $pass, [PDO::ATTR_PERSISTENT => true]);
unset($persistent);
try {
    new PDO($dsn, $user, $pass, [PDO::ATTR_PERSISTENT => true, PDO::DBLIB_ATTR_CONNECTION_TIMEOUT => -1]);
    echo "persistent reuse accepted invalid timeout\n";
} catch (ValueError $e) {
    echo "persistent reuse rejected invalid timeout\n";
}
?>
--EXPECT--
constructor rejections: bool(true)
ValueError: PDO dblib timeout must be between 0 and 2147483647 seconds
setAttribute rejections: bool(true)
zero timeout: bool(true)
usable: int(1)
process-wide timeout applied
persistent reuse rejected invalid timeout
