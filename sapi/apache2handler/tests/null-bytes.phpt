--TEST--
Apache: Null bytes in apache_note(), apache_setenv() and apache_getenv()
--SKIPIF--
<?php include "skipif.inc"; ?>
--FILE--
<?php

require_once "tester.inc";

$code = <<<EOT
<?php
function check(string \$label, callable \$fn): void {
    try {
        \$fn();
        echo "\$label: no exception\\n";
    } catch (Throwable \$e) {
        echo "\$label: ", \$e::class, ": ", \$e->getMessage(), "\\n";
    }
}
check('setenv name', fn() => apache_setenv("FOO\\0evil", 'bar'));
check('setenv value', fn() => apache_setenv('FOO', "bar\\0baz"));
check('getenv name', fn() => apache_getenv("FOO\\0evil"));
check('note name', fn() => apache_note("key\\0evil"));
check('note value', fn() => apache_note('key', "value\\0evil"));
apache_setenv('FOO', 'bar');
apache_note('key', 'value');
var_dump(apache_getenv('FOO'), apache_note('key'));
EOT;

$tester = new Apache2Handler\Tester(code: $code);
$tester->start();
$tester->expectLogStartNotices();
$tester->request()->expectBody([
    'setenv name: ValueError: apache_setenv(): Argument #1 ($variable) must not contain any null bytes',
    'setenv value: ValueError: apache_setenv(): Argument #2 ($value) must not contain any null bytes',
    'getenv name: ValueError: apache_getenv(): Argument #1 ($variable) must not contain any null bytes',
    'note name: ValueError: apache_note(): Argument #1 ($note_name) must not contain any null bytes',
    'note value: ValueError: apache_note(): Argument #2 ($note_value) must not contain any null bytes',
    'string(3) "bar"',
    'string(5) "value"',
]);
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
