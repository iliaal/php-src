--TEST--
ArrayIterator over a large uninitialized array keeps its iterator registration on first write
--FILE--
<?php
$it = new ArrayIterator(array_diff(range(1, 20), range(1, 20)));
$it->valid();
$it["x"] = 1;
$it["a"] = 2;
$it["b"] = 3;
$it->seek(2);
unset($it["b"], $it["a"]);
$it["c"] = 4;
echo $it->valid() ? "valid" : "invalid", " ", $it->key(), "=", $it->current(), "\n";
unset($it);
echo "done\n";
?>
--EXPECT--
valid c=4
done
