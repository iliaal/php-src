--TEST--
SessionHandler::create_sid() must return after the default handler throws
--EXTENSIONS--
session
--INI--
session.gc_probability=0
session.use_cookies=0
session.cache_limiter=
session.sid_length=32
--FILE--
<?php
ob_start();

class H implements SessionHandlerInterface
{
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false { return ''; }
    public function write(string $id, string $data): bool { return true; }
    public function destroy(string $id): bool { return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
    public function create_sid(): string { throw new Exception('no sid'); }
    public function validateId(string $id): bool { return true; }
}

ini_set('session.save_path', __DIR__);
session_set_save_handler(new H);
ini_set('session.save_handler', 'files');
session_id('UUUUUUUUUUUU');
echo 'start: ';
var_dump(session_start());

$h = new SessionHandler;
echo 'open default: ';
var_dump($h->open('x', 'y'));
try {
    var_dump($h->create_sid());
} catch (Throwable $e) {
    echo $e::class, ': ', $e->getMessage(), PHP_EOL;
    echo 'previous: ';
    var_dump($e->getPrevious());
}
echo 'still active: ';
var_dump(session_status() === PHP_SESSION_ACTIVE);
echo 'close default: ';
var_dump($h->close());
echo 'not open id length: ';
var_dump(strlen($h->create_sid()));
session_abort();
?>
--CLEAN--
<?php
@unlink(__DIR__ . '/sess_UUUUUUUUUUUU');
?>
--EXPECTF--
start: bool(true)
open default: bool(true)
Exception: no sid
previous: NULL
still active: bool(true)
close default: bool(true)
not open id length: 
Warning: SessionHandler::create_sid(): Parent session handler is not open, defaulting to session_create_id() in %s on line %d
int(32)
