--TEST--
MAX_FILE_SIZE beyond max_input_vars does not limit the upload
--EXTENSIONS--
session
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
--POST_RAW--
Content-Type: multipart/form-data; boundary=---------------------------20896060251896012921717172737
-----------------------------20896060251896012921717172737
Content-Disposition: form-data; name="a"

1
-----------------------------20896060251896012921717172737
Content-Disposition: form-data; name="b"

2
-----------------------------20896060251896012921717172737
Content-Disposition: form-data; name="MAX_FILE_SIZE"

1
-----------------------------20896060251896012921717172737
Content-Disposition: form-data; name="file1"; filename="file1.txt"

hello
-----------------------------20896060251896012921717172737--
--FILE--
<?php
echo "post keys: "; var_dump(array_keys($_POST));
echo "upload error: "; var_dump($_FILES['file1']['error']);
echo "upload size: "; var_dump($_FILES['file1']['size']);
?>
--EXPECT--
post keys: array(2) {
  [0]=>
  string(1) "a"
  [1]=>
  string(1) "b"
}
upload error: int(0)
upload size: int(5)
