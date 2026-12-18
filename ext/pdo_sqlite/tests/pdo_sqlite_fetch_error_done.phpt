--TEST--
PDO SQLite fetch error does not replay the statement
--EXTENSIONS--
pdo_sqlite
--FILE--
<?php
$db = new Pdo\Sqlite('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]);
$db->exec('CREATE TABLE n(x INTEGER)');
$db->exec('INSERT INTO n VALUES(1),(2),(3)');
$armed = false;
$seen = [];
$db->createFunction('f', function ($v) use (&$armed, &$seen) {
    $seen[] = $v;
    if ($v == 2 && $armed) {
        throw new RuntimeException('boom2');
    }
    return $v * 10;
});
$s = $db->prepare('SELECT f(x) FROM n');
var_dump($s->execute());
$armed = true;
var_dump($s->fetchColumn());
try {
    $s->fetchColumn();
} catch (Throwable $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
echo "seen=", implode(',', $seen), "\n";
$armed = false;
echo "refetch: ";
var_dump($s->fetchColumn());
echo "seen=", implode(',', $seen), "\n";
echo "reexecute: ";
var_dump($s->execute());
var_dump($s->fetchColumn());
?>
--EXPECT--
bool(true)
int(10)
RuntimeException: boom2
seen=1,2
refetch: bool(false)
seen=1,2
reexecute: bool(true)
int(10)
