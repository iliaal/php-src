--TEST--
Apache: Invalid response Content-Length header
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php

require_once "tester.inc";

$code = [
    'index.php' => <<<EOT
    <?php
    header('Content-Length: ' . \$_GET['v']);
    flush();
    echo str_repeat('A', 10000);
    EOT,
    'valid.php' => <<<EOT
    <?php
    header("Content-Length:\t5");
    header('Content-Length: junk', false);
    flush();
    echo 'hello';
    EOT,
];

$tester = new Apache2Handler\Tester(code: $code);
$tester->start();
$tester->expectLogStartNotices();
foreach (['-5', '+5', '5junk', 'junk', '99999999999999999999999'] as $value) {
    $response = $tester->request('v=' . urlencode($value));
    $length = $response->getHeader('Content-Length');
    if ($length !== null && $length !== '10000') {
        $tester->error("Content-Length '$value' was sent as '$length'");
        break;
    }
    if (strlen($response->getBody()) !== 10000) {
        $tester->error("Content-Length '$value' body was " . strlen($response->getBody()) . " bytes");
        break;
    }
}
$tester->request(uri: '/valid.php')
    ->expectHeader('Content-Length', '5')
    ->expectBody('hello');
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
