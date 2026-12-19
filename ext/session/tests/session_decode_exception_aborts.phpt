--TEST--
An exception while decoding a session aborts it and keeps the stored record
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
class WakeThrow {
    public function __wakeup(): void { throw new Exception('wake fail'); }
}
class UnserThrow {
    public function __unserialize(array $data): void { throw new Exception('unser fail'); }
}
spl_autoload_register(function (string $class): void {
    if ($class === 'Boom') {
        throw new Exception('autoload fail');
    }
});
$cases = [
    'php wakeup' => ['php', 'x|O:9:"WakeThrow":0:{}y|i:2;'],
    'php unserialize' => ['php', 'x|O:10:"UnserThrow":0:{}y|i:2;'],
    'php_binary wakeup' => ['php_binary', "\x01x" . 'O:9:"WakeThrow":0:{}'],
    'php_serialize wakeup' => ['php_serialize', 'a:1:{s:1:"x";O:9:"WakeThrow":0:{}}'],
    'autoload' => ['php', 'x|O:4:"Boom":0:{}'],
];
foreach ($cases as $name => [$serializer, $data]) {
    ini_set('session.serialize_handler', $serializer);
    $handler->data['a1'] = $data;
    session_id('a1');
    try {
        session_start();
        echo "$name: no exception\n";
    } catch (Throwable $e) {
        echo "$name: ", $e::class, ': ', $e->getMessage(), "\n";
    }
    echo "status: ", session_status(), " stored kept: ";
    var_dump(($handler->data['a1'] ?? null) === $data);
    var_dump($_SESSION);
}
ini_set('session.serialize_handler', 'php');
$handler->data['a1'] = 'keep|i:1;';
session_id('a1');
session_start();
try {
    session_decode('x|O:9:"WakeThrow":0:{}');
} catch (Throwable $e) {
    echo "decode: ", $e->getMessage(), "\n";
}
echo "status: ", session_status(), " stored: ", $handler->data['a1'], "\n";
?>
--EXPECT--
close
php wakeup: Exception: wake fail
status: 1 stored kept: bool(true)
array(0) {
}
close
php unserialize: Exception: unser fail
status: 1 stored kept: bool(true)
array(0) {
}
close
php_binary wakeup: Exception: wake fail
status: 1 stored kept: bool(true)
array(0) {
}
close
php_serialize wakeup: Exception: wake fail
status: 1 stored kept: bool(true)
array(0) {
}
close
autoload: Exception: autoload fail
status: 1 stored kept: bool(true)
array(0) {
}
close
decode: wake fail
status: 1 stored: keep|i:1;
