--TEST--
SQLite3::setAuthorizer() when the old callback destructor installs a replacement
--EXTENSIONS--
sqlite3
--FILE--
<?php
class Evil {
    public $db;
    public bool $armed = false;
    function __invoke(...$args) { return SQLite3::OK; }
    function __destruct() {
        echo "dtor\n";
        if ($this->armed) {
            $this->armed = false;
            $this->db->setAuthorizer(fn () => SQLite3::DENY);
            echo "reentered\n";
        }
    }
}
$db = new SQLite3(':memory:');
$e = new Evil;
$e->db = $db;
$db->setAuthorizer($e);
$e->armed = true;
unset($e);
$db->setAuthorizer(null);
echo "replaced\n";
var_dump(@$db->querySingle("SELECT 1"));
echo $db->lastErrorMsg(), "\n";
?>
--EXPECT--
dtor
reentered
replaced
bool(false)
not authorized
