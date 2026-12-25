--TEST--
invalid session.save_path should not cause a segfault
--EXTENSIONS--
session
--INI--
session.save_path="123;:/really\\completely:::/invalid;;,23123;213"
session.use_cookies=0
session.cache_limiter=
--FILE--
<?php
error_reporting(E_ALL);

session_start();
$HTTP_SESSION_VARS["test"] = 1;
session_write_close();
print "I live\n";
?>
--EXPECTF--
Warning: The second parameter in session.save_path is invalid in %s on line %d

Warning: session_start(): Failed to initialize storage module: files (path: 123;:/really%scompletely:::/invalid;;,23123;213) in %s on line 4
I live
