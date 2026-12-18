--TEST--
Entity reference childNodes does not expose following DTD declarations
--EXTENSIONS--
dom
--FILE--
<?php
$doc = new DOMDocument();
$doc->loadXML('<!DOCTYPE r [<!ENTITY e "abc"><!ENTITY f "def">]><r>&e;</r>');
$ref = $doc->documentElement->firstChild;
$children = $ref->childNodes;
echo "length: ", $children->length, "\n";
echo "item 0: ", $children->item(0)->nodeName, "\n";
echo "item 1: ";
var_dump($children->item(1));
echo "iterated:";
foreach ($children as $child) {
    echo " ", $child->nodeName;
}
echo "\n";
echo "first: ", $ref->firstChild->nodeName, "\n";
echo "last: ", $ref->lastChild->nodeName, "\n";
?>
--EXPECT--
length: 1
item 0: e
item 1: NULL
iterated: e
first: e
last: e
