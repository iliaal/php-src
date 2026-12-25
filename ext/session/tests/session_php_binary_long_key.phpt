--TEST--
php_binary session serializer warns when it skips a key longer than 127 bytes
--EXTENSIONS--
session
--INI--
session.use_cookies=0
session.cache_limiter=
session.gc_probability=0
session.serialize_handler=php_binary
--FILE--
<?php
class Store implements SessionHandlerInterface {
    public array $data = [];
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false { return $this->data[$id] ?? ''; }
    public function write(string $id, string $data): bool { $this->data[$id] = $data; return true; }
    public function destroy(string $id): bool { unset($this->data[$id]); return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
    public function create_sid(): string { return 'created1'; }
    public function validateId(string $id): bool { return true; }
}
$handler = new Store;
session_set_save_handler($handler);
session_id('longkey1');
session_start();
$_SESSION[str_repeat('a', 127)] = 1;
$_SESSION[str_repeat('b', 128)] = 2;
$_SESSION["bad\nkey" . str_repeat('c', 200)] = 3;
$_SESSION['short'] = 4;
$encoded = session_encode();
echo "encoded keeps short: "; var_dump(str_contains($encoded, 'short'));
session_unset();
session_decode($encoded);
echo "decoded key lengths: "; var_dump(array_map('strlen', array_keys($_SESSION)));
echo "127-byte key: "; var_dump($_SESSION[str_repeat('a', 127)] ?? null);
echo "short key: "; var_dump($_SESSION['short'] ?? null);
session_abort();
?>
--EXPECTF--
Warning: session_encode(): Skipping session key of 128 bytes, php_binary keys are limited to 127 bytes in %s on line %d

Warning: session_encode(): Skipping session key of 207 bytes, php_binary keys are limited to 127 bytes in %s on line %d
encoded keeps short: bool(true)
decoded key lengths: array(2) {
  [0]=>
  int(127)
  [1]=>
  int(5)
}
127-byte key: int(1)
short key: int(4)
