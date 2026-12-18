--TEST--
SPL legacy unserialize() rejects trailing data and preserves live objects on error
--INI--
error_reporting=0
--FILE--
<?php
function attempt(string $label, callable $fn) {
    try {
        $fn();
        echo "$label: accepted\n";
    } catch (Throwable $e) {
        echo "$label: ", $e::class, "\n";
    }
}

$ao = new ArrayObject(['orig' => 1]);
attempt('ao bad members', fn() => $ao->unserialize('x:i:0;a:1:{s:3:"new";i:2;};m:BAD'));
var_dump($ao->getArrayCopy());
attempt('ao trailing', fn() => $ao->unserialize('x:i:0;a:0:{};m:a:0:{}GARBAGE'));
var_dump($ao->getArrayCopy());

$d = new SplDoublyLinkedList;
$d->push('orig');
attempt('dll bad', fn() => $d->unserialize('BAD'));
var_dump(count($d), $d->bottom());
attempt('dll trailing', fn() => $d->unserialize("i:0;\0GARBAGE"));
var_dump(count($d), $d->bottom());

$s = new SplObjectStorage;
$s->attach(new stdClass, 'orig');
$bad = 'x:i:1;O:8:"stdClass":0:{},s:3:"new";;m:BAD';
attempt('sos bad members', fn() => $s->unserialize($bad));
var_dump(count($s));
attempt('sos trailing', fn() => $s->unserialize('x:i:0;m:a:0:{}GARBAGE'));
var_dump(count($s));

$stack = new SplStack;
$stack->unserialize('i:99;:s:1:"x";');
echo 'stack mode=', $stack->getIteratorMode(), "\n";
$queue = new SplQueue;
$queue->unserialize('i:2;:s:1:"x";');
echo 'queue mode=', $queue->getIteratorMode(), "\n";
$modern = new SplStack;
$modern->__unserialize([99, ['x'], []]);
echo 'modern stack mode=', $modern->getIteratorMode(), "\n";

$list = new SplDoublyLinkedList;
$list->setIteratorMode(SplDoublyLinkedList::IT_MODE_LIFO | SplDoublyLinkedList::IT_MODE_DELETE);
$list->push('a');
$copy = new SplDoublyLinkedList;
$copy->unserialize($list->serialize());
echo 'roundtrip mode=', $copy->getIteratorMode(), ' top=', $copy->top(), "\n";
$ref = new ArrayObject;
$ref->unserialize('x:i:0;a:1:{i:0;i:5;};m:a:1:{s:1:"p";R:2;}');
var_dump($ref->getArrayCopy());
$refs = new SplObjectStorage;
$refs->unserialize('x:i:1;O:8:"stdClass":0:{},i:1;;m:a:1:{s:1:"p";R:2;}');
echo 'refs=', count($refs), "
";
class Wrapper implements Serializable {
    public function serialize(): ?string { return ""; }
    public function unserialize(string $data): void {
        $storage = new SplObjectStorage;
        try {
            $storage->unserialize('x:i:1;O:8:"stdClass":0:{},i:7;;m:BAD');
        } catch (Throwable $e) {
            echo "caught\n";
        }
    }
}
var_dump(unserialize('a:2:{i:0;C:7:"Wrapper":0:{}i:1;R:5;}')[1]);
?>
--EXPECT--
ao bad members: UnexpectedValueException
array(1) {
  ["orig"]=>
  int(1)
}
ao trailing: UnexpectedValueException
array(1) {
  ["orig"]=>
  int(1)
}
dll bad: UnexpectedValueException
int(1)
string(4) "orig"
dll trailing: UnexpectedValueException
int(1)
string(4) "orig"
sos bad members: UnexpectedValueException
int(1)
sos trailing: UnexpectedValueException
int(1)
stack mode=7
queue mode=4
modern stack mode=7
roundtrip mode=3 top=a
array(1) {
  [0]=>
  int(5)
}
refs=1
caught
int(7)
