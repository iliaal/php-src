--TEST--
Apache: Location redirect status by request protocol and method
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php

require_once "tester.inc";

$code = <<<EOT
<?php
header('Location: /index.php');
echo 'x';
EOT;

$tester = new Apache2Handler\Tester(code: $code);
$tester->start();
$tester->expectLogStartNotices();
$tester->request(method: 'POST', body: '')->expectStatus(303);
$tester->request(method: 'PUT', body: '')->expectStatus(303);
$tester->request()->expectStatus(302);
$responses = $tester->rawRequest("POST /index.php HTTP/1.0\r\nHost: localhost\r\nContent-Length: 0\r\n\r\n", 1);
if ($responses) {
    $responses[0]->expectStatus(302);
}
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
