--TEST--
session_reset() fails when the stored session data cannot be decoded
--EXTENSIONS--
session
--INI--
session.use_cookies=0
session.cache_limiter=
session.gc_probability=0
session.serialize_handler=php
--FILE--
<?php
class H implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface {
    public string $data = 'a|i:1;';
    public bool $fail_read = false;
    public function open($p, $n): bool { return true; }
    public function close(): bool { return true; }
    public function read($id): string|false { return $this->fail_read ? false : $this->data; }
    public function write($id, $d): bool { $this->data = $d; return true; }
    public function destroy($id): bool { echo "destroy $id\n"; $this->data = ''; return true; }
    public function gc($m): int|false { return 0; }
    public function create_sid(): string { return 'created07'; }
    public function validateId($id): bool { return true; }
    public function updateTimestamp($id, $d): bool { return true; }
}
$h = new H;
session_set_save_handler($h);
$recover = false;
set_error_handler(function ($s, $m) use ($h, &$recover) {
    echo "error: $m\n";
    if ($recover) {
        $recover = false;
        $h->data = 'r|i:2;';
        echo "recovery start: "; var_dump(session_start());
        $_SESSION['ok'] = 1;
    }
    return true;
});
session_id('ses07');
echo "start: "; var_dump(session_start(), $_SESSION);
$h->data = 'x|NOT-SERIALIZED';
echo "reset: "; var_dump(session_reset());
echo "status: ", session_status(), " id: '", session_id(), "'\n";
var_dump($_SESSION);

$h->data = 'x|NOT-SERIALIZED';
session_id('ses07');
$recover = true;
echo "outer start: "; var_dump(session_start());
echo "status: ", session_status(), " id: '", session_id(), "'\n";
var_dump($_SESSION);

$h->data = 'x|NOT-SERIALIZED';
$recover = true;
echo "recovery reset: "; var_dump(session_reset());
echo "status: ", session_status(), " id: '", session_id(), "'\n";
var_dump($_SESSION);

$h->fail_read = true;
echo "read failure reset: "; var_dump(session_reset());
echo "status: ", session_status(), "\n";
echo "Done\n";
?>
--EXPECTF--
start: bool(true)
array(1) {
  ["a"]=>
  int(1)
}
reset: destroy ses07
error: session_reset(): Failed to decode session object. Session has been destroyed
bool(false)
status: 1 id: ''
array(0) {
}
outer start: destroy ses07
error: session_start(): Failed to decode session object. Session has been destroyed
recovery start: bool(true)
bool(true)
status: 2 id: 'created07'
array(2) {
  ["r"]=>
  int(2)
  ["ok"]=>
  int(1)
}
recovery reset: destroy created07
error: session_reset(): Failed to decode session object. Session has been destroyed
recovery start: bool(true)
bool(true)
status: 2 id: 'created07'
array(2) {
  ["r"]=>
  int(2)
  ["ok"]=>
  int(1)
}
read failure reset: error: session_reset(): Failed to read session data: user (path: %S)
bool(false)
status: 1
Done
