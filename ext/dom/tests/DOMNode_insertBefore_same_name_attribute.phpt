--TEST--
DOMNode::insertBefore() with an attribute replacing the reference attribute
--EXTENSIONS--
dom
--FILE--
<?php
$doc = new DOMDocument;
$doc->loadXML('<r a="1" b="2"/>');
$r = $doc->documentElement;
$ref = $r->getAttributeNode('a');
$new = $doc->createAttribute('a');
$new->value = 'new';
var_dump($r->insertBefore($new, $ref)->value);
echo $doc->saveXML($r), "\n";

$doc = new DOMDocument;
$doc->loadXML('<r a="1" b="2"/>');
$r = $doc->documentElement;
$ref = $r->getAttributeNode('b');
$new = $doc->createAttribute('b');
$new->value = 'newb';
$r->insertBefore($new, $ref);
echo $doc->saveXML($r), "\n";

$doc = new DOMDocument;
$doc->loadXML('<r xmlns:p="urn:p" p:a="1" b="2"/>');
$r = $doc->documentElement;
$ref = $r->getAttributeNodeNS('urn:p', 'a');
$new = $doc->createAttributeNS('urn:p', 'p:a');
$new->value = 'newp';
$r->insertBefore($new, $ref);
echo $doc->saveXML($r), "\n";
?>
--EXPECT--
string(3) "new"
<r a="new" b="2"/>
<r a="1" b="newb"/>
<r xmlns:p="urn:p" p:a="newp" b="2"/>
