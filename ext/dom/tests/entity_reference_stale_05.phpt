--TEST--
Entity references with stale entity declaration 05
--EXTENSIONS--
dom
--FILE--
<?php

$dom = new DOMDocument;
$dom->loadXML(<<<XML
<!DOCTYPE foo [
<!ENTITY foo "bar">
]>
<foo><removed attr="x&foo;y">x&foo;y</removed><kept>x&foo;y</kept></foo>
XML);

$removed = $dom->documentElement->firstChild;
$removed->remove();
$clone = $dom->documentElement->cloneNode(true);

$dom->removeChild($dom->doctype);

var_dump($removed->textContent);
var_dump($removed->getAttribute('attr'));
var_dump($clone->textContent);

$dom->documentElement->appendChild($removed);
var_dump((new DOMXPath($dom))->evaluate('string(/foo)'));

?>
--EXPECT--
string(5) "xbary"
string(5) "xbary"
string(5) "xbary"
string(4) "xyxy"
