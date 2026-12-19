--TEST--
DOM: __toString() releasing the object during a property write
--EXTENSIONS--
dom
--FILE--
<?php
class Evil {
    public function __toString(): string {
        unset($GLOBALS['el']);
        gc_collect_cycles();
        return "x";
    }
}
$doc = new DOMDocument();
$doc->loadXML('<r/>');
$el = $doc->documentElement;
$el->nodeValue = new Evil;
echo "nodeValue after write: ";
var_dump($doc->documentElement->nodeValue);

class EvilModern {
    public function __toString(): string {
        unset($GLOBALS['modern']);
        gc_collect_cycles();
        return "y";
    }
}
$doc2 = Dom\XMLDocument::createFromString('<r/>');
$modern = $doc2->documentElement;
$modern->textContent = new EvilModern;
echo "textContent after write: ";
var_dump($doc2->documentElement->textContent);
?>
--EXPECT--
nodeValue after write: string(1) "x"
textContent after write: string(1) "y"
