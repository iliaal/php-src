--TEST--
Modifying a document during validation or canonicalization
--EXTENSIONS--
dom
--FILE--
<?php
$doc = Dom\XMLDocument::createFromString('<!DOCTYPE r [<!ELEMENT r (x,y)>]><r xmlns:x="urn:x"><x1 xmlns:z="urn:z"/><y/></r>');
$victim = $doc->documentElement->firstElementChild;
set_error_handler(function() use ($victim) {
    static $once = false;
    if (!$once) { $once = true; try { $victim->remove(); } catch (Throwable $e) { echo $e::class, ': ', $e->getMessage(), "\n"; } }
    return true;
});
var_dump($doc->validate());
restore_error_handler();
echo $doc->saveXml(), "\n";

$doc = Dom\XMLDocument::createFromString('<r><a><b/></a><c xmlns="urn:x"><d/></c></r>');
set_error_handler(function() use ($doc) {
    static $once = false;
    if (!$once) { $once = true; try { $doc->documentElement->removeChild($doc->documentElement->firstChild); } catch (Throwable $e) { echo $e::class, ': ', $e->getMessage(), "\n"; } }
    return true;
});
var_dump($doc->documentElement->C14NFile('/nonexistent-dir/foo.xml'));
restore_error_handler();
echo $doc->saveXml(), "\n";

$GLOBALS['doc'] = new DOMDocument;
$GLOBALS['doc']->loadXML('<!DOCTYPE r [<!ELEMENT r (x,y)>]><r><x1/><y/></r>');
set_error_handler(function() {
    static $once = false;
    if (!$once) { $once = true; try { $GLOBALS['doc']->loadXML('<s/>'); } catch (Throwable $e) { echo $e::class, ': ', $e->getMessage(), "\n"; } }
    return true;
});
var_dump($GLOBALS['doc']->validate());
restore_error_handler();
echo $GLOBALS['doc']->documentElement->nodeName, "\n";
$schema='<xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema"><xs:element name="r"><xs:complexType><xs:attribute name="a" type="xs:string" default="d"/></xs:complexType></xs:element></xs:schema>';
$doc=new DOMDocument; $doc->loadXML('<r/>');
set_error_handler(function() use($doc,$schema){ static $o=false; if(!$o){$o=true; try{var_dump($doc->schemaValidateSource($schema, LIBXML_SCHEMA_CREATE));}catch(Throwable $e){echo $e::class,': ',$e->getMessage(),"\n";}} return true;});
var_dump($doc->documentElement->C14NFile('/nonexistent-dir/foo.xml'));
restore_error_handler(); echo $doc->saveXML();
var_dump($doc->schemaValidateSource($schema, LIBXML_SCHEMA_CREATE)); echo $doc->saveXML();
?>
--EXPECT--
DOMException: Cannot modify a node while an XPath evaluation, XSLT transformation, validation, or canonicalization that uses it is in progress
bool(false)
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE r [
<!ELEMENT r (x , y)>
]>
<r xmlns:x="urn:x"><x1 xmlns:z="urn:z"/><y/></r>
DOMException: Cannot modify a node while an XPath evaluation, XSLT transformation, validation, or canonicalization that uses it is in progress
bool(false)
<?xml version="1.0" encoding="UTF-8"?>
<r><a><b/></a><c xmlns="urn:x"><d/></c></r>
DOMException: Cannot modify a node while an XPath evaluation, XSLT transformation, validation, or canonicalization that uses it is in progress
bool(false)
r
DOMException: Cannot modify a node while an XPath evaluation, XSLT transformation, validation, or canonicalization that uses it is in progress
bool(false)
<?xml version="1.0"?>
<r/>
bool(true)
<?xml version="1.0"?>
<r a="d"/>
