--TEST--
Invalid boolean INI values warn at startup
--INI--
ignore_repeated_errors=ture
--FILE--
<?php
var_dump(ini_get('ignore_repeated_errors'));
?>
--EXPECTF--
Warning: Invalid "ignore_repeated_errors" setting. Invalid boolean "ture": interpreting as "0" for backwards compatibility in Unknown on line 0
string(4) "ture"
