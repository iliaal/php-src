--TEST--
Dom\Element::$classList on an uninitialized element
--EXTENSIONS--
dom
--FILE--
<?php

$element = (new ReflectionClass(Dom\HTMLElement::class))->newInstanceWithoutConstructor();
try {
    var_dump($element->classList);
} catch (Throwable $e) {
    echo $e::class, ': ', $e->getMessage(), "\n";
}

$doc = Dom\HTMLDocument::createFromString('<!DOCTYPE html><p class="a">x</p>');
var_dump($doc->body->firstElementChild->classList->value);

?>
--EXPECT--
DOMException: Invalid State Error
string(1) "a"
