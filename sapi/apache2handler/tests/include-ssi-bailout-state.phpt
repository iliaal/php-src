--TEST--
Apache: SSI include keeps the request alive after a compile fatal
--SKIPIF--
<?php
include "skipif.inc";
Apache2Handler\Tester::skipIfModuleNotAvailable('include');
?>
--FILE--
<?php

require_once "tester.inc";

$cfg = <<<EOT
{{LOAD:include}}
<Directory "{{DOCROOT}}">
    Options +Includes
</Directory>
<Files "index.php">
    SetOutputFilter INCLUDES
</Files>
php_admin_flag display_errors Off
EOT;

$code = [
    'index.php' => <<<'PHP'
    <?php
    function declared() {}
    class Box {
        public $self;
        public function __destruct() { echo "destruct box\n"; }
    }
    function gen() {
        try { yield 1; } finally { echo "gen-finally\n"; }
    }
    function render() {
        $box = new Box;
        $generator = gen();
        $generator->current();
        echo "before\n";
        echo str_repeat('A', 9000) . '<!--#include virtual="/redeclare.php" -->' . str_repeat('B', 9000) . "\n";
        echo "protected=", gc_status()['protected'] ? 1 : 0, "\n";
        unset($box, $generator);
        include __DIR__ . '/later.php';
        echo "after\n";
    }
    if (($_GET['case'] ?? '') === 'oom') {
        register_shutdown_function(function () { echo "shutdown\n"; });
        ob_start();
        echo str_repeat('A', 9000) . '<!--#include virtual="/oom.php" -->' . str_repeat('B', 9000) . "\n";
        ob_flush();
        echo "after\n";
    } else {
        render();
    }
    PHP,
    'redeclare.php' => "<?php function declared() {} echo \"redeclare\\n\";",
    'oom.php' => "<?php function oom() { \$s = str_repeat('A', 1024 * 1024 * 64); } ini_set('memory_limit', '16M'); oom();",
    'later.php' => "<?php echo \"later\\n\";",
];

$tester = new Apache2Handler\Tester($cfg, $code);
$tester->start();
$tester->expectLogStartNotices();
$tester->request()->expectBody([
    'before',
    str_repeat('A', 9000) . str_repeat('B', 9000),
    'protected=0',
    'destruct box',
    'gen-finally',
    'later',
    'after',
]);
$tester->request('case=oom')->expectBody([str_repeat('A', 9000) . str_repeat('B', 9000), 'shutdown']);
$tester->request(uri: '/later.php')->expectBody('later');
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
