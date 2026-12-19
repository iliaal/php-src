--TEST--
PDO_DBLIB: persistent SQL Server connections reset the session on reuse
--EXTENSIONS--
pdo_dblib
--SKIPIF--
<?php
require __DIR__ . '/config.inc';
$db = getDbConnection();
if (!str_contains($db->query('SELECT @@VERSION')->fetchColumn(), 'Microsoft SQL Server')) {
    die('skip sp_reset_connection is specific to SQL Server');
}
?>
--FILE--
<?php
require __DIR__ . '/config.inc';
[$dsn, $user, $pass] = getCredentials();
function persistent_connection() {
    global $dsn, $user, $pass;
    return new PDO($dsn, $user, $pass, [PDO::ATTR_PERSISTENT => true, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
}

$db = getDbConnection();
$db->exec("IF OBJECT_ID('dbo.persistent_reset') IS NOT NULL DROP TABLE dbo.persistent_reset");
$db->exec('CREATE TABLE dbo.persistent_reset (v VARCHAR(20))');
unset($db);

try {
    $probe = getDbConnection();
    $probe->query("SELECT CONVERT(VARCHAR(36), connection_id) FROM sys.dm_exec_connections WHERE session_id = @@SPID")->fetchColumn();
    $identity_sql = "SELECT CONVERT(VARCHAR(36), connection_id) FROM sys.dm_exec_connections WHERE session_id = @@SPID";
    unset($probe);
} catch (PDOException $e) {
    $identity_sql = 'SELECT @@SPID';
}
$db = persistent_connection();
$spid = $db->query($identity_sql)->fetchColumn();
$database = $db->query('SELECT DB_NAME()')->fetchColumn();
$db->setAttribute(PDO::DBLIB_ATTR_SKIP_EMPTY_ROWSETS, true);
$db->exec('SET TEXTSIZE 123');
$db->exec('SET QUOTED_IDENTIFIER OFF');
$db->exec('SET CONTEXT_INFO 0x707271');
$db->exec('CREATE TABLE #secret (v VARCHAR(20))');
$db->exec("INSERT INTO #secret VALUES ('secret-1')");
$db->exec('BEGIN TRANSACTION');
$db->exec("INSERT INTO dbo.persistent_reset VALUES ('uncommitted')");
unset($db);

$db = persistent_connection();
echo "same session: "; var_dump($db->query($identity_sql)->fetchColumn() === $spid);
echo "transaction count: "; var_dump($db->query('SELECT @@TRANCOUNT')->fetchColumn());
echo "textsize: "; var_dump($db->query('SELECT @@TEXTSIZE')->fetchColumn());
echo "quoted identifier: "; var_dump($db->query('SELECT @@OPTIONS & 256')->fetchColumn());
echo "context: "; var_dump($db->query("SELECT CASE WHEN CONVERT(VARCHAR(128), CONTEXT_INFO()) LIKE '%prq%' THEN 'kept' ELSE 'cleared' END")->fetchColumn());
echo "skip empty rowsets: "; var_dump($db->getAttribute(PDO::DBLIB_ATTR_SKIP_EMPTY_ROWSETS));
echo "uncommitted rows: "; var_dump($db->query('SELECT COUNT(*) FROM dbo.persistent_reset')->fetchColumn());
try {
    $db->query('SELECT v FROM #secret');
    echo "temp table unexpectedly kept\n";
} catch (PDOException $e) {
    echo "temp table dropped\n";
}

$db->exec('USE master');
$stmt = $db->query("SELECT 'unread' AS v UNION ALL SELECT 'row2'");
$stmt->fetchColumn();
unset($stmt);
unset($db);

$db = persistent_connection();
echo "same session after unread rowset: "; var_dump($db->query($identity_sql)->fetchColumn() === $spid);
echo "database restored: "; var_dump($db->query('SELECT DB_NAME()')->fetchColumn() === $database);
echo "usable after unread rowset: "; var_dump($db->query('SELECT 1')->fetchColumn());
?>
--CLEAN--
<?php
require __DIR__ . '/config.inc';
$db = getDbConnection();
$db->exec("IF OBJECT_ID('dbo.persistent_reset') IS NOT NULL DROP TABLE dbo.persistent_reset");
?>
--EXPECT--
same session: bool(true)
transaction count: int(0)
textsize: int(2147483647)
quoted identifier: int(256)
context: string(7) "cleared"
skip empty rowsets: bool(false)
uncommitted rows: int(0)
temp table dropped
same session after unread rowset: bool(true)
database restored: bool(true)
usable after unread rowset: int(1)
