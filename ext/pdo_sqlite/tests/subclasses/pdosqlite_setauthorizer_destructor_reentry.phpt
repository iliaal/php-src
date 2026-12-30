--TEST--
Pdo\Sqlite::setAuthorizer() when the old callback destructor installs a replacement
--EXTENSIONS--
pdo_sqlite
--FILE--
<?php
class Evil {
    public $db;
    public bool $armed = false;
    function __invoke(...$args) { return Pdo\Sqlite::OK; }
    function __destruct() {
        echo "dtor\n";
        if ($this->armed) {
            $this->armed = false;
            $this->db->setAuthorizer(fn () => Pdo\Sqlite::DENY);
            echo "reentered\n";
        }
    }
}
$db = new Pdo\Sqlite('sqlite::memory:');
$e = new Evil;
$e->db = $db;
$db->setAuthorizer($e);
$e->armed = true;
unset($e);
$db->setAuthorizer(null);
echo "replaced\n";
try {
    $db->query("SELECT 1");
} catch (Throwable $ex) {
    echo $ex::class, ": ", $ex->getMessage(), "\n";
}
?>
--EXPECT--
dtor
reentered
replaced
PDOException: SQLSTATE[HY000]: General error: 23 not authorized
