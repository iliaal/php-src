--TEST--
A deprecation handler cannot leave save handlers mixed
--EXTENSIONS--
session
--INI--
session.gc_probability=0
session.use_cookies=0
session.cache_limiter=
--FILE--
<?php ob_start();
$armed=false;
set_error_handler(function($s,$m) use (&$armed) {
  echo "diag: $m\n";
  if ($armed && str_contains($m,'create_sid() method defined is deprecated')) { $armed=false; echo "[handler sets B]\n"; var_dump(session_set_save_handler(new B,false)); }
  return true;
});
class A implements SessionHandlerInterface {
 public function open(string $p,string $n):bool{echo "A open\n";return true;} public function close():bool{echo "A close\n";return true;}
 public function read(string $i):string{echo "A read\n";return '';} public function write(string $i,string $d):bool{echo "A write\n";return true;}
 public function destroy(string $i):bool{return true;} public function gc(int $m):int|false{return 0;}
}
class B implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface {
 public function open(string $p,string $n):bool{echo "B open\n";return true;} public function close():bool{echo "B close\n";return true;}
 public function read(string $i):string{echo "B read\n";return '';} public function write(string $i,string $d):bool{echo "B write\n";return true;}
 public function destroy(string $i):bool{return true;} public function gc(int $m):int|false{return 0;}
 public function create_sid():string{echo "B create\n";return 'bbbb';} public function validateId(string $i):bool{echo "B validate\n";return false;}
 public function updateTimestamp(string $i,string $d):bool{echo "B update\n";return true;}
 public function __destruct(){echo "B destructed\n";}
}
$armed=true;
var_dump(session_set_save_handler(new A,false));
ini_set('session.use_strict_mode','1');
session_id('zzzz'); var_dump(session_start()); echo "id=",session_id(),"\n"; $_SESSION['x']=1; session_write_close();
?>
--EXPECT--
diag: Class A implementing SessionHandlerInterface is missing the create_sid() method which will be required in PHP 9.0
diag: Class A implementing SessionHandlerInterface is missing the validateId() method which will be required in PHP 9.0
diag: session_set_save_handler(): Providing an object to argument #1 ($sessionhandler) which does not have the create_sid() method defined is deprecated
[handler sets B]
bool(true)
diag: session_set_save_handler(): Providing an object to argument #1 ($sessionhandler) which does not have the validateId() method defined is deprecated
B destructed
bool(true)
A open
A read
bool(true)
id=zzzz
A write
A close