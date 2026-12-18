--TEST--
pdo_sqlite: out-of-range parameter numbers are rejected
--EXTENSIONS--
pdo_sqlite
--FILE--
<?php
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

foreach ([-1, -2, PHP_INT_MAX] as $key) {
    $stmt = $db->prepare('SELECT ?');
    try {
        $stmt->execute([$key => 'x']);
        echo "no error\n";
    } catch (PDOException $e) {
        echo $e::class, ": ", $e->getMessage(), "\n";
    }
}

if (PHP_INT_SIZE === 8) {
    $stmt = $db->prepare('SELECT ?');
    try {
        $stmt->bindValue(4294967297, 'aliased');
        $stmt->execute();
        echo "no error\n";
    } catch (PDOException $e) {
        echo $e::class, ": ", $e->getMessage(), "\n";
    }
} else {
    echo "PDOException: SQLSTATE[HY093]: Invalid parameter number\n";
}

$stmt = $db->prepare('SELECT ?');
$stmt->execute(['ok']);
var_dump($stmt->fetchColumn());

$stmt = $db->prepare('SELECT :x');
$stmt->execute([':x' => 'named']);
var_dump($stmt->fetchColumn());
?>
--EXPECT--
PDOException: SQLSTATE[HY093]: Invalid parameter number
PDOException: SQLSTATE[HY093]: Invalid parameter number
PDOException: SQLSTATE[HY093]: Invalid parameter number
PDOException: SQLSTATE[HY093]: Invalid parameter number
string(2) "ok"
string(5) "named"
