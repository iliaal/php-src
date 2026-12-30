--TEST--
php_binary session decoder normalizes decoded variables on a bad header
--EXTENSIONS--
session
--INI--
session.use_cookies=0
session.cache_limiter=
session.serialize_handler=php_binary
--FILE--
<?php
class Store implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false { return ''; }
    public function write(string $id, string $data): bool { return true; }
    public function destroy(string $id): bool { var_dump($_SESSION); return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
    public function create_sid(): string { return 'created1'; }
    public function validateId(string $id): bool { return true; }
}
session_set_save_handler(new Store);
session_id('aaaa1111');
session_start();
var_dump(session_decode("\x01ai:1;\x05x"));
?>
--EXPECTF--
array(1) {
  ["a"]=>
  int(1)
}

Warning: session_decode(): Failed to decode session object. Session has been destroyed in %s on line %d
bool(false)
