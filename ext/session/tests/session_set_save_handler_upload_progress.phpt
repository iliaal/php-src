--TEST--
session_set_save_handler() installs nothing when upload progress locks session settings
--EXTENSIONS--
session
--INI--
session.upload_progress.enabled=1
session.gc_probability=0
--FILE--
<?php
ob_start();
class H implements SessionHandlerInterface {
    public function __construct(private string $tag) {}
    public function open(string $path, string $name): bool { echo "$this->tag open\n"; return true; }
    public function close(): bool { return true; }
    public function read(string $id): string { return ''; }
    public function write(string $id, string $data): bool { return true; }
    public function destroy(string $id): bool { return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
    public function __destruct() { echo "$this->tag destructed\n"; }
}
try {
    session_set_save_handler(new H('object'));
} catch (Error $e) {
    echo "object: ", $e::class, ": ", $e->getMessage(), "\n";
    $e = null;
}
echo "module after object: ", session_module_name(), "\n";

$h = new H('procedural');
try {
    session_set_save_handler($h->open(...), $h->close(...), $h->read(...),
        $h->write(...), $h->destroy(...), $h->gc(...));
} catch (Error $e) {
    echo "procedural: ", $e::class, ": ", $e->getMessage(), "\n";
    $e = null;
}
unset($h);
echo "module after procedural: ", session_module_name(), "\n";
ob_end_flush();
var_dump(session_set_save_handler(new H('late')));
?>
--EXPECTF--
object: Error: Session ini settings cannot be changed at runtime when session.upload_progress.enabled is On
object destructed
module after object: files

Deprecated: session_set_save_handler(): Providing individual callbacks instead of an object implementing SessionHandlerInterface is deprecated in %s on line %d
procedural: Error: Session ini settings cannot be changed at runtime when session.upload_progress.enabled is On
procedural destructed
module after procedural: files

Warning: session_set_save_handler(): Session save handler cannot be changed after headers have already been sent in %s on line %d
late destructed
bool(false)
