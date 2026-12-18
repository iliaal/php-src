--TEST--
ZEND_SEND_ARRAY: error handler releasing the argument array (by-ref warning and array_slice length)
--FILE--
<?php
function target(&$x, $y = null) {
    echo "target: ", get_debug_type($x), " ", var_export($y, true), "\n";
}
$args = [new stdClass, 2];
set_error_handler(function () use (&$args) { $args = []; return true; });
call_user_func_array('target', $args);
var_dump($args);

function target2($x = null, $y = null) {
    echo "target2: ", get_debug_type($x), " ", var_export($y, true), "\n";
}
$args = [new stdClass, 3];
call_user_func_array('target2', array_slice($args, 0, 2.5));
var_dump($args);

// Named arguments after the warning, plus a handler that throws.
$args = ['x' => new stdClass, 'y' => 4];
call_user_func_array('target', $args);
$args = [new stdClass, 5];
set_error_handler(function () use (&$args) { $args = []; throw new Exception("handler"); });
try {
    call_user_func_array('target', $args);
} catch (Exception $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
$args = [new stdClass];
set_error_handler(function () use (&$args) { $args = []; return true; });
try {
    call_user_func_array('target2', array_slice($args, 0, $undef));
} catch (TypeError $e) {
    echo $e::class, "\n";
}
$x = new stdClass;
$r =& $x;
set_error_handler(function () { unset($GLOBALS['x'], $GLOBALS['r']); return true; });
function need_ref(&$v) { echo "need_ref: ", get_debug_type($v), "\n"; }
call_user_func('need_ref', $x);
echo "done\n";
?>
--EXPECT--
target: stdClass 2
array(0) {
}
target2: stdClass 3
array(0) {
}
target: stdClass 4
Exception: handler
target2: stdClass NULL
need_ref: stdClass
done
