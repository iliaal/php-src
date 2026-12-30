--TEST--
GH-23043 (broken session id code can cause zend_mm_heap corrupted)
--EXTENSIONS--
session
--CREDITS--
lmaltsis
--FILE--
<?php
ob_start();
class a extends SessionHandler {
    function read($b): string {
        return "";
    }
    function create_sid(): string {
        var_dump(session_id());
        return '';
    }
}
$c = new a;
session_set_save_handler($c);
foreach ([1, 2] as $attempt) {
    try {
        session_start();
    } catch (Error $e) {
        echo $e::class, ': ', $e->getMessage(), PHP_EOL;
    }
    var_dump(session_status() === PHP_SESSION_NONE);
}
?>
--EXPECTF--
string(0) ""

Warning: session_start(): Session save handler returned an empty session ID in %s on line %d
Error: Failed to create session ID: user (path: %S)
bool(true)
string(0) ""

Warning: session_start(): Session save handler returned an empty session ID in %s on line %d
Error: Failed to create session ID: user (path: %S)
bool(true)
