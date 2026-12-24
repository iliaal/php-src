--TEST--
The upload progress lock installs no save handler
--EXTENSIONS--
session
--INI--
session.upload_progress.enabled=1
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

class U extends H { public function __destruct(){echo "U destructed\n";} }
try { session_set_save_handler(new U('U'),false); } catch (Error $e) { echo $e::class,": ",$e->getMessage(),"\n"; $e=null; }
echo "module=",session_module_name(),"\n";
?>
--EXPECTF--
Error: Session ini settings cannot be changed at runtime when session.upload_progress.enabled is On
U destructed
module=files