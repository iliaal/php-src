--TEST--
Apache: a script that is not a regular file is refused
--SKIPIF--
<?php
include "skipif.inc";
if (!function_exists('posix_mkfifo')) {
    die('skip posix_mkfifo() is not available');
}
?>
--FILE--
<?php

require_once "tester.inc";

$cfg = <<<'EOT'
<Directory "{{DOCROOT}}">
    Options FollowSymLinks
</Directory>
EOT;

$code = [
    'index.php' => <<<EOT
    <?php
    echo "hello\n";
    EOT,
];

$tester = new Apache2Handler\Tester($cfg, $code);
$tester->start();
$tester->expectLogStartNotices();
$docroot = $tester->getDocRoot();
symlink($docroot . '/index.php', $docroot . '/link.php');
mkdir($docroot . '/dir.php');
symlink('/dev/null', $docroot . '/device.php');
posix_mkfifo($docroot . '/fifo.php', 0644);
$tester->request()->expectStatus(200)->expectBody('hello');
$tester->request(uri: '/link.php')->expectStatus(200)->expectBody('hello');
$tester->request(uri: '/dir.php')->expectStatus(403);
$deviceStatus = $tester->request(uri: '/device.php')->getStatus();
$fifoStatus = $tester->request(uri: '/fifo.php', readTimeout: 10)->getStatus();
if ($fifoStatus === null) {
    // 'w+' never blocks, whether or not a worker is waiting to read
    $fifo = fopen($docroot . '/fifo.php', 'w+');
    fwrite($fifo, "<?php echo 'fifo';");
    fclose($fifo);
}
if ($deviceStatus !== 403 || $fifoStatus !== 403) {
    $tester->error("device status " . var_export($deviceStatus, true)
        . ", FIFO status " . var_export($fifoStatus, true) . ", both expected 403");
}
$tester->request()->expectStatus(200)->expectBody('hello');
$tester->terminate();
$tester->expectLogTerminatingNotices();
$tester->close();

?>
Done
--EXPECT--
Done
--CLEAN--
<?php
require_once "tester.inc";
Apache2Handler\Tester::clean();
?>
