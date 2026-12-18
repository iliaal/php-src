--TEST--
FPM: invalid listen.mode is rejected
--SKIPIF--
<?php
include "skipif.inc";
FPM\Tester::skipIfRoot();
?>
--FILE--
<?php

require_once "tester.inc";

function config(string $mode): string {
    return <<<EOT
[global]
error_log = {{FILE:LOG}}
[unconfined]
listen = {{ADDR:UDS}}
listen.mode = $mode
pm = static
pm.max_children = 1
EOT;
}

foreach (['-1', '0668', '999', '07777', '0660junk'] as $mode) {
    $tester = new FPM\Tester(config($mode));
    $tester->testConfig(true, [
        "/listen\\.mode '" . preg_quote($mode, '/') . "' is not a valid octal mode/",
    ]);
}

$tester = new FPM\Tester(config('0660'));
$tester->testConfig();

?>
Done
--EXPECT--
Done
--CLEAN--
<?php
require_once "tester.inc";
FPM\Tester::clean();
?>
