--TEST--
FPM: Config integers reject overflow, empty and negative values
--SKIPIF--
<?php
include "skipif.inc";
?>
--FILE--
<?php

require_once "tester.inc";

$invalid = [
    'pm.max_requests = 4294967297',
    'pm.max_requests = 99999999999999999999999',
    'pm.max_requests =',
    'pm.max_requests = -',
    'pm.max_requests = -1',
    'rlimit_files = -1',
];

foreach ($invalid as $setting) {
    $cfg = <<<EOT
[global]
error_log = {{FILE:LOG}}
[unconfined]
listen = {{ADDR}}
$setting
pm = static
pm.max_children = 1
EOT;

    $tester = new FPM\Tester($cfg);
    $tester->testConfig(true, '/is not a valid number/');
}

$cfg = <<<EOT
[global]
error_log = {{FILE:LOG}}
process.priority = -5
[unconfined]
listen = {{ADDR}}
process.priority = -5
listen.backlog = -1
pm.max_requests = 2147483647
pm = static
pm.max_children = 1
EOT;

$tester = new FPM\Tester($cfg);
if ($tester->testConfig(true) !== null) {
    echo "valid signed and boundary integers rejected\n";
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
