--TEST--
session_decode() runs delayed wakeup before overwritten destructors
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
    public function destroy(string $id): bool { return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
    public function create_sid(): string { return 'created1'; }
    public function validateId(string $id): bool { return true; }
}
class NewB {
    public string $value;
    public function __unserialize(array $data): void {
        $this->value = 'ready';
    }
}
class Old {
    public function __destruct() {
        echo "old destructor sees: ", $_SESSION['b']->value, "\n";
    }
}
class Outer implements Serializable {
    public function __serialize(): array { return []; }
    public function __unserialize(array $data): void {}
    public function serialize(): string { return ''; }
    public function unserialize(string $data): void {
        var_dump(session_decode('a|i:1;b|O:4:"NewB":0:{}'));
    }
}
session_set_save_handler(new Store);
session_id('aaaa1111');
session_start();
$_SESSION = ['a' => new Old, 'b' => (object) ['value' => 'old']];
var_dump(session_decode('a|i:1;b|O:4:"NewB":0:{}'));
var_dump($_SESSION['b']->value);
session_abort();
session_id('aaaa1111');
session_start();
$_SESSION = ['a' => new Old, 'b' => (object) ['value' => 'old']];
unserialize('C:5:"Outer":0:{}');
var_dump($_SESSION['b']->value);
session_abort();
?>
--EXPECT--
old destructor sees: ready
bool(true)
string(5) "ready"
bool(true)
old destructor sees: ready
string(5) "ready"
