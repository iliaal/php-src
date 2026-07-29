--TEST--
A save handler cannot regenerate or reset the session recursively, and a fatal does not wedge the guard
--EXTENSIONS--
session
--INI--
session.gc_probability=0
session.use_cookies=0
session.cache_limiter=
--FILE--
<?php
ob_start();
class H implements SessionHandlerInterface {
    public function open(string $p, string $n): bool { echo "open\n"; return true; }
    public function close(): bool { echo "close\n"; return true; }
    public function read(string $i): string { echo "read\n"; var_dump(session_regenerate_id(), session_reset()); return ''; }
    public function write(string $i, string $d): bool { echo "write\n"; return true; }
    public function destroy(string $i): bool { return true; }
    public function gc(int $m): int|false { return 0; }
}
session_set_save_handler(new H);
session_id('known32');
var_dump(session_start());
echo "status=", session_status(), " id=", session_id(), "\n";
var_dump(session_write_close());
?>
--EXPECTF--
open
read

Warning: session_regenerate_id(): Cannot call session save handler in a recursive manner in %s on line %d

Warning: session_reset(): Cannot call session save handler in a recursive manner in %s on line %d
bool(false)
bool(false)
bool(true)
status=2 id=known32
write
close
bool(true)
