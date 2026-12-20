--TEST--
unserialize() dynamic property created by the deprecation error handler
--FILE--
<?php
class P {
    public $a;
}

class S implements Serializable {
    public function serialize(): ?string { return ''; }
    public function unserialize(string $d): void { $GLOBALS['p'] = unserialize($d); }
    public function __serialize(): array { return []; }
    public function __unserialize(array $d): void {}
}

class D {
    public function __destruct() { echo "destructed\n"; }
}

$insert = null;
set_error_handler(function ($no, $str) use (&$insert) {
    if (!(error_reporting() & $no)) {
        return true;
    }
    echo "handler: $str\n";
    if ($insert !== null) {
        @$GLOBALS['p']->dyn = $insert;
        $insert = null;
    }
    return true;
});

$payload = 'O:1:"P":2:{s:1:"a";C:1:"S":4:{r:1;}s:3:"dyn";i:1;}';
echo "scalar: ";
$insert = 999;
var_dump(unserialize($payload)->dyn);
echo "object: ";
$insert = new D;
var_dump(unserialize($payload)->dyn);
echo "none: ";
var_dump(unserialize($payload)->dyn);
?>
--EXPECT--
scalar: handler: Creation of dynamic property P::$dyn is deprecated
int(1)
object: handler: Creation of dynamic property P::$dyn is deprecated
destructed
int(1)
none: handler: Creation of dynamic property P::$dyn is deprecated
int(1)
