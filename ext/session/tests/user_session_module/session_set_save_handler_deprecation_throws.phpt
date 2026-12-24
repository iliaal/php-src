--TEST--
A throwing deprecation handler installs no save handler
--EXTENSIONS--
session
--INI--
session.gc_probability=0
session.use_cookies=0
session.cache_limiter=
--FILE--
<?php ob_start();
set_error_handler(function($s,$m){ if (str_contains($m,'is deprecated')) throw new Exception('dep'); return true; });
class N implements SessionHandlerInterface {
 public function open(string $p,string $n):bool{echo "N open\n";return true;} public function close():bool{return true;}
 public function read(string $i):string{return 'x|i:1;';} public function write(string $i,string $d):bool{return true;}
 public function destroy(string $i):bool{return true;} public function gc(int $m):int|false{return 0;}
 public function __destruct(){echo "N destructed\n";}
}
try { session_set_save_handler(new N,false); } catch (Throwable $e) { echo "caught ",$e->getMessage()," mod=",session_module_name(),"\n"; $e=null; }
restore_error_handler(); echo "after\n";
?>
--EXPECT--
caught dep mod=files
N destructed
after