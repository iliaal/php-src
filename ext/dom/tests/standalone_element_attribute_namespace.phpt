--TEST--
Attribute of a freed standalone element keeps its namespace
--EXTENSIONS--
dom
--FILE--
<?php
$el = new DOMElement('e');
$el->setAttributeNS('urn:x', 'p:a', 'v');
$a = $el->getAttributeNodeNS('urn:x', 'a');
unset($el);
gc_collect_cycles();
var_dump($a->prefix, $a->namespaceURI, $a->nodeName, $a->value);

$el = new DOMElement('e');
$el->setAttributeNS('urn:y', 'q:b', 'w');
$b = $el->getAttributeNodeNS('urn:y', 'b');
$el->removeAttributeNS('urn:y', 'b');
unset($el);
gc_collect_cycles();
var_dump($b->prefix, $b->namespaceURI, $b->nodeName, $b->value);
?>
--EXPECT--
string(1) "p"
string(5) "urn:x"
string(3) "p:a"
string(1) "v"
string(1) "q"
string(5) "urn:y"
string(3) "q:b"
string(1) "w"
