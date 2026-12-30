--TEST--
Apache: an interrupted request must not read the body or look up URIs
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php

require_once "tester.inc";

$cfg = <<<'EOT'
ErrorDocument 500 /error.php
php_admin_flag enable_post_data_reading Off
EOT;

$code = [
    'index.php' => <<<'EOT'
    <?php
    ignore_user_abort(true);
    header('X-Test: ' . chr(1));
    flush();
    $body = file_get_contents('php://input');
    $lookup = @apache_lookup_uri('/error.php');
    file_put_contents(__DIR__ . '/seen', 'body=[' . $body . '] lookup=' . var_export($lookup, true));
    echo "discarded\n";
    EOT,
    'error.php' => <<<'EOT'
    <?php
    echo file_get_contents(__DIR__ . '/seen'), ' input=[', file_get_contents('php://input'), "]\n";
    EOT,
];

$tester = new Apache2Handler\Tester($cfg, $code);
$tester->start();
$tester->expectLogStartNotices();
$tester->request(headers: ['Content-Type' => 'text/plain'], body: 'HELLOBODY')
    ->expectStatus(500)
    ->expectBody('body=[] lookup=false input=[HELLOBODY]');
$tester->terminate();
$tester->expectLogTerminatingNotices();
$tester->close();

?>
Done
--EXPECT--
Done
--CLEAN--
<?php
require_once "tester.inc";
Apache2Handler\Tester::clean();
?>
