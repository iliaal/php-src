--TEST--
DOMXPath: __construct() re-initialization with a callback destructor reading the object
--EXTENSIONS--
dom
--FILE--
<?php
class Holder {
    public $xp;
    public function method() { return true; }
    public function __destruct() {
        echo "destructor sees document: ";
        var_dump($this->xp->document->documentElement->nodeName);
        $this->xp->registerPhpFunctions(['g' => fn () => 'from-destructor']);
    }
}

$doc = new DOMDocument();
$doc->loadXML('<r><a/></r>');
$doc2 = new DOMDocument();
$doc2->loadXML('<s><b/></s>');
$xp = new DOMXPath($doc);
$xp->registerNamespace('php', 'http://php.net/xpath');
$d = new Holder;
$d->xp = $xp;
$xp->registerPhpFunctions(['cb' => [$d, 'method']]);
unset($d);

$xp->__construct($doc2);
$xp->registerNamespace('php', 'http://php.net/xpath');
echo "document after reinit: ";
var_dump($xp->document->documentElement->nodeName);
echo "query after reinit: ";
var_dump(count($xp->query('//b')));
echo "function registered by destructor: ";
var_dump($xp->evaluate('php:function("g")'));
class Early extends DOMXPath {
    public function __construct() {}
    public function init($d) { parent::__construct($d); }
}
$early = new Early;
$early->registerPhpFunctions(['g' => fn () => 'early']);
$early->init($doc2);
$early->registerNamespace('php', 'http://php.net/xpath');
echo "registered before first construct: ";
var_dump($early->evaluate('php:function("g")'));
?>
--EXPECT--
destructor sees document: string(1) "s"
document after reinit: string(1) "s"
query after reinit: int(1)
function registered by destructor: string(15) "from-destructor"
registered before first construct: string(5) "early"
