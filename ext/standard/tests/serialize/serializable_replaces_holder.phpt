--TEST--
serialize(): Serializable::serialize() replacing its holder
--FILE--
<?php
error_reporting(E_ALL & ~E_DEPRECATED);
class S implements Serializable {
    public function serialize(): ?string {
        $GLOBALS['h']->x = 12345;
        return "x";
    }
    public function unserialize(string $data): void {}
}
class F implements Serializable {
    public function serialize(): ?string {
        $GLOBALS['h']->x = 12345;
        return null;
    }
    public function unserialize(string $data): void {}
}
class H {
    public $x;
    public $y;
}
$h = new H;
$h->x = new S;
$h->y = $h->x;
$GLOBALS['h'] = $h;
echo "success: ", serialize($h), "\n";
$h = new H;
$h->x = new F;
$h->y = $h->x;
$GLOBALS['h'] = $h;
echo "failure: ", serialize($h), "\n";
class ClearsAncestor implements Serializable {
    public function serialize(): ?string { $GLOBALS['root']->h = null; return "x"; }
    public function unserialize(string $data): void {}
}
class Inner { public $a; public $b = 2; }
class Root { public $h; public $z = 9; }
$root = new Root; $root->h = new Inner; $root->h->a = new ClearsAncestor;
$GLOBALS['root'] = $root;
echo "ancestor: ", serialize($root), "\n";
class AliasesItself implements Serializable {
    public $n = 0;
    public function serialize(): ?string {
        if (++$this->n === 1) { $GLOBALS['h']->y = $this; return null; }
        return "second";
    }
    public function unserialize(string $data): void {}
}
$h = new H; $h->x = new AliasesItself; $GLOBALS['h'] = $h;
echo "alias: ", serialize($h), "\n";
?>
--EXPECT--
success: O:1:"H":2:{s:1:"x";C:1:"S":1:{x}s:1:"y";r:2;}
failure: O:1:"H":2:{s:1:"x";N;s:1:"y";N;}
ancestor: O:4:"Root":2:{s:1:"h";O:5:"Inner":2:{s:1:"a";C:14:"ClearsAncestor":1:{x}s:1:"b";i:2;}s:1:"z";i:9;}
alias: O:1:"H":2:{s:1:"x";N;s:1:"y";N;}
