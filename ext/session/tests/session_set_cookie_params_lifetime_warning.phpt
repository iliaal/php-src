--TEST--
A lifetime quantity warning handler cannot leave cookie parameters half-applied
--EXTENSIONS--
session
--INI--
session.gc_probability=0
session.use_cookies=0
session.cache_limiter=
--FILE--
<?php
ob_start();
class H implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string { return ''; }
    public function write(string $id, string $data): bool { return true; }
    public function destroy(string $id): bool { return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
    public function create_sid(): string { return 'x30'; }
    public function validateId(string $id): bool { return false; }
}
session_set_save_handler(new H);
ini_set('session.use_cookies', '1');
session_set_cookie_params(['lifetime' => 3600]);
$started = false;
set_error_handler(function ($severity, $message) use (&$started) {
    echo "handler: $message\n";
    if (!$started) {
        $started = true;
        session_id('x30');
        session_start();
    }
    return true;
});
var_dump(session_set_cookie_params(['lifetime' => '019', 'path' => '/app', 'samesite' => 'Strict']));
restore_error_handler();
var_dump(session_get_cookie_params());
?>
--EXPECTF--
handler: Invalid "session.cookie_lifetime" setting. Invalid quantity "019": unknown multiplier "9", interpreting as "01" for backwards compatibility
handler: session_set_cookie_params(): Session ini settings cannot be changed when a session is active (started from %s on line %d)
bool(false)
array(7) {
  ["lifetime"]=>
  int(3600)
  ["path"]=>
  string(1) "/"
  ["domain"]=>
  string(0) ""
  ["secure"]=>
  bool(false)
  ["partitioned"]=>
  bool(false)
  ["httponly"]=>
  bool(true)
  ["samesite"]=>
  string(3) "Lax"
}
