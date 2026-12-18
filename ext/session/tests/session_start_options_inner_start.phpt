--TEST--
session_start() leaves a session started by an option error handler alone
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
    public function write($id, $d): bool { return true; }
    public function destroy($id): bool { return true; }
    public function gc($m): int|false { return 0; }
    public function create_sid(): string { return 'created10'; }
    public function validateId($id): bool { return true; }
    public function updateTimestamp($id, $d): bool { return true; }
}
session_set_save_handler(new H);
set_error_handler(function ($s, $m) {
    echo "error: $m\n";
    if (str_contains($m, 'Setting option') && session_status() !== PHP_SESSION_ACTIVE) {
        session_id('inner10');
        echo "inner: "; var_dump(session_start());
    }
    return true;
});
echo "outer: "; var_dump(session_start(['read_and_close' => true, 'bogus' => 1, 'gc_maxlifetime' => 99]));
echo "status: ", session_status(), " id: ", session_id(), " gc: ", ini_get('session.gc_maxlifetime'), "\n";
session_write_close();
echo "Done\n";
?>
--EXPECT--
outer: error: session_start(): Setting option "bogus" failed
inner: bool(true)
bool(true)
status: 2 id: inner10 gc: 1440
Done
