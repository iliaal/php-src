--TEST--
A recursive session_write_close() does not leave the session file locked
--EXTENSIONS--
session
--SKIPIF--
<?php
if (PHP_OS_FAMILY === 'Windows') {
    die('skip flock semantics differ on Windows');
}
?>
--INI--
session.gc_probability=0
session.use_cookies=0
session.cache_limiter=
session.save_handler=files
--FILE--
<?php
ob_start();
$path = __DIR__ . '/session_recursive_write_close_unlocks';
@mkdir($path);
session_save_path($path);
class H extends SessionHandler {
    private bool $armed = true;
    public function write(string $id, string $data): bool {
        if ($this->armed) {
            $this->armed = false;
            $result = parent::write($id, $data);
            var_dump(session_write_close());
            return $result;
        }
        return parent::write($id, $data);
    }
}
session_set_save_handler(new H);
session_id('locked32');
session_start();
$_SESSION['x'] = 1;
var_dump(session_write_close());
$file = fopen($path . '/sess_locked32', 'r');
echo "unlocked: ";
var_dump(flock($file, LOCK_EX | LOCK_NB));
fclose($file);
echo file_get_contents($path . '/sess_locked32'), "\n";
?>
--CLEAN--
<?php
$path = __DIR__ . '/session_recursive_write_close_unlocks';
@unlink($path . '/sess_locked32');
@rmdir($path);
?>
--EXPECTF--
Warning: session_write_close(): Cannot call session save handler in a recursive manner in %s on line %d
bool(false)
bool(true)
unlocked: bool(true)
x|i:1;
