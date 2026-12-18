--TEST--
serialize(): __serialize() changing the number of members
--EXTENSIONS--
spl
--FILE--
<?php
error_reporting(E_ALL & ~E_DEPRECATED);
class Remove {
    public function __serialize(): array { unset($GLOBALS['p']->b); return []; }
    public function __unserialize(array $d): void {}
}
class Add {
    public function __serialize(): array { $GLOBALS['p']->c = 3; return []; }
    public function __unserialize(array $d): void {}
}
#[AllowDynamicProperties]
class P {
    public $a;
    public ?int $b = 2;
    public ?int $c = null;
}
$p = new P; $p->a = new Remove; $GLOBALS['p'] = $p;
$s = serialize($p); echo "remove $s\n"; var_dump(unserialize($s) instanceof P);
$p = new P; $p->a = new Add; unset($p->c); $GLOBALS['p'] = $p;
$s = serialize($p); echo "add $s\n"; var_dump(unserialize($s) instanceof P);
$p = new P; $p->a = new Remove; $p->dyn = 1; $GLOBALS['p'] = $p;
$s = serialize($p); echo "generic $s\n"; var_dump(unserialize($s) instanceof P);
class AddTenth {
    public function __serialize(): array { $GLOBALS['p']->j = 10; return []; }
    public function __unserialize(array $d): void {}
}
class Q {
    public $a;
    public ?int $b = 2; public ?int $c = 3; public ?int $d = 4;
    public ?int $e = 5; public ?int $f = 6; public ?int $g = 7;
    public ?int $h = 8; public ?int $i = 9; public ?int $j = null;
}
$p = new Q; $p->a = new AddTenth; unset($p->j); $GLOBALS['p'] = $p;
$s = serialize($p); echo "boundary $s\n"; var_dump(unserialize($s) instanceof Q);
class SosAdd {
    public function __serialize(): array { $GLOBALS['st'][new stdClass] = null; return []; }
    public function __unserialize(array $d): void {}
}
class SosRemove {
    public function __serialize(): array {
        foreach ($GLOBALS['st'] as $o) {
            if ($o instanceof stdClass) {
                unset($GLOBALS['st'][$o]);
            }
        }
        return [];
    }
    public function __unserialize(array $d): void {}
}
$st = new SplObjectStorage; $st[new SosAdd] = null; $GLOBALS['st'] = $st;
echo "sos-add ", $st->serialize(), "\n";
$st = new SplObjectStorage; $st[new SosRemove] = null; $st[new stdClass] = null; $GLOBALS['st'] = $st;
echo "sos-remove ", $st->serialize(), "\n";
class RemoveTenth {
    public function __serialize(): array { unset($GLOBALS['p']->j); return []; }
    public function __unserialize(array $d): void {}
}
$p = new Q; $p->a = new RemoveTenth; $p->j = 10; $GLOBALS['p'] = $p;
$s = serialize([$p, 'tail']); echo "shrink $s\n"; var_dump(unserialize($s)[1]);
class ClearsAncestor {
    public function __serialize(): array { $GLOBALS['root']->h = null; return []; }
    public function __unserialize(array $d): void {}
}
class Inner { public $a; public $b = 2; }
class Root { public $h; public $z = 9; }
$root = new Root; $root->h = new Inner; $root->h->a = new ClearsAncestor;
$GLOBALS['root'] = $root;
echo "ancestor ", serialize($root), "\n";
?>
--EXPECT--
remove O:1:"P":2:{s:1:"a";O:6:"Remove":0:{}s:1:"c";N;}
bool(true)
add O:1:"P":3:{s:1:"a";O:3:"Add":0:{}s:1:"b";i:2;s:1:"c";i:3;}
bool(true)
generic O:1:"P":3:{s:1:"a";O:6:"Remove":0:{}s:1:"c";N;s:3:"dyn";i:1;}
bool(true)
boundary O:1:"Q":10:{s:1:"a";O:8:"AddTenth":0:{}s:1:"b";i:2;s:1:"c";i:3;s:1:"d";i:4;s:1:"e";i:5;s:1:"f";i:6;s:1:"g";i:7;s:1:"h";i:8;s:1:"i";i:9;s:1:"j";i:10;}
bool(true)
sos-add x:i:1;O:6:"SosAdd":0:{},N;;m:a:0:{}
sos-remove x:i:2;O:9:"SosRemove":0:{},N;;O:8:"stdClass":0:{},N;;m:a:0:{}
shrink a:2:{i:0;O:1:"Q":9:{s:1:"a";O:11:"RemoveTenth":0:{}s:1:"b";i:2;s:1:"c";i:3;s:1:"d";i:4;s:1:"e";i:5;s:1:"f";i:6;s:1:"g";i:7;s:1:"h";i:8;s:1:"i";i:9;}i:1;s:4:"tail";}
string(4) "tail"
ancestor O:4:"Root":2:{s:1:"h";O:5:"Inner":2:{s:1:"a";O:14:"ClearsAncestor":0:{}s:1:"b";i:2;}s:1:"z";i:9;}
