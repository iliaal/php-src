--TEST--
Dom\HTMLDocument::saveXml() with a namespace declaration at every depth
--EXTENSIONS--
dom
--INI--
memory_limit=16M
--FILE--
<?php

$html = '<!DOCTYPE html><body>';
for ($i = 1; $i <= 1000; $i++) {
    $html .= '<svg xmlns:xlink="urn:' . $i . '">';
}
$html .= str_repeat('</svg>', 1000);
$doc = Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR);
$xml = $doc->saveXml();
var_dump(strlen($xml));
var_dump(substr_count($xml, '<svg'));
var_dump(str_contains($xml, 'urn:1000'));

?>
--EXPECT--
int(33071)
int(1000)
bool(true)
