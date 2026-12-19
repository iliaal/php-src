--TEST--
Replacing the session through the same module during regenerate does not receive the old data
--INI--
session.gc_probability=0
--EXTENSIONS--
session
--FILE--
<?php
ob_start();
session_save_path(__DIR__);
class H implements SessionHandlerInterface, SessionIdInterface {
 public function open(string $p,string $n):bool { return true; } public function close():bool { echo "close\n"; return true; }
 public function read(string $i):string|false { return ""; } public function write(string $i,string $d):bool { echo "write $i\n"; return true; }
 public function destroy(string $i):bool { return true; } public function gc(int $m):int|false { return 0; }
 public function create_sid():string { return "VVVVVVVVVVVV"; } public function validateId(string $i):bool { return true; }
}
class X { public function __serialize(): array { session_abort(); session_id("second-session"); echo "inner start: "; var_dump(session_start()); return []; } }
session_set_save_handler(new H); session_id("first-session"); var_dump(session_start()); $_SESSION["x"]=new X;
echo "regenerate: "; var_dump(session_regenerate_id()); echo "status=",session_status(),"\n";
class S extends SessionHandler { public function open(string $p,string $n):bool { session_abort(); return true; } }
ini_set("session.save_handler","files"); session_set_save_handler(new S); session_id("WWWWWWWWWWWW");
echo "subclass start: "; var_dump(session_start()); echo "status=",session_status(),"\n";
--EXPECTF--
bool(true)
regenerate: close
inner start: bool(true)

Warning: session_regenerate_id(): Session ID cannot be regenerated because the save handler closed the session in %s on line %d
bool(false)
status=1
subclass start: 
Warning: session_start(): Session cannot be initialized because the save handler closed or replaced the session in %s on line %d
bool(false)
status=1
