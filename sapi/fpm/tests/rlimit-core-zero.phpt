--TEST--
FPM: rlimit_core = 0 disables core dumps for the pool
--EXTENSIONS--
posix
--SKIPIF--
<?php
include "skipif.inc";
if (PHP_OS_FAMILY !== 'Linux') {
    die('skip /proc/self/limits is Linux only');
}
[, $hard] = posix_getrlimit(POSIX_RLIMIT_CORE);
if ($hard !== 'unlimited' && $hard < 1048576) {
    die('skip hard core limit too low');
}
?>
--FILE--
<?php

require_once "tester.inc";

[, $hard] = posix_getrlimit(POSIX_RLIMIT_CORE);
posix_setrlimit(POSIX_RLIMIT_CORE, 1048576, $hard === 'unlimited' ? -1 : $hard);

$cfg = <<<EOT
[global]
error_log = {{FILE:LOG:ERR}}
[unconfined]
listen = {{ADDR}}
pm = static
pm.max_children = 1
rlimit_core = 0
EOT;

$code = <<<PHP
<?php
foreach (file('/proc/self/limits') as \$line) {
    if (str_starts_with(\$line, 'Max core file size')) {
        preg_match('/^Max core file size\s+(\S+)/', \$line, \$m);
        echo 'core soft limit: ', \$m[1];
    }
}
PHP;

$tester = new FPM\Tester($cfg, $code);
$tester->start();
$tester->expectLogStartNotices();
$tester->request()->expectBody('core soft limit: 0');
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
