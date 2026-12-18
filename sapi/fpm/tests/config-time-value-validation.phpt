--TEST--
FPM: Negative and out of range time values are rejected
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php

require_once "tester.inc";

foreach (['-5', '3000000', '999999d', '12x3'] as $value) {
    $cfg = <<<EOT
    [global]
    error_log = {{FILE:LOG}}
    pid = {{FILE:PID}}
    [unconfined]
    listen = {{ADDR}}
    pm = static
    pm.max_children = 1
    request_terminate_timeout = $value
    EOT;

    $tester = new FPM\Tester($cfg);
    $tester->start(['-tt']);
    $tester->expectLogError(
        "\\[%s:%d\\] unable to parse value for entry 'request_terminate_timeout': invalid time value"
    );
    $tester->close();
}

?>
Done
--EXPECT--
Done
--CLEAN--
<?php
require_once "tester.inc";
FPM\Tester::clean();
?>
