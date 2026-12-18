--TEST--
print_r(): __debugInfo() removing the value or recursing
--FILE--
<?php
class ClearsObject {
    public function __debugInfo(): array {
        $GLOBALS['h']->x = null;
        return ['a' => 1];
    }
}
class ClearsArray {
    public function __debugInfo(): array {
        $GLOBALS['h']->x = null;
        return ['a' => 1];
    }
}
class H {
    public $x;
}
$h = new H;
$h->x = new ClearsObject;
$GLOBALS['h'] = $h;
echo print_r($h, true);
$h = new H;
$h->x = [new ClearsArray, 'tail' => 2];
$GLOBALS['h'] = $h;
echo print_r($h, true);
class R {
    public static $n = 0;
    public function __debugInfo(): array {
        self::$n++;
        return ['inner' => trim(print_r($this, true))];
    }
}
echo print_r(new R, true);
echo "calls=", R::$n, "\n";
?>
--EXPECT--
H Object
(
    [x] => ClearsObject Object
        (
            [a] => 1
        )

)
H Object
(
    [x] => Array
        (
            [0] => ClearsArray Object
                (
                    [a] => 1
                )

            [tail] => 2
        )

)
R Object
(
    [inner] => R Object
 *RECURSION*
)
calls=1
