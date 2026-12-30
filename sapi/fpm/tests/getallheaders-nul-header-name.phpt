--TEST--
FPM: getallheaders() truncates a header name at an embedded NUL
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php

require_once "tester.inc";

$cfg = <<<EOT
[global]
error_log = {{FILE:LOG}}
[unconfined]
listen = {{ADDR}}
pm = dynamic
pm.max_children = 5
pm.start_servers = 1
pm.min_spare_servers = 1
pm.max_spare_servers = 3
EOT;

$code = <<<EOT
<?php
echo "Test Start\n";
\$headers = getallheaders();
ksort(\$headers);
foreach (\$headers as \$name => \$value) {
    echo bin2hex(\$name), '=', bin2hex(\$value), "\n";
}
echo "Test End\n";
EOT;

$tester = new FPM\Tester($cfg, $code);
$tester->start();
$tester->expectLogStartNotices();
$tester->request(
        '',
        [
            "HTTP_A\0XYZ" => 'v1',
            "HTTP_B\0" => 'v2',
            "HTTP_\0C" => 'v3',
            'HTTP_D' => "a\0b",
            'HTTP_X_LONG_HEADER' => 'v4',
        ]
    )->expectBody(
        [
            'Test Start',
            '41=7631',
            '42=7632',
            '436f6e74656e742d4c656e677468=30',
            '436f6e74656e742d54797065=',
            '44=610062',
            '582d4c6f6e672d486561646572=7634',
            'Test End',
        ]
    );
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
FPM\Tester::clean();
?>
