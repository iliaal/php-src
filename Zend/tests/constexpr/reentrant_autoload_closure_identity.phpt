--TEST--
Reentrant initialization from an autoloader keeps a single closure in typed slots
--FILE--
<?php
$nested = [];
spl_autoload_register(function ($class) use (&$nested) {
    if ($class === "C") {
        eval("class C { public static function m() {} }");
        $nested["const"] = K::X;
    }
    if ($class === "D") {
        eval("class D { public static function m() {} }");
        $nested["prop"] = (new P)->x;
    }
    if ($class === "G") {
        eval("class G { public static function m() {} }");
        $nested["static"] = S::$x;
    }
});
class K {
    public const Closure X = C::m(...);
}
class P {
    public Closure $x = D::m(...);
}
class S {
    public static Closure $x = G::m(...);
}
echo "const: ", K::X === $nested["const"] ? "same" : "different", "\n";
echo "property: ", (new P)->x === $nested["prop"] ? "same" : "different", "\n";
echo "static: ", S::$x === $nested["static"] ? "same" : "different", "\n";
?>
--EXPECT--
const: same
property: same
static: same
