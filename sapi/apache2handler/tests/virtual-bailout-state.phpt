--TEST--
Apache: virtual() keeps the request alive after a bailout in the included script
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php

require_once "tester.inc";

$cfg = <<<EOT
php_admin_flag display_errors Off
EOT;

$code = [
    'index.php' => <<<'PHP'
    <?php
    function existing() {}
    class Box {
        public $name;
        public $self;
        public function __construct($name) { $this->name = $name; }
        public function __destruct() { echo "destruct {$this->name}\n"; }
    }
    class Phoenix {
        public $name;
        public function __construct($name) { $this->name = $name; }
        public function __destruct() {
            echo "destruct {$this->name}\n";
            $GLOBALS['phoenix'] = $this;
        }
    }
    function gen() {
        try { yield 1; } finally { echo "gen-finally\n"; }
    }
    $case = $_GET['case'];
    if ($case === 'shutdown') {
        $GLOBALS['box'] = new Box('pre-fatal');
        register_shutdown_function(function () {
            echo "shutdown\n";
            $fresh = new Box('fresh');
            virtual('/redeclare.php');
            unset($fresh, $GLOBALS['box']);
            echo "shutdown-done\n";
        });
        echo "before\n";
        trigger_error('fatal', E_USER_ERROR);
    } elseif ($case === 'nested') {
        register_shutdown_function(function () { echo "shutdown\n"; });
        set_error_handler(function () {
            static $called = false;
            if (!$called) {
                $called = true;
                echo "handler-virtual\n";
                virtual('/redeclare.php');
                echo "handler-after\n";
            }
            return true;
        }, E_DEPRECATED);
        echo "before\n";
        include __DIR__ . '/outer.php';
        echo "after\n";
    } elseif ($case === 'autoload') {
        register_shutdown_function(function () { echo "shutdown\n"; });
        spl_autoload_register(function ($name) {
            echo "autoload $name\n";
            virtual('/attribute.php');
            echo "autoload-after\n";
            eval("class $name {}");
        });
        echo "before\n";
        include __DIR__ . '/child.php';
        echo "after\n";
    } elseif ($case === 'filter') {
        class Upper extends php_user_filter {
            public function filter($in, $out, &$consumed, $closing) {
                while ($bucket = stream_bucket_make_writeable($in)) {
                    $consumed += $bucket->datalen;
                    $bucket->data = strtoupper($bucket->data);
                    stream_bucket_append($out, $bucket);
                }
                return PSFS_PASS_ON;
            }
        }
        stream_filter_register('upper', 'Upper');
        $box = new Box('box');
        virtual('/redeclare.php');
        $file = fopen('php://temp', 'r+');
        stream_filter_append($file, 'upper');
        fwrite($file, 'abc');
        rewind($file);
        echo "filter=", stream_get_contents($file), "\n";
        fclose($file);
        unset($box);
        echo "done\n";
    } else {
        $box = new Box('box');
        $cycle = new Box('cycle');
        $cycle->self = $cycle;
        unset($cycle);
        $generator = gen();
        $generator->current();
        $phoenix = new Phoenix('phoenix');
        unset($phoenix);
        if ($case === 'handler') {
            set_error_handler(function () {
                echo "handler\n";
                $GLOBALS['made'] = new Box('made-in-handler');
                $phoenix = new Phoenix('handler-phoenix');
                unset($phoenix);
                return true;
            }, E_DEPRECATED);
        }
        echo "before\n";
        virtual('/' . $case . '.php');
        echo "protected=", gc_status()['protected'] ? 1 : 0, "\n";
        gc_collect_cycles();
        unset($box, $generator, $GLOBALS['phoenix']);
        if (isset($GLOBALS['made'])) {
            unset($GLOBALS['made']);
        }
        if (isset($GLOBALS['phoenix'])) {
            unset($GLOBALS['phoenix']);
        }
        echo "incomplete=", function_exists('incomplete') ? 1 : 0, "\n";
        echo "done\n";
        include __DIR__ . '/later.php';
    }
    PHP,
    'redeclare.php' => "<?php function existing() {} echo \"bad\\n\";",
    'attribute.php' => "<?php #[Override] function f() {}",
    'handler.php' => '<?php $x = 1; $s = "${x}"; function existing() {}',
    'oom.php' => "<?php function oom() { \$s = str_repeat('A', 1024 * 1024 * 64); } ini_set('memory_limit', '16M'); oom();",
    'success.php' => "<?php echo \"success\\n\";",
    'later.php' => "<?php echo \"later\\n\";",
    'outer.php' => '<?php $x = 1; $s = "${x}"; function outer_fn() { return 123; } echo "outer-ran\n";',
    'child.php' => "<?php class Child extends Missing { public function m(Missing2 \$x): Missing2 { return \$x; } } echo \"child\\n\";",
    'goto.php' => "<?php function incomplete() { goto missing; }",
    'health.php' => "<?php echo \"ok\\n\";",
];

$tester = new Apache2Handler\Tester($cfg, $code);
$tester->start();
$tester->expectLogStartNotices();
$live = ['destruct phoenix', 'before', 'protected=0', 'destruct cycle',
    'destruct box', 'gen-finally', 'incomplete=0', 'done', 'later'];
$tester->request('case=redeclare')->expectBody($live);
$tester->request('case=attribute')->expectBody($live);
$tester->request('case=oom')->expectBody($live);
$tester->request('case=goto')->expectBody($live);
$tester->request('case=handler')->expectBody(['destruct phoenix', 'before',
    'handler', 'destruct handler-phoenix', 'protected=0', 'destruct cycle',
    'destruct box', 'gen-finally', 'destruct made-in-handler', 'incomplete=0', 'done', 'later']);
$tester->request('case=success')->expectBody(['destruct phoenix', 'before',
    'success', 'protected=0', 'destruct cycle', 'destruct box', 'gen-finally',
    'incomplete=0', 'done', 'later']);
$tester->request('case=filter')->expectBody(['filter=ABC', 'destruct box', 'done']);
$tester->request('case=shutdown')->expectBody(['before', 'shutdown',
    'destruct fresh', 'shutdown-done']);
$tester->request('case=nested')->expectBody(['before', 'handler-virtual', 'shutdown']);
$tester->request('case=autoload')->expectBody(['before', 'autoload Missing', 'shutdown']);
$tester->request(uri: '/health.php')->expectBody('ok');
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
