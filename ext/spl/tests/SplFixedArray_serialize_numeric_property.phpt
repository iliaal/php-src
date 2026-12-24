--TEST--
SplFixedArray serialization keeps numeric-string properties apart from elements
--FILE--
<?php

#[AllowDynamicProperties]
class Fixed extends SplFixedArray {
    public $keep = "k";
    private $p = 7;
    protected $q = 8;
    public function hidden(): array { return [$this->p, $this->q]; }
}

$a = new Fixed(2);
$a[0] = "elem0";
$a[1] = "elem1";
$a->{"0"} = "prop0";
$a->{"-1"} = "prop-1";
$a->{"5"} = "prop5";
$a->{"01"} = "prop01";
$b = unserialize(serialize($a));
echo "collision: ";
var_dump(count($b), $b[0], $b[1], $b->keep, $b->{"0"}, $b->{"-1"}, $b->{"5"}, $b->{"01"}, $b->hidden());

$o = new stdClass;
$a = new Fixed(1);
$a[0] = $o;
$a->{"0"} = $o;
$a->keep = $o;
$b = unserialize(serialize($a));
echo "identity: ";
var_dump($b[0] === $b->{"0"}, $b[0] === $b->keep);

$a = new Fixed(0);
$a->{"0"} = "only";
$b = unserialize(serialize($a));
echo "empty: ";
var_dump(count($b), $b->{"0"});

$a = new Fixed(1);
$a[0] = 9;
echo "ordinary: ", serialize($a), "\n";

$b = unserialize('O:5:"Fixed":2:{i:0;s:5:"elem0";s:4:"keep";s:1:"k";}');
echo "old payload: ";
var_dump(count($b), $b[0], $b->keep);
#[AllowDynamicProperties]
class Legacy extends SplFixedArray { public $x = 0; }
$b = unserialize('O:6:"Legacy":3:{i:0;i:42;s:1:"x";i:7;s:2:"-1";a:1:{i:0;i:99;}}');
echo "legacy flat: ";
var_dump(count($b), $b[0], $b[1], $b->x);

$a = new Fixed(1);
$a->{"0"} = "foo";
echo "direct: ";
var_dump(array_key_exists("0", $a->__serialize()["\0properties"]), $a->__serialize()["\0properties"][0]);
$a = new Fixed(1);
$a[0] = 9;
$a->{"0"} = "p";
$data = $a->__serialize();
$ref = &$data["\0properties"];
$b = new Fixed(0);
$b->__unserialize($data);
echo "nested reference: ";
var_dump(count($b), $b[0], $b->{"0"});
$b = unserialize('O:6:"Legacy":2:{i:0;i:42;s:2:"-1";a:1:{i:0;i:99;}}');
echo "legacy only numeric: ";
var_dump(count($b), $b[0], $b[1]);
?>
--EXPECTF--
collision: int(2)
string(5) "elem0"
string(5) "elem1"
string(1) "k"
string(5) "prop0"
string(6) "prop-1"
string(5) "prop5"
string(6) "prop01"
array(2) {
  [0]=>
  int(7)
  [1]=>
  int(8)
}
identity: bool(true)
bool(true)
empty: int(0)
string(4) "only"
ordinary: O:5:"Fixed":4:{i:0;i:9;s:4:"keep";s:1:"k";s:8:"%0Fixed%0p";i:7;s:4:"%0*%0q";i:8;}
old payload: int(1)
string(5) "elem0"
string(1) "k"
legacy flat: int(2)
int(42)
array(1) {
  [0]=>
  int(99)
}
int(7)
direct: bool(true)
string(3) "foo"
nested reference: int(1)
int(9)
string(1) "p"
legacy only numeric: int(2)
int(42)
array(1) {
  [0]=>
  int(99)
}
