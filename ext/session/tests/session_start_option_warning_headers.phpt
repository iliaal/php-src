--TEST--
session_start() option warnings do not stop later options from applying
--EXTENSIONS--
session
--INI--
session.use_cookies=0
session.cache_limiter=
session.use_strict_mode=0
--FILE--
<?php
session_id('ses11headers');
var_dump(session_start(['save_path' => __DIR__, 'bogus' => 1, 'gc_maxlifetime' => 11, 'cookie_samesite' => 'Strict']));
echo "status: ", session_status(), " gc_maxlifetime: ", ini_get('session.gc_maxlifetime'),
    " cookie_samesite: ", ini_get('session.cookie_samesite'), "\n";
session_write_close();
?>
--CLEAN--
<?php
@unlink(__DIR__ . '/sess_ses11headers');
?>
--EXPECTF--
Warning: session_start(): Setting option "bogus" failed in %s on line %d
bool(true)
status: 2 gc_maxlifetime: 11 cookie_samesite: Strict
