--TEST--
DOMDocument::importNode() with an xml attribute and no root element
--EXTENSIONS--
dom
--FILE--
<?php

$src = new DOMDocument();
$src->loadXML('<r xml:lang="en" xmlns:p="urn:x" p:lang="fr"/>');
$dst = new DOMDocument();
$attr = $dst->importNode($src->documentElement->getAttributeNodeNS('http://www.w3.org/XML/1998/namespace', 'lang'));
var_dump($attr->nodeName, $attr->prefix, $attr->namespaceURI, $attr->value);
$attr = $dst->importNode($src->documentElement->getAttributeNodeNS('urn:x', 'lang'));
var_dump($attr->nodeName, $attr->prefix, $attr->namespaceURI, $attr->value);

?>
--EXPECT--
string(8) "xml:lang"
string(3) "xml"
string(36) "http://www.w3.org/XML/1998/namespace"
string(2) "en"
string(6) "p:lang"
string(1) "p"
string(5) "urn:x"
string(2) "fr"
