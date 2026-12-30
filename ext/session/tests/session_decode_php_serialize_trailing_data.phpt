--TEST--
php_serialize session decoder rejects trailing data
--EXTENSIONS--
session
--INI--
session.use_cookies=0
session.cache_limiter=
session.serialize_handler=php_serialize
--FILE--
<?php
foreach (['a:1:{s:1:"x";i:42;}GARBAGE', 'a:1:{s:1:"x";i:42;}a:0:{}', 'a:1:{s:1:"x";i:42;}'] as $data) {
    echo "$data\n";
    session_start();
    var_dump(session_decode($data));
    var_dump($_SESSION);
    session_abort();
}
?>
--EXPECTF--
a:1:{s:1:"x";i:42;}GARBAGE

Warning: session_decode(): Failed to decode session object. Session has been destroyed in %s on line %d
bool(false)
array(0) {
}
a:1:{s:1:"x";i:42;}a:0:{}

Warning: session_decode(): Failed to decode session object. Session has been destroyed in %s on line %d
bool(false)
array(0) {
}
a:1:{s:1:"x";i:42;}
bool(true)
array(1) {
  ["x"]=>
  int(42)
}
