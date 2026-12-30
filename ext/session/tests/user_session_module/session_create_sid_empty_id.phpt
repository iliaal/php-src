--TEST--
An empty ID from create_sid() must not become the active session ID
--EXTENSIONS--
session
--INI--
session.gc_probability=0
session.use_cookies=0
session.cache_limiter=
session.use_strict_mode=0
--FILE--
<?php
ob_start();

class H implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface
{
    public static string $next = '';
    public array $store = [];
    public static int $opens = 0;
    public static int $closes = 0;
    public function open(string $path, string $name): bool { self::$opens++; return true; }
    public function close(): bool { self::$closes++; return true; }
    public function read(string $id): string|false
    {
        echo 'read ', json_encode($id), PHP_EOL;
        return $this->store[$id] ?? '';
    }
    public function write(string $id, string $data): bool
    {
        echo 'write ', json_encode($id), PHP_EOL;
        $this->store[$id] = $data;
        return true;
    }
    public function destroy(string $id): bool { unset($this->store[$id]); return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
    public function create_sid(): string { return self::$next; }
    public function validateId(string $id): bool { return isset($this->store[$id]); }
    public function updateTimestamp(string $id, string $data): bool { return true; }
}

session_set_save_handler(new H, true);

foreach (['empty' => '', 'leading NUL' => "\0x"] as $name => $id) {
    H::$next = $id;
    try {
        var_dump(session_start());
    } catch (Throwable $e) {
        echo "$name start: ", $e::class, ': ', $e->getMessage(), PHP_EOL;
    }
    echo "$name status none: ";
    var_dump(session_status() === PHP_SESSION_NONE);
    session_id('');
}

H::$next = 'user+id/1';
echo 'unusual user id start: ';
var_dump(session_start());
echo 'id: ';
var_dump(session_id());
$_SESSION['a'] = 1;
echo 'write close: ';
var_dump(session_write_close());

session_id('known123');
echo 'known start: ';
var_dump(session_start());
H::$next = '';
try {
    var_dump(session_create_id());
} catch (Throwable $e) {
    echo 'create_id: ', $e::class, ': ', $e->getMessage(), PHP_EOL;
}
echo 'still active: ';
var_dump(session_status() === PHP_SESSION_ACTIVE);
try {
    var_dump(session_regenerate_id());
} catch (Throwable $e) {
    echo 'regenerate: ', $e::class, ': ', $e->getMessage(), PHP_EOL;
}
echo 'status none: ';
var_dump(session_status() === PHP_SESSION_NONE);
echo 'opens match closes: ';
var_dump(H::$opens === H::$closes);
?>
--EXPECTF--
Warning: session_start(): Session save handler returned an empty session ID in %s on line %d
empty start: Error: Failed to create session ID: user (path: %S)
empty status none: bool(true)

Warning: session_start(): Session save handler returned an empty session ID in %s on line %d
leading NUL start: Error: Failed to create session ID: user (path: %S)
leading NUL status none: bool(true)
unusual user id start: read "user+id\/1"
bool(true)
id: string(9) "user+id/1"
write close: write "user+id\/1"
bool(true)
known start: read "known123"
bool(true)

Warning: session_create_id(): Session save handler returned an empty session ID in %s on line %d

Warning: session_create_id(): Failed to create new ID in %s on line %d
bool(false)
still active: bool(true)
write "known123"

Warning: session_regenerate_id(): Session save handler returned an empty session ID in %s on line %d
regenerate: Error: Failed to create new session ID: user (path: %S)
status none: bool(true)
opens match closes: bool(true)
