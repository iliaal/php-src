--TEST--
FPM: OPcache must not constant-fold ini_get() for PHP_ADMIN_VALUE directives
--EXTENSIONS--
opcache
--SKIPIF--
<?php
include "skipif.inc";
if (!is_file(ini_get('extension_dir') . DIRECTORY_SEPARATOR . 'opcache.' . PHP_SHLIB_SUFFIX)) {
    die('skip opcache shared module not found in extension_dir');
}
?>
--FILE--
<?php

require_once "tester.inc";

$cfg = <<<EOT
[global]
error_log = {{FILE:LOG}}
[unconfined]
listen = {{ADDR:UDS}}
pm = static
pm.max_children = 1
EOT;

$code = <<<EOT
<?php
\$name = 'memory_limit';
echo 'literal=', ini_get('memory_limit'), ' live=', ini_get(\$name),
    ' upload=', ini_get('upload_tmp_dir'), ' opcache=', (int) opcache_get_status()['opcache_enabled'];
EOT;

$opcache = ini_get('extension_dir') . DIRECTORY_SEPARATOR . 'opcache.' . PHP_SHLIB_SUFFIX;
$extraArgs = ['-dzend_extension=' . $opcache];

$tester = new FPM\Tester($cfg, $code);
$tester->start($extraArgs, iniEntries: [
    'memory_limit' => '64M',
    'upload_tmp_dir' => '/tmp',
    'opcache.file_update_protection' => '0',
    'opcache.revalidate_freq' => '0',
]);
$tester->expectLogStartNotices();
$tester->request(headers: ['PHP_ADMIN_VALUE' => 'memory_limit=128M'], address: '{{ADDR:UDS}}')
    ->expectBody('literal=128M live=128M upload=/tmp opcache=1');
$tester->request(headers: ['PHP_ADMIN_VALUE' => 'memory_limit=64M'], address: '{{ADDR:UDS}}')->expectBody('literal=64M live=64M upload=/tmp opcache=1');
$tester->request(headers: ['PHP_ADMIN_VALUE' => 'upload_tmp_dir=/var/tmp'], address: '{{ADDR:UDS}}')
    ->expectBody('literal=64M live=64M upload=/var/tmp opcache=1');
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
