--TEST--
A document becomes writable again after a fatal error in a validation error handler
--EXTENSIONS--
dom
zend_test
--SKIPIF--
<?php
if (getenv('SKIP_ASAN')) die('skip LeakSanitizer reports the libxml2 validation state that the bailout abandons');
?>
--FILE--
<?php
$doc = Dom\XMLDocument::createFromString('<!DOCTYPE r [<!ELEMENT r (x,y)>]><r xmlns:x="urn:x"><x1 xmlns:z="urn:z"/><y/></r>');
register_shutdown_function(function() use ($doc) {
    $doc->documentElement->setAttribute('a', 'b');
    echo $doc->saveXml($doc->documentElement), "\n";
});
set_error_handler(function() { zend_trigger_bailout(); });
$doc->validate();
?>
--EXPECTF--
Fatal error: Bailout in %s on line %d
<r xmlns:x="urn:x" a="b"><x1 xmlns:z="urn:z"/><y/></r>
