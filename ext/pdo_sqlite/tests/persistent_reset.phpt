--TEST--
Persistent SQLite connections drop session data but keep PRAGMAs on reuse
--EXTENSIONS--
pdo_sqlite
--FILE--
<?php
$options = [PDO::ATTR_PERSISTENT => true];

$db = new PDO('sqlite::memory:', null, null, $options);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec('PRAGMA cache_size = 1234');
$db->exec('CREATE TABLE main_data (v TEXT)');
$db->exec("INSERT INTO main_data VALUES ('kept')");
$db->exec("ATTACH ':memory:' AS aux");
$db->exec('CREATE TABLE aux.secret (v TEXT)');
$db->exec("INSERT INTO aux.secret VALUES ('aux-secret')");
$db->exec('CREATE TEMP TABLE parent (id INTEGER PRIMARY KEY)');
$db->exec('CREATE TEMP TABLE child (id INTEGER REFERENCES parent(id))');
$db->exec('INSERT INTO parent VALUES (1)');
$db->exec('INSERT INTO child VALUES (1)');
$db->exec('CREATE TEMP VIEW secret_view AS SELECT id FROM parent');
$db->exec('CREATE TEMP TRIGGER secret_trigger AFTER INSERT ON main_data BEGIN INSERT INTO main_data VALUES (\'triggered\'); END');
$db->sqliteCreateFunction('secret_function', fn() => 'secret', 0);
$db->sqliteCreateCollation('secret_collation', fn($x, $y) => strcmp($y, $x));
$db->exec('BEGIN');
$db->exec("INSERT INTO main_data VALUES ('uncommitted')");
unset($db);

$db = new PDO('sqlite::memory:', null, null, $options);
echo "in transaction: "; var_dump($db->inTransaction());
echo "main data: "; var_dump($db->query('SELECT v FROM main_data ORDER BY rowid')->fetchAll(PDO::FETCH_COLUMN));
echo "temp objects: "; var_dump($db->query("SELECT count(*) FROM temp.sqlite_master WHERE name NOT LIKE 'sqlite_%'")->fetchColumn());
echo "aux attached: "; var_dump(in_array('aux', array_column($db->query('PRAGMA database_list')->fetchAll(PDO::FETCH_ASSOC), 'name'), true));
echo "foreign keys: "; var_dump($db->query('PRAGMA foreign_keys')->fetchColumn());
echo "cache size: "; var_dump($db->query('PRAGMA cache_size')->fetchColumn());
foreach (["SELECT secret_function()", "SELECT 'a' UNION SELECT 'b' ORDER BY 1 COLLATE secret_collation", 'SELECT * FROM aux.secret'] as $sql) {
    try {
        $db->query($sql);
        echo "$sql unexpectedly succeeded\n";
    } catch (PDOException $e) {
        echo $e::class, ": ", $e->getMessage(), PHP_EOL;
    }
}
$db->exec("INSERT INTO main_data VALUES ('after')");
echo "temp trigger did not fire: "; var_dump($db->query('SELECT v FROM main_data ORDER BY rowid')->fetchAll(PDO::FETCH_COLUMN));
$db->exec('CREATE TEMP TABLE sequence_t (id INTEGER PRIMARY KEY AUTOINCREMENT)');
$db->exec("INSERT INTO temp.sqlite_sequence VALUES ('future', 999)");
unset($db);
$db = new PDO('sqlite::memory:', null, null, $options);
$db->exec('CREATE TEMP TABLE future (id INTEGER PRIMARY KEY AUTOINCREMENT)');
$db->exec('INSERT INTO future DEFAULT VALUES');
echo "future id: "; var_dump($db->query('SELECT id FROM future')->fetchColumn());
unset($db);

class ReacquiringHolder {
    public function __invoke() { return 1; }
    public function __destruct() {
        $GLOBALS['new_owner'] = new PDO('sqlite::memory:', null, null, [PDO::ATTR_PERSISTENT => true]);
        $GLOBALS['new_owner']->exec("CREATE TEMP TABLE mine (v TEXT)");
        $GLOBALS['new_owner']->exec("INSERT INTO mine VALUES ('new-owner')");
        $GLOBALS['new_owner']->sqliteCreateFunction('mine_fn', fn() => 7, 0);
    }
}
$db = new PDO('sqlite::memory:', null, null, $options);
$db->sqliteCreateFunction('old', new ReacquiringHolder, 0);
unset($db);
echo "reacquired temp: "; var_dump($GLOBALS['new_owner']->query('SELECT v FROM mine')->fetchColumn());
echo "reacquired function: "; var_dump($GLOBALS['new_owner']->query('SELECT mine_fn()')->fetchColumn());
unset($GLOBALS['new_owner']);
$db = new PDO('sqlite::memory:', null, null, $options);
echo "temp after final owner: "; var_dump($db->query("SELECT count(*) FROM temp.sqlite_master WHERE substr(name, 1, 7) <> 'sqlite_'")->fetchColumn());
?>
--EXPECT--
in transaction: bool(false)
main data: array(1) {
  [0]=>
  string(4) "kept"
}
temp objects: int(0)
aux attached: bool(false)
foreign keys: int(1)
cache size: int(1234)
PDOException: SQLSTATE[HY000]: General error: 1 no such function: secret_function
PDOException: SQLSTATE[HY000]: General error: 1 no such collation sequence: secret_collation
PDOException: SQLSTATE[HY000]: General error: 1 no such table: aux.secret
temp trigger did not fire: array(2) {
  [0]=>
  string(4) "kept"
  [1]=>
  string(5) "after"
}
future id: int(1)
reacquired temp: string(9) "new-owner"
reacquired function: int(7)
temp after final owner: int(0)
