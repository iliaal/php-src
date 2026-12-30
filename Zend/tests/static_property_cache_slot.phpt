--TEST--
Static property access does not reuse cached typed property info
--FILE--
<?php
declare(strict_types=1);
class T { public int $p = 0; }
#[AllowDynamicProperties]
class A { public static $p; }
function f($o, $v) { $o->p += $v; var_dump($o->p); }
f(new T, 1);
set_error_handler(fn() => true);
f(new A, 1.5);
try {
    f(new T, 1.5);
} catch (TypeError $e) {
    echo $e::class, "\n";
}
$t = new T;
f($t, 2);
?>
--EXPECT--
int(1)
float(1.5)
TypeError
int(2)
