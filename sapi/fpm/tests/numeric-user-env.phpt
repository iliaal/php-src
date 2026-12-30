--TEST--
FPM: Numeric pool user sets USER and HOME
--SKIPIF--
<?php
include "skipif.inc";
FPM\Tester::skipIfNotRoot();
FPM\Tester::skipIfUserDoesNotExist('www-data');
?>
--FILE--
<?php

require_once "tester.inc";

$pw = posix_getpwnam('www-data');
$uid = $pw['uid'];

$cfg = <<<EOT
[global]
error_log = {{FILE:LOG}}
[unconfined]
listen = {{ADDR}}
user = $uid
pm = static
pm.max_children = 1
EOT;

$code = <<<EOT
<?php
echo getenv('USER'), " ", getenv('HOME');
EOT;

$tester = new FPM\Tester($cfg, $code);
$tester->start();
$tester->expectLogStartNotices();
$tester->request()->expectBody($pw['name'] . ' ' . $pw['dir']);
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
