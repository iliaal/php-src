--TEST--
DOMEntity::$systemId for a recover-parsed unparsed entity without a system identifier
--EXTENSIONS--
dom
--FILE--
<?php

$doc = new DOMDocument();
$doc->loadXML('<!DOCTYPE r [<!ENTITY e NDATA n>]><r/>', LIBXML_RECOVER | LIBXML_NOERROR | LIBXML_NOWARNING);
$entity = $doc->doctype->entities->item(0);
var_dump($entity->systemId);
var_dump($entity->publicId);
var_dump($entity->notationName);

?>
--EXPECT--
NULL
NULL
string(1) "n"
