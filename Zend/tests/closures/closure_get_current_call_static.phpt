--TEST--
Closure::getCurrent() inside Closure::call() shares static variables with the original closure
--FILE--
<?php

class Foo {}

$recursive = function () {
    $self = Closure::getCurrent();
    static $n = 0;
    static $start = strlen("a");
    if (++$n < 3) {
        return $self();
    }
    return [$n, $start];
};
echo json_encode($recursive->call(new Foo)), "\n";
echo json_encode($recursive()), "\n";

$counter = function () {
    static $n = 0;
    $n++;
    return [Closure::getCurrent(), $n];
};
[$copy, $n] = $counter->call(new Foo);
var_dump($n, $copy()[1], $counter()[1]);

// The copy keeps the variables alive, also through a nested call().
unset($counter);
[$nested, $n] = $copy->call(new Foo);
unset($copy);
var_dump($n, $nested()[1]);

// A rebound closure has its own variables, as with any other closure.
$bound = $nested->bindTo(new Foo);
var_dump($bound()[1], $bound()[1], $nested()[1]);

// Cycle: the static variable holds the copy, the copy holds the original.
$cycle = function () {
    static $self;
    $self = Closure::getCurrent();
};
$cycle->call(new Foo);
unset($cycle);
var_dump(gc_collect_cycles() > 0);

?>
--EXPECT--
[3,1]
[4,1]
int(1)
int(2)
int(3)
int(4)
int(5)
int(6)
int(7)
int(6)
bool(true)
