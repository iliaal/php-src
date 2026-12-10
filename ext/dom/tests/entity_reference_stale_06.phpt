--TEST--
Entity references with stale entity declaration 06
--EXTENSIONS--
dom
--FILE--
<?php

$dom = new DOMDocument;
$dom->loadXML(<<<XML
<!DOCTYPE foo [
<!ENTITY inner "bar">
<!ENTITY outer "<i>x&inner;y</i>">
]>
<foo>&outer;</foo>
XML);

$outer = $dom->doctype->entities->getNamedItem('outer');
$i = $outer->firstChild;
var_dump($i->textContent);

$dom->removeChild($dom->doctype);

var_dump($i->textContent);

unset($i);
unset($outer);

?>
--EXPECT--
string(5) "xbary"
string(5) "xbary"
