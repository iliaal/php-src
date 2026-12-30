--TEST--
__toString() dropping the last reference to a by-reference argument
--EXTENSIONS--
zend_test
--FILE--
<?php

class D {
    public function __destruct() { echo "D dtor\n"; }
}
class A {
    public static $ref;
    public function __toString(): string {
        self::$ref = "overwritten";
        return "cast";
    }
}
function f(string &$s) { echo "f: "; var_dump($s); }
$x = new A;
A::$ref = &$x;
f($x);
echo "x: "; var_dump($x);

class B {
    public static $ref;
    public function __toString(): string {
        self::$ref = [new D];
        return "cast2";
    }
    public function __destruct() { echo "B dtor\n"; }
}
function g(string|int &$s) { echo "g: "; var_dump($s); }
$y = new B;
B::$ref = &$y;
g($y);
echo "y: "; var_dump($y);

class C {
    public static $ref;
    public function __toString(): string {
        self::$ref = null;
        return "cast3";
    }
}
$z = new C;
C::$ref = &$z;
echo "internal: "; var_dump(zend_number_or_string($z));
echo "z: "; var_dump($z);

class E {
    public function __destruct() { echo "E dtor\n"; }
}
class F {
    public function __destruct() { $GLOBALS['w'] = new E; }
}
class G {
    public function __toString(): string { $GLOBALS['w'] = new F; return "cast4"; }
}
$w = $keep = new G;
f($w);
echo "w: "; var_dump($w);

class H {
    public function __destruct() { throw new Exception("dtor"); }
}
class I {
    public function __toString(): string { $GLOBALS['w'] = new H; return "cast5"; }
}
$w = $keep = new I;
try {
    f($w);
} catch (Throwable $e) {
    echo $e::class, ': ', $e->getMessage(), "\n";
}
echo "w after exception: "; var_dump($w);

$w = $keep = new G;
$r = &$w;
settype($r, 'string');
echo "settype: "; var_dump($w);

$w = "1.5";
$r = &$w;
set_error_handler(function () use (&$w) { $w = new F; return true; });
function fi(int &$i) { echo "fi: "; var_dump($i); }
fi($w);
restore_error_handler();

$w = $keep = new I;
function fb(string|bool &$s) { var_dump($s); }
try {
    fb($w);
} catch (Throwable $e) {
    echo $e::class, ': ', $e->getMessage(), "\n";
}

?>
--EXPECT--
f: string(4) "cast"
x: string(4) "cast"
B dtor
D dtor
g: string(5) "cast2"
y: string(5) "cast2"
internal: string(5) "cast3"
z: NULL
E dtor
f: string(5) "cast4"
w: string(5) "cast4"
Exception: dtor
w after exception: NULL
E dtor
settype: string(5) "cast4"
E dtor
fi: int(1)
Exception: dtor
