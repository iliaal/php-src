--TEST--
getElementsByClassName() cache must be invalidated by class attribute mutations
--EXTENSIONS--
dom
--FILE--
<?php
function mk($body) {
    return Dom\HTMLDocument::createFromString("<!DOCTYPE html><html><body>$body</body></html>");
}

$checks = [
    'className' => function ($doc, $span) { $span->className = 'zzz'; },
    'classList-remove' => function ($doc, $span) { $span->classList->remove('foo'); },
    'classList-value' => function ($doc, $span) { $span->classList->value = 'zzz'; },
    'setAttribute' => function ($doc, $span) { $span->setAttribute('class', 'zzz'); },
    'removeAttribute' => function ($doc, $span) { $span->removeAttribute('class'); },
    'removeAttributeNode' => function ($doc, $span) { $span->removeAttributeNode($span->attributes['class']); },
];
foreach ($checks as $label => $fn) {
    $doc = mk('<span class="foo"></span>');
    $coll = $doc->getElementsByClassName('foo');
    if ($coll->length !== 1) {
        echo "$label: unexpected initial length\n";
        continue;
    }
    $fn($doc, $doc->querySelector('span'));
    echo "$label: ", $coll->length === 0 ? "OK" : "STALE {$coll->length}", "\n";
}

$doc = mk('<span></span>');
$coll = $doc->getElementsByClassName('foo');
var_dump($coll->length);
$doc->querySelector('span')->className = 'foo';
echo $coll->length === 1 ? "growth OK" : "growth STALE", "\n";

$checks = [
    'second setAttribute' => function ($doc, $span) { $span->setAttribute('class', 'zzz'); },
    'second setAttributeNS' => function ($doc, $span) { $span->setAttributeNS(null, 'class', 'zzz'); },
    'second Attr value' => function ($doc, $span) { $span->getAttributeNode('class')->value = 'zzz'; },
    'second setAttributeNode' => function ($doc, $span) {
        $attr = $doc->createAttribute('class');
        $attr->value = 'zzz';
        $span->setAttributeNode($attr);
    },
    'second attr text data' => function ($doc, $span) { $span->getAttributeNode('class')->firstChild->data = 'zzz'; },
    'second attr text appendData' => function ($doc, $span) { $span->getAttributeNode('class')->firstChild->appendData('x'); },
];
foreach ($checks as $label => $fn) {
    $doc = mk('<span class="foo"></span>');
    $doc->documentElement->setAttribute('data-primed', '1');
    $coll = $doc->getElementsByClassName('foo');
    echo "$label initial: ", $coll->length, "\n";
    $fn($doc, $doc->querySelector('span'));
    echo "$label: ", $coll->length, "\n";
}

$doc = mk('<span></span>');
$doc->documentElement->setAttribute('data-primed', '1');
$coll = $doc->getElementsByClassName('foo');
echo "second new attribute initial: ", $coll->length, "\n";
$doc->querySelector('span')->setAttribute('class', 'foo');
echo "second new attribute: ", $coll->length, "\n";
?>
--EXPECT--
className: OK
classList-remove: OK
classList-value: OK
setAttribute: OK
removeAttribute: OK
removeAttributeNode: OK
int(0)
growth OK
second setAttribute initial: 1
second setAttribute: 0
second setAttributeNS initial: 1
second setAttributeNS: 0
second Attr value initial: 1
second Attr value: 0
second setAttributeNode initial: 1
second setAttributeNode: 0
second attr text data initial: 1
second attr text data: 0
second attr text appendData initial: 1
second attr text appendData: 0
second new attribute initial: 0
second new attribute: 1
