--TEST--
session_decode() canonicalizes numeric string keys
--EXTENSIONS--
session
--SKIPIF--
<?php include('skipif.inc'); ?>
--INI--
session.use_cookies=0
session.use_strict_mode=0
session.cache_limiter=
session.serialize_handler=php
session.save_handler=files
--FILE--
<?php
session_id('session-decode-numeric-key');
session_start();
var_dump(session_decode('123|i:7;01|i:8;name|i:1;'));
var_dump($_SESSION);
echo "numeric key: ";
var_dump($_SESSION[123] ?? null);
var_dump(session_encode());
session_destroy();
?>
--EXPECTF--
bool(true)
array(3) {
  [123]=>
  int(7)
  ["01"]=>
  int(8)
  ["name"]=>
  int(1)
}
numeric key: int(7)

Warning: session_encode(): Skipping numeric key 123 in %s on line %d
string(16) "01|i:8;name|i:1;"
