--TEST--
lazy_write validateId() exception does not write or leave a session active
--EXTENSIONS--
session
--INI--
session.use_strict_mode=0
session.lazy_write=1
session.use_cookies=0
session.cache_limiter=
session.gc_probability=0
--FILE--
<?php
class Handler implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface
{
    public function open($path, $name): bool { return true; }
    public function close(): bool { echo "close\n"; return true; }
    public function read($id): string|false { return ''; }
    public function write($id, $data): bool { echo "write\n"; return true; }
    public function destroy($id): bool { return true; }
    public function gc($max_lifetime): int|false { return 0; }
    public function create_sid(): string { return bin2hex(random_bytes(16)); }
    public function validateId($id): bool { throw new Exception('validate failed'); }
    public function updateTimestamp($id, $data): bool { echo "updateTimestamp\n"; return true; }
}

session_set_save_handler(new Handler());
session_id('unknown');
session_start();
try {
    session_commit();
} catch (Throwable $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
echo "status: ", session_status(), "\nDone\n";
?>
--EXPECT--
close
Exception: validate failed
status: 1
Done
