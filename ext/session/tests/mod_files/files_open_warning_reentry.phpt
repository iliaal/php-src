--TEST--
Files session handler does not reuse another session file after an open warning
--EXTENSIONS--
session
--SKIPIF--
<?php include __DIR__ . '/../skipif.inc'; ?>
--INI--
session.gc_probability=0
session.use_strict_mode=0
--FILE--
<?php
$base = __DIR__ . '/files_open_warning_reentry';
@mkdir($base);
file_put_contents("$base/sess_victimid123", 'VICTIM-DATA');
file_put_contents("$base/sess_ownid123", 'own|s:1:"x";');
session_save_path($base);

class Handler extends SessionHandler {}
$handler = new Handler;
session_set_save_handler($handler, true);
session_id('ownid123');
session_start();

set_error_handler(function ($severity, $message) use ($handler) {
    if (str_contains($message, 'illegal characters')) {
        $handler->read('victimid123');
    }
    return true;
});
echo "invalid read: ";
var_dump($handler->read('../bad'));
echo "invalid write: ";
var_dump($handler->write('../bad', 'PWNED'));
restore_error_handler();

set_error_handler(function ($severity, $message) {
    if (str_contains($message, 'illegal characters')) {
        session_abort();
    }
    return true;
});
echo "read after abort in handler: ";
var_dump($handler->read('../bad'));
restore_error_handler();
echo "session still active: ";
var_dump(session_status() === PHP_SESSION_ACTIVE);
echo "victim data: ";
var_dump(file_get_contents("$base/sess_victimid123"));
?>
--CLEAN--
<?php
$base = __DIR__ . '/files_open_warning_reentry';
foreach (glob("$base/sess_*") ?: [] as $file) {
    unlink($file);
}
@rmdir($base);
?>
--EXPECT--
invalid read: bool(false)
invalid write: bool(false)
read after abort in handler: bool(false)
session still active: bool(false)
victim data: string(11) "VICTIM-DATA"
