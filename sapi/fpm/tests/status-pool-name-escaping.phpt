--TEST--
FPM: pool name is escaped in status HTML, XML and JSON formats
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php

require_once "tester.inc";

$cfg = <<<EOT
[global]
error_log = {{FILE:LOG}}
[<svg onload=x>\\a]
listen = {{ADDR}}
pm = static
pm.max_children = 1
pm.status_path = /status
EOT;

$tester = new FPM\Tester($cfg);
$tester->start();
$tester->expectLogStartNotices();
$html = $tester->request('html', [], '/status')->getBody();
$xml = $tester->request('xml', [], '/status')->getBody('text/xml');
$json = $tester->request('json', [], '/status')->getBody('application/json');
echo "html raw: "; var_dump(str_contains($html, '<svg'));
echo "html escaped: "; var_dump(str_contains($html, '&lt;svg onload=x&gt;'));
echo "xml raw: "; var_dump(str_contains($xml, '<svg'));
echo "xml escaped: "; var_dump(str_contains($xml, '&lt;svg onload=x&gt;'));
echo "json pool: "; var_dump(json_decode($json, true)['pool'] ?? null);
$tester->terminate();
$tester->expectLogTerminatingNotices();
$tester->close();

?>
Done
--EXPECT--
html raw: bool(false)
html escaped: bool(true)
xml raw: bool(false)
xml escaped: bool(true)
json pool: string(16) "<svg onload=x>\a"
Done
--CLEAN--
<?php
require_once "tester.inc";
FPM\Tester::clean();
?>
