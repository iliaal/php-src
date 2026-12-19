--TEST--
session_decode() failure aborts the session without destroying the stored record
--EXTENSIONS--
session
--INI--
session.use_cookies=0
session.cache_limiter=
session.gc_probability=0
--FILE--
<?php
ob_start();
class Store implements SessionHandlerInterface {
    public array $data = [];
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { echo "close\n"; return true; }
    public function read(string $id): string|false { return $this->data[$id] ?? ''; }
    public function write(string $id, string $data): bool { $this->data[$id] = $data; return true; }
    public function destroy(string $id): bool { unset($this->data[$id]); echo "destroy $id\n"; return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
    public function create_sid(): string { return 'created1'; }
    public function validateId(string $id): bool { return true; }
}
$handler = new Store;
session_set_save_handler($handler);
$cases = [
    'php' => ['auth|i:42;', 'x|INVALID'],
    'php_binary' => ["\x04auth" . 'i:42;', "\x01xINVALID"],
    'php_serialize' => ['a:1:{s:4:"auth";i:42;}', 'INVALID'],
];
foreach ($cases as $serializer => [$stored, $bad]) {
    ini_set('session.serialize_handler', $serializer);
    $handler->data['a1'] = $stored;
    session_id('a1');
    session_start();
    echo "$serializer\n";
    var_dump(session_decode($bad));
    echo "status: ", session_status(), " stored kept: ";
    var_dump(($handler->data['a1'] ?? null) === $stored);
    session_id('a1');
    session_start();
    var_dump($_SESSION);
    session_abort();
}
$handler->data['a1'] = 'x|INVALID';
ini_set('session.serialize_handler', 'php');
session_id('a1');
var_dump(session_start());
echo "corrupt stored kept: "; var_dump(isset($handler->data['a1']));
?>
--EXPECTF--
php
close

Warning: session_decode(): Failed to decode session object in %s on line %d
bool(false)
status: 1 stored kept: bool(true)
array(1) {
  ["auth"]=>
  int(42)
}
close
php_binary
close

Warning: session_decode(): Failed to decode session object in %s on line %d
bool(false)
status: 1 stored kept: bool(true)
array(1) {
  ["auth"]=>
  int(42)
}
close
php_serialize
close

Warning: session_decode(): Failed to decode session object in %s on line %d
bool(false)
status: 1 stored kept: bool(true)
array(1) {
  ["auth"]=>
  int(42)
}
close
destroy a1
close

Warning: session_start(): Failed to decode session object. Session has been destroyed in %s on line %d
bool(false)
corrupt stored kept: bool(false)
