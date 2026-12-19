--TEST--
DOMXPath: registering namespaces or functions during evaluation throws
--EXTENSIONS--
dom
--FILE--
<?php
$doc = new DOMDocument;
$doc->loadXML('<r><a/><a/><a/><a/></r>');
$xp = new DOMXPath($doc);
$uri = str_repeat('u', 1 << 20);
$xp->registerNamespace('p', $uri);
$attempted = false;
$xp->registerPhpFunctionNS($uri, 'f', function ($n) use ($xp, $uri, &$attempted) {
    if (!$attempted) {
        $attempted = true;
        foreach (['registerNamespace', 'registerPhpFunctions', 'registerPhpFunctionNS'] as $method) {
            try {
                match ($method) {
                    'registerNamespace' => $xp->registerNamespace('p', $uri . ''),
                    'registerPhpFunctions' => $xp->registerPhpFunctions(['strlen']),
                    'registerPhpFunctionNS' => $xp->registerPhpFunctionNS('urn:x', 'g', 'strlen'),
                };
                echo $method, ": no error\n";
            } catch (Error $e) {
                echo $e::class, ': ', $e->getMessage(), PHP_EOL;
            }
        }
    }
    return true;
});
$matched = count($xp->query('//a[p:f(.)]'));
echo "matched: ";
var_dump($matched);

$xp->registerNamespace('q', 'urn:q');
echo "after evaluation: ";
var_dump(count($xp->query('//a')));
?>
--EXPECT--
Error: Cannot call DOMXPath::registerNamespace() while an XPath evaluation is in progress
Error: Cannot call DOMXPath::registerPhpFunctions() while an XPath evaluation is in progress
Error: Cannot call DOMXPath::registerPhpFunctionNS() while an XPath evaluation is in progress
matched: int(4)
after evaluation: int(4)
