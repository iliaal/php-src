--TEST--
unserialize() max_depth counts custom (C:) object payloads
--EXTENSIONS--
spl
--FILE--
<?php
function nested_array_object(int $depth): string {
    $payload = 'x:i:0;a:1:{i:0;i:1;};m:a:0:{}';
    $result = 'C:11:"ArrayObject":' . strlen($payload) . ':{' . $payload . '}';
    for ($i = 1; $i < $depth; $i++) {
        $payload = 'x:i:0;' . $result . ';m:a:0:{}';
        $result = 'C:11:"ArrayObject":' . strlen($payload) . ':{' . $payload . '}';
    }
    return $result;
}

echo "within limit: ";
var_dump(@unserialize(nested_array_object(9), ['max_depth' => 10]) instanceof ArrayObject);
foreach ([10, 100] as $depth) {
    echo "depth $depth: ";
    try {
        var_dump(@unserialize(nested_array_object($depth), ['max_depth' => 10]));
    } catch (Throwable $e) {
        echo $e::class, "\n";
    }
}
echo "ordinary ArrayObject: ";
var_dump(unserialize(serialize(new ArrayObject(['a' => [1, 2]])), ['max_depth' => 10])->getArrayCopy());
?>
--EXPECT--
within limit: bool(true)
depth 10: UnexpectedValueException
depth 100: UnexpectedValueException
ordinary ArrayObject: array(1) {
  ["a"]=>
  array(2) {
    [0]=>
    int(1)
    [1]=>
    int(2)
  }
}
