--TEST--
DOMNode::$nodeName for a DTD element declaration
--EXTENSIONS--
dom
--FILE--
<?php

$doc = new DOMDocument();
$doc->loadXML('<!DOCTYPE r [<!ELEMENT r ANY>]><r/>');
$decl = $doc->doctype->childNodes->item(0);
var_dump($decl->nodeType === XML_ELEMENT_DECL_NODE);
var_dump($decl->nodeName);
var_dump($decl->nodeValue);

?>
--EXPECT--
bool(true)
string(1) "r"
NULL
