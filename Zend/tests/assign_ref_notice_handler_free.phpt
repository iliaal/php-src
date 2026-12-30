--TEST--
"Only variables should be assigned by reference" handler releasing the container
--FILE--
<?php
function f($v = 1) { return $v; }
class C { public $p; public static $s; }

$o = new C;
set_error_handler(function () use (&$o) { $o = null; return true; });
var_dump($o->p = &f(10));
var_dump($o);

$a = [1, 2];
set_error_handler(function () use (&$a) { $a = null; return true; });
var_dump($a[0] = &f(20));
var_dump($a);

$o = new C;
$o->p = [1];
set_error_handler(function () use (&$o) { $o = null; return true; });
var_dump($o->p[0] = &f(30));
var_dump($o);

// Plain, static and object-valued assignments keep the assigned value.
set_error_handler(function () { echo "notice\n"; return true; });
$x = null;
var_dump($x = &f(40));
var_dump(C::$s = &f(50));
$a = [0];
$obj = new stdClass;
$obj->v = 60;
echo get_debug_type($a[0] = &f($obj)), "\n";
var_dump($a[0]->v);

// A throwing handler sees the assignment already made.
$a = [0];
set_error_handler(function () { throw new Exception("handler"); });
try {
    $a[0] = &f(70);
} catch (Exception $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
var_dump($a);
class T { public string $s = ''; }
$o = new T;
$a = [0];
$a[0] =& $o->s;
function g() { return new class { function __toString(): string { $GLOBALS['a'] = null; return 'x'; } }; }
set_error_handler(fn() => true);
$a[0] =& g();
var_dump($o->s, $a);
echo "done\n";
?>
--EXPECT--
int(10)
NULL
int(20)
NULL
int(30)
NULL
notice
int(40)
notice
int(50)
notice
stdClass
int(60)
Exception: handler
array(1) {
  [0]=>
  int(70)
}
string(1) "x"
NULL
done
