--TEST--
FPM: REQUEST_BODY_FILE that is not a regular file is rejected
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php

require_once "tester.inc";

$cfg = <<<EOT
[global]
error_log = {{FILE:LOG}}
[unconfined]
listen = {{ADDR}}
pm = static
pm.max_children = 1
php_admin_flag[display_errors] = Off
php_admin_flag[log_errors] = On
EOT;

$code = <<<EOT
<?php
\$body = file_get_contents('php://input');
echo "body:[\$body]\n";
EOT;

$bodyFile = __DIR__ . '/request-body-file-not-regular.txt';
file_put_contents($bodyFile, 'hello');

$tester = new FPM\Tester($cfg, $code);
$tester->start();
$tester->expectLogStartNotices();
$tester->request(headers: [
    'REQUEST_BODY_FILE' => $bodyFile,
    'CONTENT_LENGTH' => 5,
    'CONTENT_TYPE' => 'text/plain',
], method: 'POST')->expectBody("body:[hello]");
$tester->request(headers: [
    'REQUEST_BODY_FILE' => '/dev/null',
    'CONTENT_LENGTH' => 5,
    'CONTENT_TYPE' => 'text/plain',
], method: 'POST')->expectBody("body:[]")
    ->expectErrorPattern("/REQUEST_BODY_FILE: '\/dev\/null' is not a regular file/");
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
FPM\Tester::clean();
@unlink(__DIR__ . '/request-body-file-not-regular.txt');
?>
