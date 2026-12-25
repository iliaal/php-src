--TEST--
FPM: Directives after an include stay in the including section
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php

require_once "tester.inc";

$cfg['main'] = <<<EOT
[global]
error_log = {{FILE:LOG}}
[www]
listen = {{ADDR[www]}}
pm = static
pm.max_children = 1
include = {{INCLUDE:CONF}}
pm.max_requests = 123
EOT;

$cfg['other'] = <<<EOT
[other]
listen = {{ADDR[other]}}
pm = static
pm.max_children = 1
pm.max_requests = 456
EOT;

$tester = new FPM\Tester($cfg);
$tester->start(['-tt']);
$tester->expectLogConfigOptions(['pm.max_requests = 123', 'pm.max_requests = 456']);
$tester->close();

?>
Done
--EXPECT--
Done
--CLEAN--
<?php
require_once "tester.inc";
FPM\Tester::clean();
?>
