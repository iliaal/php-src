--TEST--
Invalid boolean INI values warn and keep their old interpretation
--FILE--
<?php
foreach (['on', 'OFF', 'none', '', '0', '2', '-1', '+1', ' 1 '] as $value) {
    ini_set('ignore_repeated_errors', $value);
    echo "valid ", var_export($value, true), "\n";
}
foreach (['ture', 'enabled', '1false', '0x1', '1.0', ' on'] as $value) {
    ini_set('ignore_repeated_errors', $value);
}
ini_set('zend.enable_gc', 'ture');
var_dump(ini_get('ignore_repeated_errors'));
?>
--EXPECTF--
valid 'on'
valid 'OFF'
valid 'none'
valid ''
valid '0'
valid '2'
valid '-1'
valid '+1'
valid ' 1 '

Warning: Invalid "ignore_repeated_errors" setting. Invalid boolean "ture": interpreting as "0" for backwards compatibility in %s on line %d

Warning: Invalid "ignore_repeated_errors" setting. Invalid boolean "enabled": interpreting as "0" for backwards compatibility in %s on line %d

Warning: Invalid "ignore_repeated_errors" setting. Invalid boolean "1false": interpreting as "1" for backwards compatibility in %s on line %d

Warning: Invalid "ignore_repeated_errors" setting. Invalid boolean "0x1": interpreting as "0" for backwards compatibility in %s on line %d

Warning: Invalid "ignore_repeated_errors" setting. Invalid boolean "1.0": interpreting as "1" for backwards compatibility in %s on line %d

Warning: Invalid "ignore_repeated_errors" setting. Invalid boolean " on": interpreting as "0" for backwards compatibility in %s on line %d

Warning: Invalid "zend.enable_gc" setting. Invalid boolean "ture": interpreting as "0" for backwards compatibility in %s on line %d
string(3) " on"
