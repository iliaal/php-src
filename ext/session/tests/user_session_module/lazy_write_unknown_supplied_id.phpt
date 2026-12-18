--TEST--
lazy_write stores an unknown supplied empty session without strict mode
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
    public array $storage = [];

    public function open($path, $name): bool { return true; }
    public function close(): bool { return true; }
    public function read($id): string|false { return $this->storage[$id] ?? ''; }
    public function write($id, $data): bool { echo "write $id\n"; $this->storage[$id] = $data; return true; }
    public function destroy($id): bool { return true; }
    public function gc($max_lifetime): int|false { return 0; }
    public function create_sid(): string { return bin2hex(random_bytes(16)); }
    public function validateId($id): bool { echo "validateId $id\n"; return isset($this->storage[$id]); }
    public function updateTimestamp($id, $data): bool { echo "updateTimestamp $id\n"; return true; }
}

$handler = new Handler();
session_set_save_handler($handler);

session_id('unknown');
session_start();
session_commit();
echo "stored: ";
var_dump(isset($handler->storage['unknown']));

session_id('unknown');
session_start();
session_commit();

echo "Done\n";
?>
--EXPECT--
validateId unknown
write unknown
stored: bool(true)
validateId unknown
updateTimestamp unknown
Done
