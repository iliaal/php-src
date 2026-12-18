--TEST--
Apache: phpinfo() in opcache preload
--EXTENSIONS--
opcache
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php

require_once "tester.inc";

$code = [
    'index.php' => <<<EOT
    <?php
    echo preloaded_phpinfo();
    EOT,
    'preload.php' => <<<EOT
    <?php
    ob_start();
    phpinfo(INFO_MODULES);
    ob_end_clean();
    function preloaded_phpinfo(): string { return "ok"; }
    EOT,
];

$tester = new Apache2Handler\Tester(code: $code);
$ini = [
    'opcache.enable' => '1',
    'opcache.file_cache_only' => '0',
    'opcache.preload' => $tester->getDocRoot() . '/preload.php',
];
$opcache = ini_get('extension_dir') . DIRECTORY_SEPARATOR . 'opcache.' . PHP_SHLIB_SUFFIX;
if (is_file($opcache)) {
    $ini['zend_extension'] = $opcache;
}
$tester->start(iniEntries: $ini);
$tester->expectLogStartNotices();
$tester->request()->expectBody('ok');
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
Apache2Handler\Tester::clean();
?>
