--TEST--
XHTML template in an XML document: innerHTML and saveXml agree
--EXTENSIONS--
dom
--FILE--
<?php
$doc = Dom\XMLDocument::createFromString('<root><template xmlns="http://www.w3.org/1999/xhtml"><p>x</p></template></root>');
$template = $doc->getElementsByTagName('template')->item(0);
echo "before innerHTML: ", $template->innerHTML, "\n";
echo $doc->saveXml(), "\n";
$template->innerHTML = '<b>y</b>';
echo "after innerHTML: ", $template->innerHTML, "\n";
echo $doc->saveXml(), "\n";

echo "clone: ", $doc->saveXml($template->cloneNode(true)), "\n";

$html = Dom\HTMLDocument::createEmpty();
$template = $html->appendChild($html->createElement('template'));
$template->append('hello');
echo "HTML saveHtml: ", $html->saveHtml(), "\n";
echo "HTML saveXml: ", $html->saveXml(), "\n";
?>
--EXPECT--
before innerHTML: <p xmlns="http://www.w3.org/1999/xhtml">x</p>
<?xml version="1.0" encoding="UTF-8"?>
<root><template xmlns="http://www.w3.org/1999/xhtml"><p>x</p></template></root>
after innerHTML: <b xmlns="http://www.w3.org/1999/xhtml">y</b>
<?xml version="1.0" encoding="UTF-8"?>
<root><template xmlns="http://www.w3.org/1999/xhtml"><b>y</b></template></root>
clone: <template xmlns="http://www.w3.org/1999/xhtml"><b>y</b></template>
HTML saveHtml: <template></template>
HTML saveXml: <?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<template xmlns="http://www.w3.org/1999/xhtml"></template>
