--TEST--
parse_ini_string() and parse_ini_file() re-entered while a parse is running
--FILE--
<?php
define('ARR27',[1,2]);
set_error_handler(function(){ var_dump(parse_ini_string("x = 1\ny = 2")); return true; });
var_dump(parse_ini_string("a = ARR27\nb = 3"));
restore_error_handler();
set_error_handler(function(){ var_dump(parse_ini_string("[inner]\nx = 1", true)); return true; });
var_dump(parse_ini_string("[outer]\na = ARR27\nb = 3\n[second]\nc = 4", true));
restore_error_handler();
// syntax error warning from ini_error
set_error_handler(function($s,$m){ echo "handler: $m"; var_dump(parse_ini_string("n = 9")); return true; });
var_dump(parse_ini_string("= bad\nb = 3"));

class W {
    public $context;
    private $done = false;
    public function stream_open($path, $mode, $options, &$opened_path) {
        var_dump(parse_ini_string("[sec]\nb = 2", true));
        return true;
    }
    public function stream_read($count) {
        if ($this->done) return "";
        $this->done = true;
        return "a = 1\n";
    }
    public function stream_eof() { return true; }
    public function stream_stat() { return []; }
    public function stream_set_option($o, $a, $b) { return false; }
}
restore_error_handler();
stream_wrapper_register('ww27', W::class);
var_dump(parse_ini_file('ww27://x', true));
?>
--EXPECT--
array(2) {
  ["x"]=>
  string(1) "1"
  ["y"]=>
  string(1) "2"
}
array(2) {
  ["a"]=>
  string(5) "Array"
  ["b"]=>
  string(1) "3"
}
array(1) {
  ["inner"]=>
  array(1) {
    ["x"]=>
    string(1) "1"
  }
}
array(2) {
  ["outer"]=>
  array(2) {
    ["a"]=>
    string(5) "Array"
    ["b"]=>
    string(1) "3"
  }
  ["second"]=>
  array(1) {
    ["c"]=>
    string(1) "4"
  }
}
handler: syntax error, unexpected '=' in Unknown on line 1
array(1) {
  ["n"]=>
  string(1) "9"
}
bool(false)
array(1) {
  ["sec"]=>
  array(1) {
    ["b"]=>
    string(1) "2"
  }
}
array(1) {
  ["a"]=>
  string(1) "1"
}
