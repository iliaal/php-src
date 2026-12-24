--TEST--
session_set_cookie_params() changes nothing when a value is invalid
--EXTENSIONS--
session
--FILE--
<?php
ob_start();
var_dump(session_get_cookie_params());
var_dump(session_set_cookie_params([
    'lifetime' => 3600,
    'path' => '/app',
    'domain' => 'example.com',
    'secure' => true,
    'partitioned' => true,
    'httponly' => false,
    'samesite' => 'Bogus',
]));
var_dump(session_get_cookie_params());
var_dump(session_set_cookie_params(['lifetime' => 3600, 'path' => '/bad;path']));
var_dump(session_get_cookie_params());
var_dump(session_set_cookie_params(['path' => '/app', 'domain' => "bad\0domain"]));
var_dump(session_set_cookie_params(-1, '/app'));
var_dump(session_get_cookie_params());
var_dump(session_set_cookie_params([
    'path' => '/' . str_repeat('a', 60),
    'PATH' => '/' . str_repeat('b', 60),
    'samesite' => 'Lax',
    'SAMESITE' => 'Strict',
    'lifetime' => '60',
    'LIFETIME' => '120',
    'domain' => str_repeat('a', 60),
    'DOMAIN' => 'example.com',
]));
var_dump(session_get_cookie_params());
?>
--EXPECTF--
array(7) {
  ["lifetime"]=>
  int(0)
  ["path"]=>
  string(1) "/"
  ["domain"]=>
  string(0) ""
  ["secure"]=>
  bool(false)
  ["partitioned"]=>
  bool(false)
  ["httponly"]=>
  bool(true)
  ["samesite"]=>
  string(3) "Lax"
}

Warning: session_set_cookie_params(): session.cookie_samesite must be "Strict", "Lax", "None", or "" in %s on line %d
bool(false)
array(7) {
  ["lifetime"]=>
  int(0)
  ["path"]=>
  string(1) "/"
  ["domain"]=>
  string(0) ""
  ["secure"]=>
  bool(false)
  ["partitioned"]=>
  bool(false)
  ["httponly"]=>
  bool(true)
  ["samesite"]=>
  string(3) "Lax"
}

Warning: session_set_cookie_params(): "session.cookie_path" must not contain any of the following characters ";\r\n" in %s on line %d
bool(false)
array(7) {
  ["lifetime"]=>
  int(0)
  ["path"]=>
  string(1) "/"
  ["domain"]=>
  string(0) ""
  ["secure"]=>
  bool(false)
  ["partitioned"]=>
  bool(false)
  ["httponly"]=>
  bool(true)
  ["samesite"]=>
  string(3) "Lax"
}

Warning: session_set_cookie_params(): "session.cookie_domain" must not contain null bytes in %s on line %d
bool(false)

Warning: session_set_cookie_params(): session.cookie_lifetime must be between 0 and %d in %s on line %d
bool(false)
array(7) {
  ["lifetime"]=>
  int(0)
  ["path"]=>
  string(1) "/"
  ["domain"]=>
  string(0) ""
  ["secure"]=>
  bool(false)
  ["partitioned"]=>
  bool(false)
  ["httponly"]=>
  bool(true)
  ["samesite"]=>
  string(3) "Lax"
}
bool(true)
array(7) {
  ["lifetime"]=>
  int(120)
  ["path"]=>
  string(61) "/bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb"
  ["domain"]=>
  string(11) "example.com"
  ["secure"]=>
  bool(false)
  ["partitioned"]=>
  bool(false)
  ["httponly"]=>
  bool(true)
  ["samesite"]=>
  string(6) "Strict"
}
