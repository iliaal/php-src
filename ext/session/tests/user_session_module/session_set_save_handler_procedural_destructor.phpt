--TEST--
A procedural save handler destructor can install another handler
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

class Evil { public function __invoke(...$a){return true;}
 public function __destruct(){ echo "Evil dtor sets Good\n"; var_dump(session_set_save_handler(new H('G'),false)); } }
function h_open($p,$n){echo "h open\n";return true;} function h_close(){return true;} function h_read($i){return '';}
function h_write($i,$d){return true;} function h_destroy($i){return true;} function h_gc($m){return 0;}
set_error_handler(fn()=>true);
$e=new Evil; session_set_save_handler($e,$e,$e,$e,$e,$e); unset($e);
var_dump(session_set_save_handler('h_open','h_close','h_read','h_write','h_destroy','h_gc'));
restore_error_handler(); session_id('known'); var_dump(session_start()); session_write_close(); echo "done\n";
?>
--EXPECT--
Evil dtor sets Good
bool(true)
bool(true)
G open
G validate known
G read known
bool(true)
G update
G close
done