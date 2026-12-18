--TEST--
session_decode() replaces the session variables for every serializer
--EXTENSIONS--
session
--INI--
session.use_cookies=0
session.cache_limiter=
--FILE--
<?php
ob_start();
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
$cases = [
    'php' => 'x|i:2;',
    'php_binary' => "\x01xi:2;",
    'php_serialize' => 'a:1:{s:1:"x";i:2;}',
];
foreach ($cases as $serializer => $data) {
    ini_set('session.serialize_handler', $serializer);
    session_id('aaaa1111');
    session_start();
    $_SESSION = ['auth' => 'admin'];
    echo "$serializer\n";
    var_dump(session_decode($data));
    var_dump($_SESSION);
    $_SESSION = ['auth' => 'admin'];
    var_dump(session_decode(''));
    var_dump($_SESSION);
    session_abort();
}
?>
--EXPECT--
php
bool(true)
array(1) {
  ["x"]=>
  int(2)
}
bool(true)
array(0) {
}
php_binary
bool(true)
array(1) {
  ["x"]=>
  int(2)
}
bool(true)
array(0) {
}
php_serialize
bool(true)
array(1) {
  ["x"]=>
  int(2)
}
bool(true)
array(0) {
}
