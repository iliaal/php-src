--TEST--
Undefined property warning handler releasing the object in read-write access
--FILE--
<?php
class C { public $x; }
#[AllowDynamicProperties]
class D {}

$container = new C;
unset($container->x);
set_error_handler(function () { unset($GLOBALS['container']); return true; });
try {
    $container->x += 1;
} catch (Error $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
var_dump($container ?? null);

$container = new D;
try {
    $container->undef += 1;
} catch (Error $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
var_dump($container ?? null);

// A handler that keeps the object alive may still set the property.
$container = new C;
unset($container->x);
set_error_handler(function () { $GLOBALS['container']->x = 40; return true; });
$container->x += 2;
var_dump($container->x);

$container = new D;
set_error_handler(function () { return true; });
$container->undef += 3;
var_dump($container->undef);

// Plain reads keep warning and returning null.
$container = new C;
unset($container->x);
var_dump($container->x);
$container = new D;
set_error_handler(function () { $GLOBALS['a'] = (array) $GLOBALS['container']; return true; });
$container->undef += 1;
var_dump($a, $container->undef);
$container = new D;
set_error_handler(function () { throw new Exception("handler"); });
try {
    $container->undef += 1;
} catch (Exception $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
var_dump(get_object_vars($container));
echo "done\n";
?>
--EXPECT--
Error: Object was released while accessing property C::$x
NULL
Error: Object was released while accessing property D::$undef
NULL
int(42)
int(3)
NULL
array(0) {
}
int(1)
Exception: handler
array(0) {
}
done
