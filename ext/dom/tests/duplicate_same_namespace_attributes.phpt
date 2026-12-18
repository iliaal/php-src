--TEST--
Replacing duplicate same-namespace attributes from a recovered parse
--EXTENSIONS--
dom
--FILE--
<?php
function run(string $label, callable $fn): void {
    libxml_use_internal_errors(true);
    $doc = new DOMDocument();
    $doc->loadXML('<r xmlns:p="u1" xmlns:z="u1" xmlns:w="u1" p:x="1" z:x="2" w:x="3"/>');
    $root = $doc->documentElement;
    $held = [];
    foreach ($root->attributes as $attr) {
        $held[] = $attr;
    }
    $new = $doc->createAttributeNS('u1', 'q:x');
    $new->value = '9';
    $fn($root, $new);
    echo "$label: ", $doc->saveXML($root), "\n";
    foreach ($held as $i => $attr) {
        try {
            $value = $attr->nodeName . "=" . $attr->value;
            echo "$label held$i: $value\n";
        } catch (DOMException $e) {
            echo "$label held$i: ", $e::class, ": ", $e->getMessage(), "\n";
        }
    }
}
run('setAttributeNode', fn($root, $new) => $root->setAttributeNode($new));
run('setAttributeNodeNS', fn($root, $new) => $root->setAttributeNodeNS($new));
run('appendChild', fn($root, $new) => $root->appendChild($new));
run('insertBefore', fn($root, $new) => $root->insertBefore($new));
run('insertBefore duplicate ref', function ($root, $new) {
    $root->insertBefore($new, $root->attributes->item(1));
});
?>
--EXPECT--
setAttributeNode: <r xmlns:p="u1" xmlns:z="u1" xmlns:w="u1" p:x="9"/>
setAttributeNode held0: p:x=1
setAttributeNode held1: z:x=2
setAttributeNode held2: w:x=3
setAttributeNodeNS: <r xmlns:p="u1" xmlns:z="u1" xmlns:w="u1" p:x="9"/>
setAttributeNodeNS held0: p:x=1
setAttributeNodeNS held1: z:x=2
setAttributeNodeNS held2: w:x=3
appendChild: <r xmlns:p="u1" xmlns:z="u1" xmlns:w="u1" p:x="9"/>
appendChild held0: DOMException: Invalid State Error
appendChild held1: DOMException: Invalid State Error
appendChild held2: DOMException: Invalid State Error
insertBefore: <r xmlns:p="u1" xmlns:z="u1" xmlns:w="u1" p:x="9"/>
insertBefore held0: DOMException: Invalid State Error
insertBefore held1: DOMException: Invalid State Error
insertBefore held2: DOMException: Invalid State Error
insertBefore duplicate ref: <r xmlns:p="u1" xmlns:z="u1" xmlns:w="u1" p:x="9"/>
insertBefore duplicate ref held0: DOMException: Invalid State Error
insertBefore duplicate ref held1: DOMException: Invalid State Error
insertBefore duplicate ref held2: DOMException: Invalid State Error
