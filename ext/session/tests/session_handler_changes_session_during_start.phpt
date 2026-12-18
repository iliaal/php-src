--TEST--
Session handler closing or replacing the session during start, reset, or regenerate fails cleanly
--INI--
session.gc_probability=1
session.gc_divisor=1
session.use_strict_mode=1
--EXTENSIONS--
session
--FILE--
<?php
ob_start();
class ChangingHandler implements SessionHandlerInterface, SessionIdInterface {
    public static string $mode = "";
    public static int $opens = 0;
    public static int $reads = 0;
    public function open(string $path, string $name): bool {
        if (self::$mode === "open" || (self::$mode === "regenerate" && ++self::$opens > 1)) {
            session_abort();
            ini_set("session.save_handler", "files");
        }
        return true;
    }
    public function close(): bool { return true; }
    public function read(string $id): string|false {
        if (self::$mode === "read" || (self::$mode === "reset" && ++self::$reads > 1)) {
            session_abort();
        }
        return "x|i:1;";
    }
    public function write(string $id, string $data): bool { return true; }
    public function destroy(string $id): bool { return true; }
    public function gc(int $max_lifetime): int|false {
        if (self::$mode === "gc") {
            session_abort();
            ini_set("session.save_handler", "files");
        }
        return 0;
    }
    public function create_sid(): string {
        if (self::$mode === "create") {
            session_abort();
            ini_set("session.save_handler", "files");
        }
        return "VVVVVVVVVVVV";
    }
    public function validateId(string $id): bool {
        if (self::$mode === "validate") {
            session_destroy();
            return false;
        }
        return true;
    }
}
function use_handler(string $mode): void {
    ChangingHandler::$mode = $mode;
    ChangingHandler::$opens = 0;
    ChangingHandler::$reads = 0;
    session_set_save_handler(new ChangingHandler());
}
foreach (["open", "create", "validate", "read", "gc"] as $mode) {
    use_handler($mode);
    if ($mode !== "create") {
        session_id("WWWWWWWWWWWW");
    }
    echo "$mode start: "; var_dump(session_start());
    echo "$mode status: ", session_status(), " id=[", session_id(), "]\n";
}
use_handler("reset");
session_id("WWWWWWWWWWWW");
echo "reset start: "; var_dump(session_start());
$_SESSION["x"] = 2;
echo "reset: "; var_dump(session_reset());
echo "reset status: ", session_status(), " session="; var_export($_SESSION); echo "\n";
use_handler("regenerate");
session_id("WWWWWWWWWWWW");
echo "regenerate start: "; var_dump(session_start());
echo "regenerate: "; var_dump(session_regenerate_id());
echo "regenerate status: ", session_status(), "\n";
use_handler("");
session_id("WWWWWWWWWWWW");
echo "plain start: "; var_dump(session_start());
echo "plain session="; var_export($_SESSION); echo "\n";
echo "plain abort: "; var_dump(session_abort());
?>
--EXPECTF--
open start: 
Warning: session_start(): Session cannot be initialized because the save handler closed or replaced the session in %s on line %d
bool(false)
open status: 1 id=[]
create start: 
Warning: session_abort(): Cannot call session save handler in a recursive manner in %s on line %d

Warning: session_start(): Session cannot be initialized because the save handler closed or replaced the session in %s on line %d
bool(false)
create status: 1 id=[]
validate start: 
Warning: session_destroy(): Cannot call session save handler in a recursive manner in %s on line %d

Warning: session_destroy(): Session object destruction failed in %s on line %d

Warning: session_start(): Session cannot be initialized because the save handler closed or replaced the session in %s on line %d
bool(false)
validate status: 1 id=[]
read start: 
Warning: session_abort(): Cannot call session save handler in a recursive manner in %s on line %d

Warning: session_start(): Session cannot be initialized because the save handler closed or replaced the session in %s on line %d
bool(false)
read status: 1 id=[]
gc start: 
Warning: session_abort(): Cannot call session save handler in a recursive manner in %s on line %d

Warning: session_start(): Session cannot be initialized because the save handler closed or replaced the session in %s on line %d
bool(false)
gc status: 1 id=[]
reset start: bool(true)
reset: 
Warning: session_abort(): Cannot call session save handler in a recursive manner in %s on line %d

Warning: session_reset(): Session cannot be initialized because the save handler closed or replaced the session in %s on line %d
bool(false)
reset status: 1 session=array (
)
regenerate start: bool(true)
regenerate: 
Warning: session_regenerate_id(): Session ID cannot be regenerated because the save handler closed the session in %s on line %d
bool(false)
regenerate status: 1
plain start: bool(true)
plain session=array (
  'x' => 1,
)
plain abort: bool(true)
