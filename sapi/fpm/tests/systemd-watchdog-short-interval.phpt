--TEST--
FPM: systemd watchdog of two seconds or less is honoured
--SKIPIF--
<?php
include "skipif.inc";
$config = <<<EOT
[global]
error_log = /dev/null
systemd_interval = 10
[unconfined]
listen = {{ADDR}}
pm = static
pm.max_children = 1
EOT;
FPM\Tester::skipIfConfigFails($config);
?>
--FILE--
<?php

require_once "tester.inc";

putenv('WATCHDOG_USEC=2000000');

$cfg = <<<EOT
[global]
error_log = {{FILE:LOG}}
[unconfined]
listen = {{ADDR}}
pm = static
pm.max_children = 1
EOT;

$tester = new FPM\Tester($cfg);
$tester->start();
$tester->expectLogNotice('systemd watchdog configured to 1sec');
$tester->expectLogStartNotices();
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
?>
