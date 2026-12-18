--TEST--
ASSIGN_DIM must not re-read a container an error handler retargeted
--FILE--
<?php
$a=[];$keep=null; set_error_handler(function()use(&$a,&$keep){$keep=$a;$a="x";return true;}); $a[]=$undef; restore_error_handler(); var_dump($a,$keep);
$b=false;$keep=null; set_error_handler(function()use(&$b,&$keep){$keep=$b;$b="x";return true;}); $b[]=1; restore_error_handler(); var_dump($b,$keep);
$arr=['x'=>[1,2,3]];$keep=null; set_error_handler(function()use(&$arr,&$keep){$keep=$arr['x'];$arr=null;return true;}); $arr['x'][]=$undef; restore_error_handler(); var_dump($arr,$keep);
$a=['k'=>1];$keep=null; set_error_handler(function()use(&$a,&$keep){$keep=$a;$a=null;return true;}); $a['k']=$undef; restore_error_handler(); var_dump($a,$keep);
$GLOBALS['g']=false; set_error_handler(function(){$GLOBALS['keep']=$GLOBALS['g'];$GLOBALS['g']="x";return true;}); $g['x'][]=1; restore_error_handler(); var_dump($g,$GLOBALS['keep']);
$c=[1];$keep=null; set_error_handler(function()use(&$c,&$keep){$keep=$c;return true;}); $c[]=$undef; restore_error_handler(); var_dump($c,$keep);
$a=false;$copy=null; set_error_handler(function()use(&$a,&$copy){$copy=$a;return true;}); $r=($a[]=42); restore_error_handler(); var_dump($a,$copy,$r);
?>
--EXPECT--
string(1) "x"
array(1) {
  [0]=>
  NULL
}
string(1) "x"
array(1) {
  [0]=>
  int(1)
}
NULL
array(4) {
  [0]=>
  int(1)
  [1]=>
  int(2)
  [2]=>
  int(3)
  [3]=>
  NULL
}
NULL
array(1) {
  ["k"]=>
  NULL
}
string(1) "x"
array(1) {
  ["x"]=>
  array(1) {
    [0]=>
    int(1)
  }
}
array(1) {
  [0]=>
  int(1)
}
array(1) {
  [0]=>
  int(1)
}
array(1) {
  [0]=>
  int(42)
}
array(0) {
}
int(42)
