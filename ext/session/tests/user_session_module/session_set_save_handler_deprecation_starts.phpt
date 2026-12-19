--TEST--
A deprecation handler that starts a session stops the install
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

$armed=false;
set_error_handler(function($s,$m) use (&$armed){ echo "diag: $m\n"; if($armed && str_contains($m,'create_sid() method defined')){$armed=false; session_id('known'); var_dump(session_start());} return true;});
class N implements SessionHandlerInterface {
 public function open(string $p,string $n):bool{echo "N open\n";return true;} public function close():bool{return true;}
 public function read(string $i):string{return '';} public function write(string $i,string $d):bool{return true;}
 public function destroy(string $i):bool{return true;} public function gc(int $m):int|false{return 0;}
}
session_set_save_handler(new H('A'),false); $armed=true;
var_dump(session_set_save_handler(new N,false));
echo "status=",session_status(),"\n"; session_write_close(); session_id('known'); var_dump(session_start()); session_write_close();
?>
--EXPECTF--
diag: Class N implementing SessionHandlerInterface is missing the create_sid() method which will be required in PHP 9.0
diag: Class N implementing SessionHandlerInterface is missing the validateId() method which will be required in PHP 9.0
diag: session_set_save_handler(): Providing an object to argument #1 ($sessionhandler) which does not have the create_sid() method defined is deprecated
A open
A validate known
A read known
bool(true)
diag: session_set_save_handler(): Providing an object to argument #1 ($sessionhandler) which does not have the validateId() method defined is deprecated
diag: session_set_save_handler(): Session save handler cannot be changed when a session is active (started from %s on line %d)
bool(false)
status=2
A update
A close
A open
A validate known
A read known
bool(true)
A update
A close