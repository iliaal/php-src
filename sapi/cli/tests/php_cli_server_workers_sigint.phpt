--TEST--
SIGINT to the CLI server master terminates its workers
--ENV--
PHP_CLI_SERVER_WORKERS=2
--SKIPIF--
<?php
include "skipif.inc";
if (substr(PHP_OS, 0, 3) == 'WIN') die("skip workers need fork");
if (!shell_exec("which pgrep")) die("skip Missing pgrep command");
?>
--FILE--
<?php

include "php_cli_server.inc";
$cliServerInfo = php_cli_server_start('');

$master = proc_get_status($cliServerInfo->processHandle)['pid'];
$workers = preg_split('(\s)', trim(shell_exec('pgrep -P ' . $master) ?? ''), flags: PREG_SPLIT_NO_EMPTY);
if (count($workers) === 0) {
    throw new \Exception('Could not find worker pids');
}

proc_terminate($cliServerInfo->processHandle, 2); // SIGINT, master only

$running = true;
for ($i = 0; $i < 50; $i++) {
    if (!proc_get_status($cliServerInfo->processHandle)['running']) {
        $running = false;
        break;
    }
    usleep(100_000);
}
echo "master still running: "; var_dump($running);
if ($running) {
    foreach ($workers as $worker) {
        shell_exec('kill -9 ' . (int) $worker . ' 2>/dev/null');
    }
    proc_terminate($cliServerInfo->processHandle, 9);
}
echo 'Done';
?>
--EXPECT--
master still running: bool(false)
Done
