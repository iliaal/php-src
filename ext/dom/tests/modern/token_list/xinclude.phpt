--TEST--
TokenList: xinclude() removing the element
--EXTENSIONS--
dom
--FILE--
<?php
$file = __DIR__ . '/xinclude_inc.xml';
file_put_contents($file, '<i/>');
$doc = Dom\XMLDocument::createFromString('<r xmlns:xi="http://www.w3.org/2001/XInclude"><xi:include href="' . $file . '" class="a b"/></r>');
$xi = $doc->documentElement->firstChild;
$list = $xi->classList;
$iterator = $list->getIterator();
$iterator->next();
$doc->xinclude();
echo "included: ", $doc->documentElement->firstChild->localName, "\n";
var_dump($list->length, $list->value, $list->contains('a'));
$list->add('x');
$list->value = 'y';
var_dump($list->length, $list->value);
foreach ($list as $token) {
    var_dump($token);
}
var_dump($list->toggle('x'), $iterator->valid(), $iterator->key());
echo "done\n";
?>
--CLEAN--
<?php
@unlink(__DIR__ . '/xinclude_inc.xml');
?>
--EXPECT--
included: i
int(0)
string(0) ""
bool(false)
int(0)
string(0) ""
bool(false)
bool(false)
int(0)
done
