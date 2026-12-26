--TEST--
A throwing output handler does not publish its raw buffer
--FILE--
<?php
ob_start(fn($s) => false);
echo "false passes raw\n";
ob_end_flush();

ob_start(function ($s) { return "outer[" . $s . "]\n"; });
ob_start(function ($s) { throw new Exception("inner"); });
echo "secret\n";
try {
    ob_end_flush();
} catch (Throwable $e) {
    echo "caught: ", $e->getMessage(), "\n";
}
echo "level=", ob_get_level(), "\n";
ob_end_flush();

$calls = 0;
ob_start(function ($s) use (&$calls) {
    $calls++;
    if ($calls === 1) {
        throw new Exception("chunk");
    }
    return "ok[$s]";
}, 4);
$caught = "";
try {
    echo "12345678";
} catch (Throwable $e) {
    $caught = $e->getMessage();
}
echo "abcd";
ob_end_flush();
echo "\ncaught=$caught calls=$calls\n";
set_error_handler(fn() => throw new Exception("deprecated"));
ob_start(function ($s) { return "outer[$s]"; }, 8);
echo "prior";
ob_start(function ($s) { echo "x"; return "RESULT"; });
echo "input";
try {
    ob_end_flush();
} catch (Throwable $e) {
    echo "|caught\n";
}
ob_end_flush();
echo "done\n";
?>
--EXPECT--
false passes raw
outer[caught: inner
level=1
]
abcd
caught=chunk calls=1
priorRESULT|caught
done
