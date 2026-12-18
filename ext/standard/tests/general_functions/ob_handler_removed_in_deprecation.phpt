--TEST--
Output handler ended by an error handler during the produced-output deprecation
--FILE--
<?php
set_error_handler(function ($n, $s) {
    if (str_contains($s, 'Producing output')) {
        ob_end_clean();
    }
    return true;
});
foreach (['write', 'flush', 'end'] as $mode) {
    ob_start();
    echo "outer-";
    ob_start(function ($buf, $m) {
        echo "INNER";
        return "RETVAL";
    }, $mode === 'write' ? 1 : 0);
    echo "x";
    if ($mode === 'flush') {
        ob_flush();
    } elseif ($mode === 'end') {
        ob_end_flush();
    }
    $level = ob_get_level();
    $contents = $level ? ob_get_contents() : false;
    while (ob_get_level()) {
        ob_end_clean();
    }
    echo "$mode level=$level contents=";
    var_dump($contents);
}
ob_start(function ($buf, $m) { echo "INNER"; return "SOLE"; }, 1);
echo "x";
echo " level=", ob_get_level(), "\n";
?>
--EXPECT--
write level=1 contents=string(12) "outer-RETVAL"
flush level=1 contents=string(12) "outer-RETVAL"
end level=1 contents=string(12) "outer-RETVAL"
SOLE level=0
