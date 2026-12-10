--TEST--
DOM keeps detached entity bindings when replacing all document children
--EXTENSIONS--
dom
--FILE--
<?php
$document = Dom\XMLDocument::createFromString(<<<XML
<!DOCTYPE item [<!ENTITY word "label">]>
<item value="(&word;)">&word;</item>
XML);
$element = $document->documentElement;
$document->replaceChildren();

var_dump(
    $document->doctype,
    $document->documentElement,
    $element->textContent,
    $element->getAttribute('value'),
    $element->firstChild->firstChild?->nodeName,
);
?>
--EXPECT--
NULL
NULL
string(5) "label"
string(7) "(label)"
string(4) "word"
