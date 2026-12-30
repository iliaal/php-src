--TEST--
Closed session storage is not called again while the session is active
--INI--
session.save_handler=files
session.gc_probability=0
session.use_strict_mode=0
--EXTENSIONS--
session
--FILE--
<?php
ob_start();
class StaleRead implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { echo "stale parent read: "; var_dump((new SessionHandler)->read("SSSSSSSSSSSS")); return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false { return ""; }
    public function write(string $id, string $data): bool { return true; }
    public function destroy(string $id): bool { return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
}
ini_set("session.save_handler", "files");
session_save_path(__DIR__);
function closed_files_session(string $id): SessionHandler {
    session_id($id);
    echo "start: "; var_dump(session_start());
    $h = new SessionHandler();
    echo "parent open: "; var_dump($h->open(__DIR__, "PHPSESSID"));
    echo "parent close: "; var_dump($h->close());
    echo "status: ", session_status(), "\n";
    return $h;
}
closed_files_session("closed-storage-1");
echo "regenerate: "; var_dump(session_regenerate_id());
echo "status: ", session_status(), "\n";
closed_files_session("closed-storage-2");
echo "regenerate delete: "; var_dump(session_regenerate_id(true));
echo "status: ", session_status(), "\n";
closed_files_session("closed-storage-3");
$_SESSION["x"] = 1;
echo "write_close: "; var_dump(session_write_close());
echo "status: ", session_status(), "\n";
closed_files_session("closed-storage-4");
echo "destroy: "; var_dump(session_destroy());
echo "status: ", session_status(), "\n";
closed_files_session("closed-storage-5");
echo "gc: "; var_dump(session_gc());
echo "create_id length: "; var_dump(strlen(session_create_id()));
echo "abort: "; var_dump(session_abort());
session_id("closed-storage-6");
echo "start: "; var_dump(session_start());
echo "parent open: "; var_dump((new SessionHandler)->open(__DIR__, "PHPSESSID"));
echo "write_close: "; var_dump(session_write_close());
session_set_save_handler(new StaleRead());
session_id("SSSSSSSSSSSS");
echo "user start: "; var_dump(session_start());
echo "abort: "; var_dump(session_abort());
?>
--CLEAN--
<?php
foreach (["closed-storage-1", "closed-storage-2", "closed-storage-3", "closed-storage-4", "closed-storage-5", "closed-storage-6"] as $id) {
    @unlink(__DIR__ . "/sess_" . $id);
}
?>
--EXPECTF--
start: bool(true)
parent open: bool(true)
parent close: bool(true)
status: 2
regenerate: 
Warning: session_regenerate_id(): Session write failed. ID: files (path: %s) in %s on line %d
bool(false)
status: 1
start: bool(true)
parent open: bool(true)
parent close: bool(true)
status: 2
regenerate delete: 
Warning: session_regenerate_id(): Session object destruction failed. ID: files (path: %s) in %s on line %d
bool(false)
status: 1
start: bool(true)
parent open: bool(true)
parent close: bool(true)
status: 2
write_close: 
Warning: session_write_close(): Failed to write session data (files). Please verify that the current setting of session.save_path is correct (%s) in %s on line %d
bool(false)
status: 1
start: bool(true)
parent open: bool(true)
parent close: bool(true)
status: 2
destroy: 
Warning: session_destroy(): Session object destruction failed in %s on line %d
bool(false)
status: 1
start: bool(true)
parent open: bool(true)
parent close: bool(true)
status: 2
gc: bool(false)
create_id length: int(32)
abort: bool(true)
start: bool(true)
parent open: bool(true)
write_close: bool(true)
user start: stale parent read: 
Warning: SessionHandler::read(): Parent session handler is not open in %s on line %d
bool(false)
bool(true)
abort: bool(true)
