--TEST--
FPM: access.format output header is matched by name, not substring
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php

require_once "tester.inc";

$cfg = <<<EOT
[global]
error_log = {{FILE:LOG:ERR}}
[unconfined]
listen = {{ADDR}}
access.log = {{FILE:LOG:ACC}}
access.format = "%{X-Real}o"
pm = static
pm.max_children = 1
EOT;

$code = <<<PHP
<?php
header('X-Fake: X-Real-value');
header('X-Real: correct');
echo "OK";
PHP;

$tester = new FPM\Tester($cfg, $code);
$tester->start();
$tester->expectLogStartNotices();
$tester->request()->expectBody('OK');
$tester->terminate();
$tester->expectLogTerminatingNotices();
$tester->close();
$tester->printAccessLog();

?>
Done
--EXPECT--
correct
Done
--CLEAN--
<?php
require_once "tester.inc";
FPM\Tester::clean();
?>
