--TEST--
session rfc1867: upload progress rejects a session id with dangerous characters
--EXTENSIONS--
session
--SKIPIF--
<?php include 'skipif.inc'; ?>
--INI--
error_reporting=E_ALL&~E_DEPRECATED
session.use_strict_mode=0
session.use_only_cookies=0
session.upload_progress.enabled=1
session.upload_progress.cleanup=0
session.upload_progress.min_freq=0
session.gc_probability=0
--POST_RAW--
Content-Type: multipart/form-data; boundary=---------------------------20896060251896012921717172737
-----------------------------20896060251896012921717172737
Content-Disposition: form-data; name="PHPSESSID"

abc<def
-----------------------------20896060251896012921717172737
Content-Disposition: form-data; name="PHP_SESSION_UPLOAD_PROGRESS"

key
-----------------------------20896060251896012921717172737
Content-Disposition: form-data; name="file1"; filename="file1.txt"

hello
-----------------------------20896060251896012921717172737--
--FILE--
<?php
echo "status: ", session_status(), "\n";
echo "sid defined: "; var_dump(defined('SID') && SID !== '');
?>
--EXPECT--
status: 1
sid defined: bool(false)
