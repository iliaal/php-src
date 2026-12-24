--TEST--
session_decode() does not overwrite a session restarted by a destructor
--EXTENSIONS--
session
--INI--
session.use_cookies=0
session.cache_limiter=
--FILE--
<?php
ob_start();
class Store implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false { return $id === 'bbbb2222' ? 'fresh|i:1;' : ''; }
    public function write(string $id, string $data): bool { return true; }
    public function destroy(string $id): bool { return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
    public function create_sid(): string { return 'created1'; }
    public function validateId(string $id): bool { return true; }
}
class Restarter {
    public function __destruct() {
        session_destroy();
        session_id('bbbb2222');
        var_dump(session_start());
    }
}
session_set_save_handler(new Store);
session_id('aaaa1111');
session_start();
$_SESSION = ['e' => new Restarter];
var_dump(session_decode('x|i:2;'));
var_dump(session_id());
var_dump($_SESSION);
session_abort();
session_id('aaaa1111');
session_start();
unset($_SESSION);
$_SESSION = ['e' => new Restarter];
var_dump(session_decode('x|i:2;'));
var_dump(session_id());
var_dump($_SESSION);
session_abort();
?>
--EXPECT--
bool(true)
bool(false)
string(8) "bbbb2222"
array(1) {
  ["fresh"]=>
  int(1)
}
bool(true)
bool(false)
string(8) "bbbb2222"
array(1) {
  ["fresh"]=>
  int(1)
}
