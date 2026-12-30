--TEST--
session_start() does not activate the session when the GC handler throws
--EXTENSIONS--
session
--INI--
session.gc_probability=1
session.gc_divisor=1
session.use_cookies=0
session.cache_limiter=
session.serialize_handler=php
--FILE--
<?php
class H implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { echo "open\n"; return true; }
    public function close(): bool { echo "close\n"; return true; }
    public function read(string $id): string { echo "read\n"; return 'a|i:42;'; }
    public function write(string $id, string $data): bool { echo "write\n"; return true; }
    public function destroy(string $id): bool { return true; }
    public function gc(int $max_lifetime): int|false { throw new RuntimeException('gc backend down'); }
}
session_set_save_handler(new H);
session_id('aaaa26');
try {
    var_dump(session_start());
} catch (Throwable $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
echo "status: ", session_status() === PHP_SESSION_NONE ? "none" : session_status(), "\n";
echo "id: '", session_id(), "'\n";
var_dump($_SESSION);
?>
--EXPECT--
open
read
close
RuntimeException: gc backend down
status: none
id: ''
array(0) {
}
