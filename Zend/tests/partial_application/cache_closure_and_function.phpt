--TEST--
Partial application cache must not share a closure with its function
--FILE--
<?php
function f($a) { return $a * 2; }
$c = f(...);
foreach (['f', $c] as $callee) {
    $p = $callee(?);
    var_dump($p(21));
}
function g($a, $b = 2) { return $a + $b; }
foreach ([g(...), 'g'] as $callee) {
    $p = $callee(?);
    var_dump($p(1));
}
foreach (['g', g(...), 'g', g(...)] as $callee) {
    $p = $callee(?, 3);
    var_dump($p(1));
}
echo "done\n";
?>
--EXPECT--
int(42)
int(42)
int(3)
int(3)
int(4)
int(4)
int(4)
int(4)
done
