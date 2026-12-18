--TEST--
ArrayObject self-referencing unserialize with a destructor replacing storage
--FILE--
<?php
error_reporting(E_ALL & ~E_DEPRECATED);
class D {
    public function __destruct() {
        echo "dtor ";
        var_dump($GLOBALS['ao']->exchangeArray(['hacked' => 123]));
    }
}
class Throws {
    public function __destruct() {
        throw new Exception("boom");
    }
}
class C extends ArrayObject {
    public $p = 'prop';
}
foreach (['legacy', 'new'] as $mode) {
    $ao = new C(['pad' => 1, 'd' => new D]);
    $GLOBALS['ao'] = $ao;
    if ($mode === 'legacy') {
        $ao->unserialize('x:i:16777216;m:a:1:{s:1:"p";s:3:"new";}');
    } else {
        $ao->__unserialize([16777216, null, ['p' => 'new'], null]);
    }
    echo "$mode p=$ao->p ";
    var_dump($ao->getArrayCopy());
    $ao = new C([new Throws]);
    try {
        if ($mode === 'legacy') {
            $ao->unserialize('x:i:16777216;m:a:1:{s:1:"p";s:3:"new";}');
        } else {
            $ao->__unserialize([16777216, null, ['p' => 'new'], null]);
        }
    } catch (Throwable $e) {
        echo "$mode ", $e::class, ": ", $e->getMessage(), " p=$ao->p\n";
    }
}
$ao = new C(['a' => 1]);
$it = $ao->getIterator();
$it->unserialize('x:i:16777216;m:a:0:{}');
echo "use-other count=", count($it), "\n";
$ao = new C(['a' => 1]);
$it = $ao->getIterator();
$it->unserialize('x:i:0;a:1:{s:1:"b";i:2;};m:a:0:{}');
echo "use-other array "; var_dump($it->getArrayCopy());
$ao = new C([new Throws]);
try { $ao->__unserialize([0, ['b' => 2], ['p' => 'new'], null]); }
catch (Throwable $e) { echo "array throw p=$ao->p\n"; }
$ao = new C;
$ao->__unserialize([16777216, null, [], null]);
try { $ao->__unserialize([0, null, [], null]); }
catch (Throwable $e) { echo "invalid ", $e::class, " "; var_dump($ao->getArrayCopy()); }
$ao = new ArrayObject([3, 1, 2]);
try {
    $ao->uasort(function ($a, $b) use ($ao) { $ao->__unserialize([0, [9], [], null]); return $a <=> $b; });
} catch (Throwable $e) { echo "sort ", $e->getMessage(), "\n"; }
class I extends ArrayIterator { public $p = 'p'; public $q = 'q'; }
$it = new I(['a' => 1, 'b' => 2]);
$it->rewind(); $it->next();
$it->__unserialize([16777216, null, [], null]);
echo "iterator ", $it->key(), "=", $it->current(), "\n";
?>
--EXPECT--
dtor array(1) {
  ["p"]=>
  string(4) "prop"
}
legacy p=new array(1) {
  ["hacked"]=>
  int(123)
}
legacy Exception: boom p=prop
dtor array(1) {
  ["p"]=>
  string(4) "prop"
}
new p=new array(1) {
  ["hacked"]=>
  int(123)
}
new Exception: boom p=prop
use-other count=0
use-other array array(1) {
  ["b"]=>
  int(2)
}
array throw p=prop
invalid InvalidArgumentException array(1) {
  ["p"]=>
  string(4) "prop"
}
sort Modification of ArrayObject during sorting is prohibited
iterator p=p
