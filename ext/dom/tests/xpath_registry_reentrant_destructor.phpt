--TEST--
DOMXPath: a destructor re-registering functions must not corrupt the registry
--EXTENSIONS--
dom
--FILE--
<?php
class Registrar {
    public function __destruct() {
        for ($i = 0; $i < 64; $i++) {
            $GLOBALS['xp']->registerPhpFunctions(["g$i" => 'strlen']);
        }
    }
}

$doc = new DOMDocument;
$doc->loadXML('<r>abc</r>');
$xp = new DOMXPath($doc);
$GLOBALS['xp'] = $xp;
$xp->registerNamespace('php', 'http://php.net/xpath');

$d = new Registrar;
$xp->registerPhpFunctions(['f' => function () use ($d) { return 'old'; }]);
unset($d);
$xp->registerPhpFunctions(['f' => fn () => 'new', 'h' => fn () => 'h']);

echo "replaced: ";
var_dump($xp->evaluate('php:function("f")'));
echo "sibling in same call: ";
var_dump($xp->evaluate('php:function("h")'));
echo "registered by destructor: ";
var_dump($xp->evaluate('php:function("g63", "abcd")'));

class RegistrarNS {
    public function __destruct() {
        for ($i = 0; $i < 64; $i++) {
            $GLOBALS['xp']->registerPhpFunctionNS('urn:x', "g$i", 'strlen');
        }
    }
}
$xp->registerNamespace('x', 'urn:x');
$d = new RegistrarNS;
$xp->registerPhpFunctionNS('urn:x', 'f', function () use ($d) { return 'old'; });
unset($d);
$xp->registerPhpFunctionNS('urn:x', 'f', fn () => 'new-ns');
echo "replaced in namespace: ";
var_dump($xp->evaluate('x:f()'));
echo "namespace destructor entry: ";
var_dump($xp->evaluate('x:g63("abcd")'));
class Reinitializer {
    public function __destruct() {
        try {
            $GLOBALS['xp']->__construct(new DOMDocument);
            echo "reinit: no error\n";
        } catch (Error $e) {
            echo $e::class, ': ', $e->getMessage(), PHP_EOL;
        }
    }
}
$d = new Reinitializer;
$xp->registerPhpFunctions(['f' => function () use ($d) { return 'old'; }]);
unset($d);
$xp->registerPhpFunctions(['f' => fn () => 'still-usable']);
echo "after rejected reinit: ";
var_dump($xp->evaluate('php:function("f")'));
class SelfRestoring {
    public function __invoke() { return 'restored'; }
    public function __destruct() {
        if (!empty($GLOBALS['restore'])) {
            $GLOBALS['xp']->registerPhpFunctions(['f' => new SelfRestoring]);
        }
    }
}
$GLOBALS['restore'] = true;
$xp->registerPhpFunctions(['f' => new SelfRestoring]);
$xp->registerPhpFunctions(['f' => fn () => 'replacement']);
$GLOBALS['restore'] = false;
echo "self-restoring destructor terminates: ";
var_dump($xp->evaluate('php:function("f")'));
?>
--EXPECT--
replaced: string(3) "new"
sibling in same call: string(1) "h"
registered by destructor: string(1) "4"
replaced in namespace: string(6) "new-ns"
namespace destructor entry: string(1) "4"
Error: Cannot call DOMXPath::__construct() while XPath functions are being registered
after rejected reinit: string(12) "still-usable"
self-restoring destructor terminates: string(8) "restored"
