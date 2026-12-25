--TEST--
Nested session_decode() leaves shared unserialize entries and other sessions alone
--EXTENSIONS--
session
--INI--
session.use_cookies=0
session.cache_limiter=
session.gc_probability=0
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
class Inner implements Serializable {
    public function __serialize(): array { return []; }
    public function __unserialize(array $data): void {}
    public function serialize(): string { return ''; }
    public function unserialize(string $data): void {
        if ($data === 'nonarray') {
            $_SESSION = 'STR';
        }
        var_dump(session_decode('a|i:5;'));
    }
}
session_id('aaaa1111');
session_start();
foreach (['', 'nonarray'] as $payload) {
    $r = unserialize('a:2:{i:0;C:5:"Inner":' . strlen($payload) . ':{' . $payload . '}i:1;R:3;}');
    echo "outer reference: "; var_dump($r[1] + 1);
    $_SESSION = [];
}
session_abort();
spl_autoload_register(function (string $class): void {
    if ($class === 'Switcher') {
        session_destroy();
        session_id('other');
        session_start();
        $_SESSION['fresh'] = 1;
        eval('class Switcher {}');
    }
});
$handler->data['old'] = 'a|s:5:"Ghost";b|O:8:"Switcher":0:{}c|i:3;';
$handler->data['other'] = 'z|i:9;';
session_id('old');
var_dump(session_start());
echo "id: ", session_id(), "\n";
var_dump($_SESSION);
session_abort();
?>
--EXPECT--
bool(true)
outer reference: int(6)
bool(true)
outer reference: int(6)
bool(true)
id: other
array(2) {
  ["z"]=>
  int(9)
  ["fresh"]=>
  int(1)
}
