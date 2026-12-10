--TEST--
Detached DOM entity references retain their declaration across doctype transfers
--EXTENSIONS--
dom
--FILE--
<?php
function inspect(Dom\Element $element, Dom\EntityReference $reference): void {
    var_dump(
        $element->textContent,
        $element->getAttribute('value'),
        $reference->firstChild?->nodeName,
    );
}

$source = Dom\XMLDocument::createFromString(<<<XML
<!DOCTYPE item [
<!ENTITY word "label">
<!ENTITY phrase "&word;!">
]>
<item value="(&phrase;)">&phrase;</item>
XML);
$element = $source->removeChild($source->documentElement);
$reference = $element->firstChild;
$doctype = $source->removeChild($source->doctype);

$intermediate = $source->implementation->createDocument(null, 'root', $doctype);
var_dump($intermediate->doctype === $doctype);
$intermediate->removeChild($doctype);
$destination = $intermediate->implementation->createDocument(null, 'root', $doctype);
var_dump($destination->doctype === $doctype);
unset($intermediate);

echo "Source reference\n";
inspect($element, $reference);
var_dump($reference->firstChild->ownerDocument === $destination);

echo "Reattached to destination\n";
$destination->documentElement->appendChild($destination->adoptNode($element));
inspect($element, $reference);

echo "Destination wrappers released\n";
$source = Dom\XMLDocument::createFromString('<!DOCTYPE item [<!ENTITY word "label">]><item value="(&word;)">&word;</item>');
$element = $source->removeChild($source->documentElement);
$reference = $element->firstChild;
$doctype = $source->removeChild($source->doctype);
$destination = $source->implementation->createDocument(null, 'root', $doctype);
unset($doctype, $destination);
$owner = $reference->firstChild->ownerDocument;
$owner->removeChild($owner->doctype);
inspect($element, $reference);

echo "Transferred namespace\n";
$source = Dom\XMLDocument::createFromString(<<<XML
<!DOCTYPE item [<!ENTITY markup '<mark xml:lang="en">label</mark>'>]>
<item>&markup;</item>
XML);
$destination = $source->implementation->createDocument(null, 'root', $source->doctype);
unset($source);
$markup = $destination->doctype->entities->getNamedItem('markup')->firstChild;
var_dump($markup->getAttributeNS('http://www.w3.org/XML/1998/namespace', 'lang'), $markup->textContent);

echo "Transferred namespace twice\n";
$source = Dom\XMLDocument::createFromString(<<<XML
<!DOCTYPE item [<!ENTITY markup '<mark xml:lang="fr">texte</mark>'>]>
<item>&markup;</item>
XML);
$intermediate = $source->implementation->createDocument(null, 'root', $source->doctype);
$destination = $intermediate->implementation->createDocument(null, 'root', $intermediate->doctype);
unset($source, $intermediate);
$markup = $destination->doctype->entities->getNamedItem('markup')->firstChild;
var_dump($markup->getAttributeNS('http://www.w3.org/XML/1998/namespace', 'lang'), $markup->textContent);
?>
--EXPECT--
bool(true)
bool(true)
Source reference
string(6) "label!"
string(8) "(label!)"
string(6) "phrase"
bool(true)
Reattached to destination
string(6) "label!"
string(8) "(label!)"
string(6) "phrase"
Destination wrappers released
string(5) "label"
string(7) "(label)"
string(4) "word"
Transferred namespace
string(2) "en"
string(5) "label"
Transferred namespace twice
string(2) "fr"
string(5) "texte"
