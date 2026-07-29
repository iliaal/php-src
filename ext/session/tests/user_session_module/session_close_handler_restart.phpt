--TEST--
A close() handler cannot start a new session during session_write_close()
--EXTENSIONS--
session
--INI--
session.gc_probability=0
session.use_cookies=0
session.cache_limiter=
--FILE--
<?php
class H implements SessionHandlerInterface {
    private int $closes = 0;
    public function open(string $path, string $name): bool { echo "open\n"; return true; }
    public function close(): bool {
        if (++$this->closes === 1) {
            session_destroy();
            session_id('second32');
            echo "inner start: ";
            var_dump(session_start());
        }
        return true;
    }
    public function read(string $id): string { echo "read $id\n"; return ''; }
    public function write(string $id, string $data): bool { echo "write $id=$data\n"; return true; }
    public function destroy(string $id): bool { return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
}
session_set_save_handler(new H);
session_id('first32');
session_start();
$_SESSION['x'] = 1;
var_dump(session_write_close());
echo "status: ", session_status() === PHP_SESSION_NONE ? "none" : session_status(), "\n";
echo "id: '", session_id(), "'\n";
?>
--EXPECTF--
open
read first32
write first32=x|i:1;

Warning: session_destroy(): Cannot call session save handler in a recursive manner in %s on line %d

Warning: session_destroy(): Session object destruction failed in %s on line %d

Warning: session_destroy(): Cannot call session save handler in a recursive manner in %s on line %d
inner start: 
Warning: session_start(): Cannot call session save handler in a recursive manner in %s on line %d

Warning: session_start(): Failed to initialize storage module: user (path: %S) in %s on line %d
bool(false)
bool(true)
status: none
id: ''
