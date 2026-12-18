--TEST--
php-cgi -T with a negative warmup count terminates
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php
include "include.inc";

$php = get_cgi_path();
reset_env_vars();
$script = __DIR__ . "/benchmark_negative.target.php";
file_put_contents($script, "<?php echo 'x';");

foreach (['-1,2', '0,-1', '-1', '2'] as $count) {
    $proc = proc_open([$php, '-n', '-q', '-T', $count, $script], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    for ($i = 0; $i < 50 && proc_get_status($proc)['running']; $i++) {
        usleep(100000);
    }
    if (proc_get_status($proc)['running']) {
        proc_terminate($proc);
        echo "$count: still running\n";
        fclose($pipes[1]);
        fclose($pipes[2]);
    } else {
        echo "$count: ", stream_get_contents($pipes[1]), "\n";
        fclose($pipes[1]);
        fclose($pipes[2]);
    }
    proc_close($proc);
}
?>
--CLEAN--
<?php
@unlink(__DIR__ . "/benchmark_negative.target.php");
?>
--EXPECT--
-1,2: xx
0,-1: x
-1: x
2: xx
