--TEST--
Closure::getCurrent() inside Closure::call()
--FILE--
<?php

class C {
    public $v = 42;
    private $p = 7;
}

$c = function () {
    return Closure::getCurrent();
};
$x = $c->call(new C);
echo "is closure: "; var_dump($x instanceof Closure);

// The captured closure keeps the temporary binding and scope.
$d = function () {
    $self = Closure::getCurrent();
    return [$self, $this->v, $this->p];
};
[$self, $v, $p] = $d->call(new C);
var_dump($v, $p);
var_dump($self()[1], $self()[2]);

// Lexical variables are still shared by reference.
$i = 1;
$e = function () use (&$i) {
    $i++;
    return Closure::getCurrent();
};
$captured = $e->call(new C);
$captured();
echo "i: "; var_dump($i);

// Closure::call() itself still shares static variables with the original.
$f = function () { static $n = 0; return ++$n; };
$o = new C;
var_dump($f->call($o), $f->call($o), $f());

// A generator closure already runs as a real closure.
$g = function () {
    yield Closure::getCurrent();
};
foreach ($g->call(new C) as $gen_closure) {
    echo "generator: "; var_dump($gen_closure instanceof Closure);
}

$j = function () {
    return Closure::getCurrent() === Closure::getCurrent();
};
echo "identity: "; var_dump($j->call(new C));

// Recursion through the captured closure uses the temporary $this.
class Counter {
    public $n = 0;
}
$h = function () {
    $this->n++;
    if ($this->n < 3) {
        Closure::getCurrent()();
    }
    return $this->n;
};
echo "recursion: "; var_dump($h->call(new Counter));

$k = function () { static $n = 0; $n++; return [Closure::getCurrent(), $n]; };
[$cap, $n] = $k->call(new C);
echo "captured statics: "; var_dump($n, $cap()[1], $k()[1]);

?>
--EXPECT--
is closure: bool(true)
int(42)
int(7)
int(42)
int(7)
i: int(3)
int(1)
int(2)
int(3)
generator: bool(true)
identity: bool(true)
recursion: int(3)
captured statics: int(1)
int(2)
int(3)
