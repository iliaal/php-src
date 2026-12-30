--TEST--
Dom\Node::lookupNamespaceURI() with an xmlns attribute with no text content
--EXTENSIONS--
dom
--FILE--
<?php

$legacy = new DOMDocument();
$legacy->loadXML('<root xmlns:bar="urn:bar"/>');
$root = $legacy->documentElement;
$attr = $legacy->createAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:foo');
$root->setAttributeNode($attr);
$attr->appendChild(new DOMText());
$doc = Dom\XMLDocument::createFromString('<r/>');
$imported = $doc->importLegacyNode($root);
var_dump($imported->lookupNamespaceURI('foo'));
var_dump($imported->lookupNamespaceURI('bar'));
var_dump($imported->lookupPrefix('urn:bar'));

?>
--EXPECT--
NULL
string(7) "urn:bar"
string(3) "bar"
