--TEST--
CAST to long must not reuse an operand range that can overflow
--EXTENSIONS--
opcache
--INI--
opcache.enable_cli=1
--SKIPIF--
<?php if (PHP_INT_SIZE < 8) die('skip 64-bit only'); ?>
--FILE--
<?php
function f($c) { $a = PHP_INT_MIN; if ($c) { $a = -5; } $b = -100000; if ($c) { $b = 0; } $x = $a + $b; $y = (int)$x; return $y + 200000; }
var_dump(f(false));
var_dump(f(true));
function g($c) { $a = PHP_INT_MAX; if ($c) { $a = 5; } $b = 100000; if ($c) { $b = 0; } $x = $a + $b; $y = (int)$x; return $y - 200000; }
var_dump(g(false));
var_dump(g(true));
function h($c) { $a = 10; if ($c) { $a = 20; } return (int)$a + 1; }
var_dump(h(false), h(true));
?>
--EXPECT--
float(9.223372036854876E+18)
int(199995)
float(-9.223372036854876E+18)
int(-199995)
int(11)
int(21)
