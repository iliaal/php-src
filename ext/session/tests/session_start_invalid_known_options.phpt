--TEST--
session_start() rejects invalid known options before changing settings
--EXTENSIONS--
session
--INI--
session.cookie_samesite=Lax
session.gc_maxlifetime=1440
session.use_strict_mode=0
--FILE--
<?php
ob_start();
ini_set('session.save_path', __DIR__);
session_id('ses11options');

$gc = 1234;
$httponly = true;
echo "referenced options: ";
var_dump(session_start(['gc_maxlifetime' => &$gc, 'cookie_httponly' => &$httponly]));
echo "gc_maxlifetime: ", ini_get('session.gc_maxlifetime'), "\n";
session_write_close();
ini_set('session.gc_maxlifetime', '1440');

echo "invalid known option: ";
var_dump(session_start(['gc_maxlifetime' => 11, 'cookie_samesite' => 'Strictt']));
echo "status: ", session_status(), " gc_maxlifetime: ", ini_get('session.gc_maxlifetime'),
    " cookie_samesite: ", ini_get('session.cookie_samesite'), "\n";

echo "two invalid options: ";
var_dump(session_start(['gc_maxlifetime' => 11, 'gc_probability' => -1, 'gc_divisor' => 0]));
echo "status: ", session_status(), " gc_maxlifetime: ", ini_get('session.gc_maxlifetime'), "\n";

try {
    session_start(['gc_maxlifetime' => 11, 'serialize_handler' => []]);
} catch (Throwable $e) {
    echo $e::class, ': ', $e->getMessage(), "\n";
}
echo "after type error: ", session_status(), " gc_maxlifetime: ", ini_get('session.gc_maxlifetime'), "\n";

echo "perdir option: ";
var_dump(session_start(['gc_maxlifetime' => 11, 'upload_progress.enabled' => 1]));
echo "status: ", session_status(), " gc_maxlifetime: ", ini_get('session.gc_maxlifetime'), "\n";

echo "unknown option: ";
var_dump(session_start(['gc_maxlifetime' => 1234, 'bogus' => 1]));
echo "status: ", session_status(), " gc_maxlifetime: ", ini_get('session.gc_maxlifetime'), "\n";
session_write_close();

$invalid = [
    'save_handler' => 'bogus',
    'serialize_handler' => 'bogus',
    'save_path' => "a\0b",
    'name' => '123',
    'cookie_lifetime' => -1,
    'cookie_path' => 'a;b',
    'cookie_domain' => 'a b',
    'cache_limiter' => "a\0b",
    'referer_check' => "a\0b",
    'sid_length' => 21,
    'sid_bits_per_character' => 3,
    'auto_start' => 1,
];
ini_set('session.gc_maxlifetime', '1440');
foreach ($invalid as $key => $value) {
    echo $key, ': ';
    var_dump(@session_start(['gc_maxlifetime' => 11, $key => $value]));
    echo 'status: ', session_status(), ' gc_maxlifetime: ', ini_get('session.gc_maxlifetime'), "\n";
}

ob_end_flush();
?>
--CLEAN--
<?php
@unlink(__DIR__ . '/sess_ses11options');
?>
--EXPECTF--
referenced options: bool(true)
gc_maxlifetime: 1234
invalid known option: 
Warning: session_start(): session.cookie_samesite must be "Strict", "Lax", "None", or "" in %s on line %d

Warning: session_start(): Setting option "cookie_samesite" failed in %s on line %d
bool(false)
status: 1 gc_maxlifetime: 1440 cookie_samesite: Lax
two invalid options: 
Warning: session_start(): session.gc_probability must be greater than or equal to 0 in %s on line %d

Warning: session_start(): Setting option "gc_probability" failed in %s on line %d

Warning: session_start(): session.gc_divisor must be greater than 0 in %s on line %d

Warning: session_start(): Setting option "gc_divisor" failed in %s on line %d
bool(false)
status: 1 gc_maxlifetime: 1440
TypeError: session_start(): Option "serialize_handler" must be of type string|int|bool, array given
after type error: 1 gc_maxlifetime: 1440
perdir option: 
Warning: session_start(): Setting option "upload_progress.enabled" failed in %s on line %d
bool(false)
status: 1 gc_maxlifetime: 1440
unknown option: 
Warning: session_start(): Setting option "bogus" failed in %s on line %d
bool(true)
status: 2 gc_maxlifetime: 1234
save_handler: bool(false)
status: 1 gc_maxlifetime: 1440
serialize_handler: bool(false)
status: 1 gc_maxlifetime: 1440
save_path: bool(false)
status: 1 gc_maxlifetime: 1440
name: bool(false)
status: 1 gc_maxlifetime: 1440
cookie_lifetime: bool(false)
status: 1 gc_maxlifetime: 1440
cookie_path: bool(false)
status: 1 gc_maxlifetime: 1440
cookie_domain: bool(false)
status: 1 gc_maxlifetime: 1440
cache_limiter: bool(false)
status: 1 gc_maxlifetime: 1440
referer_check: bool(false)
status: 1 gc_maxlifetime: 1440
sid_length: bool(false)
status: 1 gc_maxlifetime: 1440
sid_bits_per_character: bool(false)
status: 1 gc_maxlifetime: 1440
auto_start: bool(false)
status: 1 gc_maxlifetime: 1440
