--TEST--
session_start() does not start a session after an option throws
--EXTENSIONS--
session
--SKIPIF--
<?php include('skipif.inc'); ?>
--INI--
session.use_cookies=0
session.cache_limiter=
session.gc_probability=0
session.upload_progress.enabled=1
session.save_path={TMP}
session.gc_maxlifetime=1440
--FILE--
<?php
session_id('aaaa10');
try {
    var_dump(session_start(['cookie_httponly' => true, 'gc_maxlifetime' => 99]));
} catch (Throwable $e) {
    echo $e::class, ": ", $e->getMessage(), "\n";
}
echo "status: ", session_status(), " gc: ", ini_get('session.gc_maxlifetime'), "\n";
echo "Done\n";
?>
--CLEAN--
<?php
@unlink(sys_get_temp_dir() . "/sess_aaaa10");
?>
--EXPECT--
Error: Session ini settings cannot be changed at runtime when session.upload_progress.enabled is On
status: 1 gc: 1440
Done
