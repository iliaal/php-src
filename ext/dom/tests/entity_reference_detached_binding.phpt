--TEST--
DOM entity references retain their declaration while detached and rebind on insertion
--EXTENSIONS--
dom
--FILE--
<?php
function show(DOMElement $element, DOMEntityReference $reference): void {
    var_dump(
        $element->textContent,
        $element->getAttribute('plain'),
        $element->getAttributeNS('urn:label', 'attr'),
        $element->getAttributeNode('plain')->value,
        $reference->firstChild?->nodeName,
        $reference->lastChild?->nodeName,
        $reference->childNodes->length,
    );
}

$document = new DOMDocument;
$document->loadXML(<<<XML
<!DOCTYPE item [
<!ENTITY word "label">
<!ENTITY phrase "&word;!">
]>
<item xmlns:p="urn:label" plain="(&phrase;)" p:attr="(&phrase;)">&phrase;</item>
XML);
$element = $document->removeChild($document->documentElement);
$reference = $element->firstChild;
$doctype = $document->removeChild($document->doctype);

echo "Detached\n";
show($element, $reference);

echo "Reattached\n";
$document->appendChild($element);
show($element, $reference);

echo "Doctype restored\n";
$document->insertBefore($doctype, $element);
show($element, $reference);
?>
--EXPECT--
Detached
string(6) "label!"
string(8) "(label!)"
string(8) "(label!)"
string(8) "(label!)"
string(6) "phrase"
string(6) "phrase"
int(1)
Reattached
string(0) ""
string(2) "()"
string(2) "()"
string(2) "()"
NULL
NULL
int(0)
Doctype restored
string(6) "label!"
string(8) "(label!)"
string(8) "(label!)"
string(8) "(label!)"
string(6) "phrase"
string(6) "phrase"
int(1)
