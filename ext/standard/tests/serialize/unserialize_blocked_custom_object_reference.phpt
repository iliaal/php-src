--TEST--
unserialize() refuses references whose numbering a skipped C: payload may have shifted
--FILE--
<?php

class Blocked implements Serializable {
    public $v;
    public function serialize(): ?string { return serialize($this->v); }
    public function unserialize(string $data): void { $this->v = unserialize($data); }
    public function __serialize(): array { return [$this->v]; }
    public function __unserialize(array $data): void { $this->v = $data[0]; }
}

$inner = 'O:8:"stdClass":0:{}';
$blocked = 'C:7:"Blocked":' . strlen($inner) . ':{' . $inner . '}';

// r:4 named the first stdClass when this was written; skipping the C:
// payload removes its inner entry, so entry 4 is now the second stdClass.
$payload = 'a:4:{i:0;' . $blocked . 'i:1;O:8:"stdClass":0:{}i:2;O:8:"stdClass":0:{}i:3;r:4;}';
echo "shifted r:\n";
var_dump(unserialize($payload, ['allowed_classes' => ['stdClass']]));
echo "allowed: ";
$u = unserialize($payload);
var_dump($u[3] === $u[1], $u[0]->v instanceof stdClass);

echo "shifted R: ";
var_dump(@unserialize('a:4:{i:0;' . $blocked . 'i:1;i:42;i:2;i:7;i:3;R:4;}', ['allowed_classes' => false]));

echo "missing class: ";
var_dump(@unserialize('a:4:{i:0;C:7:"Missing":4:{abcd}i:1;O:8:"stdClass":0:{}i:2;O:8:"stdClass":0:{}i:3;r:4;}'));

echo "earlier and own entry: ";
$u = @unserialize('a:4:{i:0;O:8:"stdClass":0:{}i:1;C:7:"Blocked":4:{abcd}i:2;r:2;i:3;r:3;}', ['allowed_classes' => ['stdClass']]);
var_dump($u[2] === $u[0], $u[3] === $u[1]);

echo "empty payload: ";
var_dump(@unserialize('a:3:{i:0;C:7:"Blocked":0:{}i:1;O:8:"stdClass":0:{}i:2;r:3;}', ['allowed_classes' => ['stdClass']]));

echo "no later reference: ";
$u = @unserialize('a:2:{i:0;' . $blocked . 'i:1;i:42;}', ['allowed_classes' => false]);
var_dump($u[0] instanceof __PHP_Incomplete_Class, $u[1]);
?>
--EXPECTF--
shifted r:

Warning: Class __PHP_Incomplete_Class has no unserializer in %s on line %d

Warning: unserialize(): Cannot resolve a reference after a skipped custom object payload in %s on line %d

Warning: unserialize(): Error at offset %d of %d bytes in %s on line %d
bool(false)
allowed: bool(true)
bool(true)
shifted R: bool(false)
missing class: bool(false)
earlier and own entry: bool(true)
bool(true)
empty payload: bool(false)
no later reference: bool(true)
int(42)
