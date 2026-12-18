--TEST--
Error handlers that free the container or the offset during a dimension warning
--EXTENSIONS--
spl
--FILE--
<?php

class D {
    public function __destruct() { echo "D dtor\n"; }
}

$a = ['' => new D];
$r = &$a;
set_error_handler(function () use (&$r) { $r = null; return true; });
echo "key exists null: "; var_dump(array_key_exists(null, $a));

$a = ['' => new D];
$r = &$a;
set_error_handler(function () use (&$r) { $r = null; return true; });
echo "key exists undef: "; var_dump(array_key_exists($undef, $a));

$res = fopen('php://memory', 'r');
$a = [get_resource_id($res) => new D];
$r = &$a;
set_error_handler(function () use (&$r) { $r = null; return true; });
echo "key exists resource: "; var_dump(array_key_exists($res, $a));

$arr = ['' => new D];
set_error_handler(function () use (&$arr) { $arr = null; return true; });
echo "isset undef: "; var_dump(isset($arr[$x]));

$a = [get_resource_id($res) => new D];
set_error_handler(function () use (&$a) { $a = null; return true; });
echo "isset resource: "; var_dump(isset($a[$res]));

$a = [get_resource_id($res) => new D];
set_error_handler(function () use (&$a) { $a = null; return true; });
unset($a[$res]);
echo "unset resource: "; var_dump($a);

$a = ['' => new D];
set_error_handler(function () use (&$a) { $a = null; return true; });
unset($a[$undef2]);
echo "unset undef: "; var_dump($a);

$s = implode('', ['hel', 'lo']);
set_error_handler(function () use (&$s) { $s = null; return true; });
echo "isset string: "; var_dump(isset($s[1.5]));

$s = implode('', ['hel', 'lo']);
set_error_handler(function () use (&$s) { $s = null; return true; });
echo "empty string: "; var_dump(empty($s[1.5]));

// The handler drops the resource itself rather than the container.
restore_error_handler();
$id = get_resource_id($res);
$a = [$id => 42];
set_error_handler(function () use (&$res) { $res = null; return true; });
echo "isset freed resource: "; var_dump(isset($a[$res]));

$res = fopen('php://memory', 'r');
$id = get_resource_id($res);
$a = [$id => 42];
set_error_handler(function () use (&$res) { $res = null; return true; });
echo "read freed resource: "; var_dump($a[$res]);

$res = fopen('php://memory', 'r');
$id = get_resource_id($res);
$a = [];
set_error_handler(function () use (&$res) { $res = null; return true; });
$a[$res] = 99;
echo "write freed resource: "; var_dump($a[$id]);

$res = fopen('php://memory', 'r');
$id = get_resource_id($res);
set_error_handler(function () use (&$res) { $res = null; return true; });
echo "literal freed resource: "; var_dump([$res => 1][$id]);

// A handler that throws must not fall through to the lookup.
$a = ['' => 1];
set_error_handler(function () { throw new Exception("handler"); });
try {
    var_dump(isset($a[$undef3]));
} catch (Throwable $e) {
    echo $e::class, ': ', $e->getMessage(), "\n";
}
try {
    var_dump(array_key_exists(null, $a));
} catch (Throwable $e) {
    echo $e::class, ': ', $e->getMessage(), "\n";
}

$res = fopen('php://memory', 'r');
$id = get_resource_id($res);
$v = 1;
set_error_handler(function () use (&$v) { $v = new D; return true; });
$a = [$res => $v];
$v = null;
echo "literal mutated value: "; var_dump($a[$id]);

$a = [$id => 42];
set_error_handler(function () use (&$a) { $GLOBALS['keep'] = $a; return true; });
unset($a[$res]);
echo "unset shared: "; var_dump($a[$id], $GLOBALS['keep'][$id]);
unset($GLOBALS['keep']);

$a = new ArrayObject(['' => 1]);
set_error_handler(function () use (&$a) { $a = null; return true; });
echo "isset object: "; var_dump(isset($a[null]));

$a = new ArrayObject([$id => 1]);
set_error_handler(function () use (&$res) { $res = null; return true; });
echo "object freed resource: "; var_dump(isset($a[$res]));

?>
--EXPECT--
key exists null: D dtor
bool(false)
key exists undef: D dtor
bool(false)
key exists resource: D dtor
bool(false)
isset undef: D dtor
bool(false)
isset resource: D dtor
bool(false)
D dtor
unset resource: NULL
D dtor
unset undef: NULL
isset string: bool(false)
empty string: bool(true)
isset freed resource: bool(true)
read freed resource: int(42)
write freed resource: int(99)
literal freed resource: int(1)
Exception: handler
Exception: handler
D dtor
literal mutated value: int(1)
unset shared: int(42)
int(42)
isset object: bool(true)
object freed resource: bool(true)
