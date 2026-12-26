--TEST--
zlib parses Accept-Encoding tokens and q-values (x-gzip)
--EXTENSIONS--
zlib
--ENV--
HTTP_ACCEPT_ENCODING=x-gzip
--FILE--
<?php
ini_set('zlib.output_compression', 'On');
$type = zlib_get_coding_type();
ini_set('zlib.output_compression', 'Off');
var_dump($type);
?>
--EXPECT--
string(4) "gzip"
