--TEST--
FPM: getenv() finds FastCGI params with non-ASCII names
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
EOT;

$code = <<<EOT
<?php
var_dump(getenv("ABC\\xFFZ"));
var_dump(getenv("ABCD\\xFFZ"));
var_dump(getenv("ABCDE\\xFF"));
var_dump(getenv("ABCD"));
EOT;

$tester = new FPM\Tester($cfg, $code);
$tester->start();
$tester->expectLogStartNotices();
$tester->request(headers: [
    "ABC\xFFZ" => 'one',
    "ABCD\xFFZ" => 'two',
    "ABCDE\xFF" => 'three',
    'ABCD' => 'ascii',
])->expectBody([
    'string(3) "one"',
    'string(3) "two"',
    'string(5) "three"',
    'string(5) "ascii"',
]);
$tester->terminate();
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
