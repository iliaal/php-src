--TEST--
session rfc1867: variables_order without G hides the query session id from upload progress
--EXTENSIONS--
session
--SKIPIF--
<?php include 'skipif.inc'; ?>
--INI--
display_startup_errors=0
variables_order=CP
session.use_strict_mode=0
session.use_only_cookies=0
session.upload_progress.enabled=1
session.upload_progress.cleanup=0
session.upload_progress.min_freq=0
session.gc_probability=0
--GET--
PHPSESSID=ser24get
--POST_RAW--
Content-Type: multipart/form-data; boundary=---------------------------20896060251896012921717172737
-----------------------------20896060251896012921717172737
Content-Disposition: form-data; name="PHP_SESSION_UPLOAD_PROGRESS"

key
-----------------------------20896060251896012921717172737
Content-Disposition: form-data; name="file1"; filename="file1.txt"

hello
-----------------------------20896060251896012921717172737--
--FILE--
<?php
session_id('ser24get');
session_start();
echo "get: "; var_dump($_GET);
echo "session: "; var_dump($_SESSION);
session_destroy();
?>
--EXPECT--
get: array(0) {
}
session: array(0) {
}
