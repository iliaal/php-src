--TEST--
Large object streams are closed when a failed commit ends the transaction
--EXTENSIONS--
pdo_pgsql
--SKIPIF--
<?php
require __DIR__ . '/config.inc';
require __DIR__ . '/../../../ext/pdo/tests/pdo_test.inc';
PDOTest::skip();
?>
--FILE--
<?php
require __DIR__ . '/../../../ext/pdo/tests/pdo_test.inc';
$pdo = PDOTest::test_factory(__DIR__ . '/common.phpt');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('CREATE TABLE lob_failed_commit (a int UNIQUE DEFERRABLE INITIALLY DEFERRED)');

$pdo->beginTransaction();
$oid1 = $pdo->pgsqlLOBCreate();
$oid2 = $pdo->pgsqlLOBCreate();
$stream = $pdo->pgsqlLOBOpen($oid2, 'r+b');
fwrite($stream, 'NEW-CONTENT-1111');
fclose($stream);
$pdo->commit();

foreach (['commit', 'exec'] as $mode) {
    $pdo->beginTransaction();
    $old = $pdo->pgsqlLOBOpen($oid1, 'r+b');
    $pdo->exec('INSERT INTO lob_failed_commit VALUES (1)');
    $pdo->exec('INSERT INTO lob_failed_commit VALUES (1)');
    try {
        $mode === 'commit' ? $pdo->commit() : $pdo->exec('COMMIT');
    } catch (PDOException $e) {
        echo "$mode: ", $e::class, ': ', $e->getCode(), PHP_EOL;
    }
    echo "$mode old LOB stream open: ";
    var_dump(is_resource($old));
    $pdo->beginTransaction();
    $new = $pdo->pgsqlLOBOpen($oid2, 'r+b');
    echo "$mode new LOB: ";
    var_dump(fread($new, 64));
    fclose($new);
    $pdo->exec('DELETE FROM lob_failed_commit');
    $pdo->commit();
}

$pdo->beginTransaction();
$pdo->pgsqlLOBUnlink($oid1);
$pdo->pgsqlLOBUnlink($oid2);
$pdo->commit();
?>
--CLEAN--
<?php
require __DIR__ . '/../../../ext/pdo/tests/pdo_test.inc';
$pdo = PDOTest::test_factory(__DIR__ . '/common.phpt');
$pdo->exec('DROP TABLE IF EXISTS lob_failed_commit');
?>
--EXPECT--
commit: PDOException: 23505
commit old LOB stream open: bool(false)
commit new LOB: string(16) "NEW-CONTENT-1111"
exec: PDOException: 23505
exec old LOB stream open: bool(false)
exec new LOB: string(16) "NEW-CONTENT-1111"
