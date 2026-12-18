--TEST--
session_start() stops after an option deprecation starts a session or a handler throws
--EXTENSIONS--
session
--SKIPIF--
<?php include('skipif.inc'); ?>
--INI--
session.use_cookies=0
session.cache_limiter=
session.gc_probability=0
session.gc_maxlifetime=1440
--FILE--
<?php
class H implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface {
    public function open($p, $n): bool { return true; }
    public function close(): bool { return true; }
    public function read($id): string { return ''; }
    public function write($id, $d): bool { echo "write $id\n"; return true; }
    public function destroy($id): bool { return true; }
    public function gc($m): int|false { return 0; }
    public function create_sid(): string { return 'created10'; }
    public function validateId($id): bool { return true; }
    public function updateTimestamp($id, $d): bool { return true; }
}
session_set_save_handler(new H);
set_error_handler(function ($s, $m) {
    echo "error: $m\n";
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_id('innerdep');
        session_start();
    }
    return true;
});
var_dump(session_start(['read_and_close' => true, 'use_only_cookies' => false, 'gc_maxlifetime' => 99]));
echo "status: ", session_status(), " id: ", session_id(), " gc: ", ini_get('session.gc_maxlifetime'), "\n";
session_write_close();

set_error_handler(function ($s, $m) { throw new RuntimeException('handlerboom'); });
try {
    session_start(['bogus' => 1, 'gc_maxlifetime' => 55]);
} catch (Throwable $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
echo "status: ", session_status(), " gc: ", ini_get('session.gc_maxlifetime'), "\nDone\n";
?>
--EXPECT--
error: session_start(): Disabling session.use_only_cookies INI setting is deprecated
bool(true)
status: 2 id: innerdep gc: 1440
write innerdep
RuntimeException: handlerboom
status: 1 gc: 1440
Done
