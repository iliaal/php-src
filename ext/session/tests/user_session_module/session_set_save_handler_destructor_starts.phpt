--TEST--
A save handler destructor starts a session with the complete new handler
--EXTENSIONS--
session
--INI--
session.gc_probability=0
session.use_cookies=0
session.cache_limiter=
--FILE--
<?php ob_start(); class H implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface {
 public function __construct(public string $t){}
 public function open(string $p,string $n):bool{echo "$this->t open\n";return true;} public function close():bool{echo "$this->t close\n";return true;}
 public function read(string $i):string{echo "$this->t read $i\n";return '';} public function write(string $i,string $d):bool{echo "$this->t write $i\n";return true;}
 public function destroy(string $i):bool{return true;} public function gc(int $m):int|false{return 0;}
 public function create_sid():string{echo "$this->t create\n";return 'id'.$this->t;} public function validateId(string $i):bool{echo "$this->t validate $i\n";return true;}
 public function updateTimestamp(string $i,string $d):bool{echo "$this->t update\n";return true;}
}

class A extends H { public function __construct(){parent::__construct('A');}
 public function __destruct(){ echo "A dtor starts\n"; session_id('known'); var_dump(session_start()); } }
session_set_save_handler(new A,false);
var_dump(session_set_save_handler(new H('B'),false));
echo "status=",session_status()," id=",session_id(),"\n"; $_SESSION['x']=1; session_write_close();
?>
--EXPECT--
A dtor starts
B open
B validate known
B read known
bool(true)
bool(true)
status=2 id=known
B write known
B close