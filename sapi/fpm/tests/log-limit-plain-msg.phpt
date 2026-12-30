--TEST--
FPM: Log message without errno is truncated to log_limit
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php

require_once "tester.inc";

$pool = str_repeat('p', 600);

$cfg = <<<EOT
[global]
error_log = {{FILE:LOG}}
log_limit = 512
[$pool]
listen = {{ADDR}}
pm = static
EOT;

$tester = new FPM\Tester($cfg);
$tester->start();
$tester->expectLogPattern('/^\[[^\]]+\] ALERT: \[pool p{400,}\.\.\.$/');
$tester->close(true);

?>
Done
--EXPECT--
Done
--CLEAN--
<?php
require_once "tester.inc";
FPM\Tester::clean();
?>
