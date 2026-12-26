--TEST--
By-reference property assignment when coercion releases the owning object
--FILE--
<?php
class C {
    public string $s = '';
    public $u;
    function __toString(): string { return "x"; }
}
function self_assign() {
    $c = new C;
    $c->s =& $c;
    var_dump($c);
}
self_assign();

$o = new C;
$v = new class {
    public function __toString(): string { $GLOBALS['o'] = null; return "y"; }
};
$o->s =& $v;
var_dump($o, $v);

// Normal typed and untyped by-reference assignments still alias.
$o = new C;
$s = "a";
$o->s =& $s;
$s = "b";
var_dump($o->s);
$n = 1;
$o->u =& $n;
$n = 2;
var_dump($o->u);

// A throwing coercion leaves the object usable.
$v = new class {
    public function __toString(): string { throw new Exception("cast"); }
};
try {
    $o->s =& $v;
} catch (Exception $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
var_dump($o->s);
echo "done\n";
?>
--EXPECT--
string(1) "x"
NULL
string(1) "y"
string(1) "b"
int(2)
Exception: cast
string(1) "b"
done
