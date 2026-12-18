--TEST--
php and php_binary decoders do not expose partial data to inline user code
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
    public function read(string $id): string|false { return ''; }
    public function write(string $id, string $data): bool { return true; }
    public function destroy(string $id): bool { return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
    public function create_sid(): string { return 'created1'; }
    public function validateId(string $id): bool { return true; }
}
session_set_save_handler(new Store);
spl_autoload_register(function (string $class): void {
    echo "autoload $class sees:\n";
    var_dump($_SESSION);
});
$cases = [
    'php' => 'a|s:5:"hello";b|O:8:"Missing1":0:{}',
    'php_binary' => "\x01a" . 's:5:"hello";' . "\x01b" . 'O:8:"Missing2":0:{}',
];
foreach ($cases as $serializer => $data) {
    ini_set('session.serialize_handler', $serializer);
    session_id('aaaa1111');
    session_start();
    $_SESSION = ['pre' => 1];
    echo "$serializer\n";
    var_dump(session_decode($data));
    var_dump(array_keys($_SESSION));
    var_dump($_SESSION['a']);
    echo "b class: ", get_class($_SESSION['b']), "\n";
    session_abort();
}
ini_set('session.serialize_handler', 'php');
session_id('aaaa1111');
session_start();
var_dump(session_decode('a|a:1:{i:0;i:1;}b|R:1;'));
$_SESSION['a'][0] = 9;
echo "reference follows: ";
var_dump($_SESSION['b']);
session_abort();
?>
--EXPECT--
php
autoload Missing1 sees:
array(1) {
  ["pre"]=>
  int(1)
}
bool(true)
array(3) {
  [0]=>
  string(3) "pre"
  [1]=>
  string(1) "a"
  [2]=>
  string(1) "b"
}
string(5) "hello"
b class: __PHP_Incomplete_Class
php_binary
autoload Missing2 sees:
array(1) {
  ["pre"]=>
  int(1)
}
bool(true)
array(3) {
  [0]=>
  string(3) "pre"
  [1]=>
  string(1) "a"
  [2]=>
  string(1) "b"
}
string(5) "hello"
b class: __PHP_Incomplete_Class
bool(true)
reference follows: array(1) {
  [0]=>
  int(9)
}
