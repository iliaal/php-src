--TEST--
__unserialize() on a live object when a destructor reassigns or throws
--FILE--
<?php
#[AllowDynamicProperties]
class FA extends SplFixedArray {
    public $x;
    public $y = 'orig';
}
class Reassign {
    public function __destruct() {
        echo "dtor x=", $GLOBALS['fa']->x, "\n";
        $GLOBALS['fa']->x = 'from-dtor';
    }
}
class ReassignDynamic {
    public function __destruct() {
        echo "dtor dyn=", $GLOBALS['fa']->dyn, "\n";
        $GLOBALS['fa']->dyn = 'from-dtor';
    }
}
class Throws {
    public function __destruct() {
        throw new Exception("dtor boom");
    }
}
$fa = new FA(0);
$GLOBALS['fa'] = $fa;
$fa->x = new Reassign;
$fa->__unserialize(['x' => 111, 'y' => 222]);
echo "declared x=$fa->x y=$fa->y\n";
$fa = new FA(0);
$GLOBALS['fa'] = $fa;
$fa->dyn = new ReassignDynamic;
$fa->__unserialize(['dyn' => 111, 'y' => 222]);
echo "dynamic dyn=$fa->dyn y=$fa->y\n";
$fa = new FA(0);
$fa->x = new Throws;
try {
    $fa->__unserialize(['x' => 111, 'y' => 222]);
} catch (Throwable $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
echo "throwing x=$fa->x y=$fa->y\n";
$fa = new class(0) extends SplFixedArray { public $y = 'orig'; };
set_error_handler(function () { throw new Exception("handler boom"); });
try {
    $fa->__unserialize(['dyn' => 111, 'y' => 222]);
} catch (Throwable $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
restore_error_handler();
echo "deprecation y=$fa->y dyn=";
var_dump($fa->dyn ?? null);
class Sorted extends ArrayObject { public $x; public $y = 'orig'; }
class BucketDtor {
    public function __destruct() { echo "bucket x=", get_mangled_object_vars($GLOBALS['c'])['x'], "\n"; }
}
$c = new Sorted; $GLOBALS['c'] = $c;
$c->__unserialize([16777216, null, [], null]);
$c->x = new BucketDtor; $c['dyn'] = 'd'; $c->asort(); $c->x = 'slot-only';
$c->__unserialize([0, [], ['x' => 111, 'y' => 222], null]);
echo "sorted x=$c->x y=$c->y\n";
class J implements JsonSerializable {
    public function jsonSerialize(): mixed {
        $GLOBALS['c']->__unserialize([0, [], ['y' => 222], null]);
        return 1;
    }
}
$c = new Sorted; $GLOBALS['c'] = $c;
$c->__unserialize([16777216, null, [], null]); $c->x = new J;
echo "json ", json_encode($c), " y=$c->y\n";
$c->x = 'new';
echo "untouched x=", get_mangled_object_vars($c)['x'], "\n";
spl_autoload_register(function ($n) { throw new Exception("autoload"); });
$fa = new FA(0);
try {
    $fa->__unserialize(["\0Missing\0q" => 111, 'y' => 222]);
} catch (Throwable $e) {
    echo $e::class, ": ", $e->getMessage(), " y=$fa->y\n";
}
?>
--EXPECT--
dtor x=111
declared x=from-dtor y=222
dtor dyn=111
dynamic dyn=from-dtor y=222
Exception: dtor boom
throwing x=111 y=orig
Exception: handler boom
deprecation y=orig dyn=NULL
bucket x=111
sorted x=111 y=222
json {"x":1,"y":222} y=222
untouched x=new
Exception: autoload y=orig
