--TEST--
FAST_RET try-catch index after the optimizer removes enclosing tries
--EXTENSIONS--
opcache
--INI--
opcache.enable_cli=1
--FILE--
<?php
function f() {
    goto lab;
    try { echo "dead"; } catch (Exception $e) {
        lab:
        try { throw new Exception("x"); } finally { echo "F1\n"; }
    }
}
try { f(); } catch (Exception $e) { echo "caught ", $e->getMessage(), "\n"; }

function h() {
    if (false) { try { echo "d1"; } catch (Exception $e) {} }
    if (false) { try { echo "d2"; } catch (Exception $e) {} }
    try {
        try { throw new Exception("z"); } finally { echo "F2\n"; }
    } catch (Exception $e) {
        echo "outer catch ", $e->getMessage(), "\n";
    }
}
h();

function k() {
    try {
        goto lab;
        try { echo "dead"; } catch (Exception $e) {
            lab:
            try { throw new Exception("w"); } finally { echo "F3\n"; }
        }
    } catch (Exception $e) {
        echo "kept outer ", $e->getMessage(), "\n";
    }
}
k();
?>
--EXPECT--
F1
caught x
F2
outer catch z
F3
kept outer w
