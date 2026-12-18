--TEST--
Pdo\Sqlite authorizer callback cannot modify the connection being prepared
--EXTENSIONS--
pdo_sqlite
--FILE--
<?php
$db = new Pdo\Sqlite('sqlite::memory:');
$db->exec("ATTACH ':memory:' AS aux; CREATE TABLE aux.t(x); INSERT INTO aux.t VALUES(1); CREATE TABLE t(x); INSERT INTO t VALUES(1),(2)");
$other = new Pdo\Sqlite('sqlite::memory:');
$s = $db->prepare("SELECT x FROM t");
$s->execute();
var_dump($s->fetchColumn());
$actions = [
    'exec' => fn () => $db->exec("DETACH aux"),
    'prepare' => fn () => $db->prepare("SELECT 1"),
    'begin' => fn () => $db->beginTransaction(),
    'function' => fn () => $db->createFunction('f', fn () => 1, 0),
    'authorizer' => fn () => $db->setAuthorizer(null),
    'attribute' => fn () => $db->setAttribute(PDO::ATTR_TIMEOUT, 2),
    'fetch' => fn () => $s->fetchColumn(),
    'other' => fn () => $other->exec("CREATE TABLE t(x)"),
    'quote' => fn () => $db->quote("a"),
];
foreach ($actions as $name => $fn) {
    $n = 0;
    $db->setAuthorizer(function () use (&$n, $fn, $name) {
        if ($n++ === 0) {
            try {
                $r = $fn();
                echo "$name: ok ";
                var_dump(is_scalar($r) ? $r : gettype($r));
            } catch (Throwable $e) {
                echo "$name: ", $e::class, ": ", $e->getMessage(), "\n";
            }
        }
        return Pdo\Sqlite::OK;
    });
    $db->query("SELECT * FROM aux.t")->fetchAll();
    $db->setAuthorizer(null);
}
echo "done ";
var_dump($db->query("SELECT * FROM aux.t")->fetchColumn());
?>
--EXPECT--
int(1)
exec: Error: Cannot modify a PDO SQLite connection inside its authorizer callback
prepare: Error: Cannot modify a PDO SQLite connection inside its authorizer callback
begin: Error: Cannot modify a PDO SQLite connection inside its authorizer callback
function: Error: Cannot modify a PDO SQLite connection inside its authorizer callback
authorizer: Error: Cannot modify a PDO SQLite connection inside its authorizer callback
attribute: Error: Cannot modify a PDO SQLite connection inside its authorizer callback
fetch: Error: Cannot modify a PDO SQLite connection inside its authorizer callback
other: ok int(0)
quote: ok string(3) "'a'"
done int(1)
