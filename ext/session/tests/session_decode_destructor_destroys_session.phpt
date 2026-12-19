--TEST--
session_decode() survives a session destructor destroying the session
--EXTENSIONS--
session
--INI--
session.use_cookies=0
session.cache_limiter=
--FILE--
<?php
class Store implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false { return ''; }
    public function write(string $id, string $data): bool { return true; }
    public function destroy(string $id): bool { echo "handler destroy\n"; return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
    public function create_sid(): string { return 'created1'; }
    public function validateId(string $id): bool { return true; }
}
class Evil {
    public function __destruct() {
        echo "destructor\n";
        var_dump(session_destroy());
    }
}
session_set_save_handler(new Store);
session_id('aaaa1111');
session_start();
$_SESSION = ['e' => new Evil];
var_dump(session_decode('x|i:2;'));
echo "status: ";
var_dump(session_status() === PHP_SESSION_NONE);
var_dump($_SESSION);
?>
--EXPECT--
destructor
handler destroy
bool(true)
bool(false)
status: bool(true)
array(0) {
}
