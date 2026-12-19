--TEST--
session rfc1867: a progress field at max_input_vars still writes the session
--EXTENSIONS--
session
filter
--SKIPIF--
<?php include 'skipif.inc'; ?>
--INI--
display_startup_errors=0
max_input_vars=2
session.use_strict_mode=0
session.use_only_cookies=0
session.upload_progress.enabled=1
session.upload_progress.cleanup=0
session.upload_progress.min_freq=0
session.gc_probability=0
--COOKIE--
PHPSESSID=ser25boundary
--POST_RAW--
Content-Type: multipart/form-data; boundary=---------------------------20896060251896012921717172737
-----------------------------20896060251896012921717172737
Content-Disposition: form-data; name="a"

1
-----------------------------20896060251896012921717172737
Content-Disposition: form-data; name="PHP_SESSION_UPLOAD_PROGRESS"

key
-----------------------------20896060251896012921717172737
Content-Disposition: form-data; name="file1"; filename="file1.txt"

hello
-----------------------------20896060251896012921717172737--
--FILE--
<?php
session_start();
echo "post keys: "; var_dump(array_keys($_POST));
echo "progress done: "; var_dump($_SESSION['upload_progress_key']['done'] ?? null);
echo "upload error: "; var_dump($_FILES['file1']['error']);
session_destroy();
?>
--EXPECT--
post keys: array(2) {
  [0]=>
  string(1) "a"
  [1]=>
  string(27) "PHP_SESSION_UPLOAD_PROGRESS"
}
progress done: bool(true)
upload error: int(0)
