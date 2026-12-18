--TEST--
Static property notice handler releasing the object, through each property handler
--FILE--
<?php
class A { public static $p = 42; }

function trial(string $label, callable $fn) {
    $GLOBALS['o'] = new A;
    set_error_handler(function () { $GLOBALS['o'] = null; return true; });
    try {
        $fn();
        echo "$label: no error\n";
    } catch (Error $e) {
        echo "$label: ", $e::class, ": ", $e->getMessage(), "\n";
    }
    restore_error_handler();
}

trial("read", function () { global $o; var_dump($o->p); });
trial("write", function () { global $o; $o->p = 1; });
trial("read-write", function () { global $o; $o->p += 1; });
trial("unset", function () { global $o; unset($o->p); });
var_dump(A::$p);

// Silent checks and accesses that keep the object alive still work.
$o = new A;
var_dump(isset($o->p), property_exists($o, 'p'));
set_error_handler(function () { return true; });
var_dump($o->p);
$o->p = 5;
var_dump($o->p, A::$p);
unset($o->p);
var_dump(get_object_vars($o));
echo "done\n";
?>
--EXPECT--
read: Error: Object was released while accessing property A::$p
write: Error: Object was released while accessing property A::$p
read-write: Error: Object was released while accessing property A::$p
unset: Error: Object was released while accessing property A::$p
int(42)
bool(false)
bool(true)
NULL
int(5)
int(42)
array(0) {
}
done
