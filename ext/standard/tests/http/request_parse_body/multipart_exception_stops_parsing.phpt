--TEST--
request_parse_body() stops parsing after a limit exception
--ENV--
REQUEST_METHOD=PUT
--INI--
upload_tmp_dir=rpb_exception_uploads
--POST_RAW--
Content-Type: multipart/form-data; boundary=---------------------------84000087610663814162942123332
-----------------------------84000087610663814162942123332
Content-Disposition: form-data; name="a"

1
-----------------------------84000087610663814162942123332
Content-Disposition: form-data; name="b"

2
-----------------------------84000087610663814162942123332
Content-Disposition: form-data; name="f"; filename="x.txt"

PAYLOAD
-----------------------------84000087610663814162942123332--
--FILE--
<?php
mkdir(__DIR__ . '/rpb_exception_uploads');
chdir(__DIR__);
try {
    request_parse_body(['max_input_vars' => 1]);
    echo "no exception\n";
} catch (Throwable $e) {
    echo $e::class, ': ', $e->getMessage(), "\n";
}
var_dump(scandir(__DIR__ . '/rpb_exception_uploads'));
?>
--CLEAN--
<?php
foreach (glob(__DIR__ . '/rpb_exception_uploads/*') as $f) unlink($f);
@rmdir(__DIR__ . '/rpb_exception_uploads');
?>
--EXPECT--
RequestParseBodyException: Input variables exceeded 1. To increase the limit change max_input_vars in php.ini.
array(2) {
  [0]=>
  string(1) "."
  [1]=>
  string(2) ".."
}
