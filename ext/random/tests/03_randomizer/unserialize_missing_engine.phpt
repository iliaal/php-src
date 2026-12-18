--TEST--
Random\Randomizer::__unserialize() without an engine
--FILE--
<?php
foreach ([
    'O:17:"Random\Randomizer":1:{i:0;a:0:{}}',
    'O:17:"Random\Randomizer":1:{i:0;a:1:{s:6:"engine";N;}}',
] as $s) {
    try {
        unserialize($s);
    } catch (Throwable $e) {
        echo $e::class, ': ', $e->getMessage(), "\n";
    }
}
$r = unserialize(serialize(new Random\Randomizer(new Random\Engine\Mt19937(1))));
echo "valid: ", $r->getInt(1, 1000000), "\n";
?>
--EXPECT--
Exception: Invalid serialization data for Random\Randomizer object
Exception: Invalid serialization data for Random\Randomizer object
valid: 95846
