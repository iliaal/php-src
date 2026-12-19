--TEST--
session_regenerate_id() fails instead of accepting an unvalidated colliding ID
--EXTENSIONS--
session
--INI--
session.gc_probability=0
session.save_path=
session.use_cookies=0
session.cache_limiter=
session.use_strict_mode=1
--FILE--
<?php
ob_start();
class H implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface {
    public array $store = ['victim' => 'v|i:1;', 'mine' => 'm|i:2;'];
    public array $ids = [];
    public int $creates = 0;
    public bool $throw = false;
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { echo "close\n"; return true; }
    public function read(string $id): string { echo "read $id\n"; return $this->store[$id] ?? ''; }
    public function write(string $id, string $data): bool { echo "write $id\n"; $this->store[$id] = $data; return true; }
    public function destroy(string $id): bool { unset($this->store[$id]); return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
    public function create_sid(): string { $this->creates++; return array_shift($this->ids); }
    public function validateId(string $id): bool { echo "validate $id\n"; if ($this->throw) { throw new RuntimeException('validate failed'); } return isset($this->store[$id]); }
    public function updateTimestamp(string $id, string $data): bool { return true; }
}
$h = new H;
session_set_save_handler($h);
$h->ids = ['victim', 'victim', 'victim', 'victim'];
session_id('mine');
session_start();
$_SESSION['m'] = 'changed';
try {
    var_dump(session_regenerate_id(true));
} catch (Error $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
echo "creates: $h->creates\n";
echo "status: ", session_status() === PHP_SESSION_NONE ? "none" : session_status(), "\n";
echo "id: '", session_id(), "'\n";
echo "victim: ", $h->store['victim'], "\n";

$h->store['mine'] = 'm|i:2;';
$h->creates = 0;
$h->ids = ['victim', 'victim', 'victim', 'fresh'];
session_id('mine');
session_start();
$r = session_regenerate_id(true);
echo "fourth ID is free: ";
var_dump($r);
echo "creates: $h->creates, id: ", session_id(), "\n";
session_write_close();
$h->ids = ['fresh2'];
session_id('mine');
$h->store['mine'] = 'm|i:2;';
session_start();
$h->throw = true;
try {
    session_regenerate_id(true);
} catch (Throwable $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
echo "status: ", session_status() === PHP_SESSION_NONE ? "none" : session_status(), "\n";
?>
--EXPECT--
validate mine
read mine
close
validate victim
validate victim
validate victim
validate victim
close
Error: Failed to create session ID by collision: user (path: )
creates: 4
status: none
id: ''
victim: v|i:1;
validate mine
read mine
close
validate victim
validate victim
validate victim
validate fresh
read fresh
fourth ID is free: bool(true)
creates: 4, id: fresh
write fresh
close
validate mine
read mine
close
validate fresh2
close
RuntimeException: validate failed
status: none
