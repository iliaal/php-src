--TEST--
A MAX_FILE_SIZE field rejected by max_input_vars does not apply
--INI--
max_input_vars=1
upload_tmp_dir=.
--POST_RAW--
Content-Type: multipart/form-data; boundary=---------------------------84000087610663814162942123332
-----------------------------84000087610663814162942123332
Content-Disposition: form-data; name="a"

1
-----------------------------84000087610663814162942123332
Content-Disposition: form-data; name="MAX_FILE_SIZE"

1
-----------------------------84000087610663814162942123332
Content-Disposition: form-data; name="f"; filename="x.txt"

0123456789
-----------------------------84000087610663814162942123332--
--FILE--
<?php
var_dump($_POST);
echo "error=", $_FILES['f']['error'], " size=", $_FILES['f']['size'], "\n";
?>
--EXPECTF--
%AInput variables exceeded 1%A
array(1) {
  ["a"]=>
  string(1) "1"
}
error=0 size=10
