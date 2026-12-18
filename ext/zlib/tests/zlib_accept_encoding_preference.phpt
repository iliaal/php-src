--TEST--
zlib parses Accept-Encoding tokens and q-values (gzip;q=0.1, deflate)
--EXTENSIONS--
zlib
--ENV--
HTTP_ACCEPT_ENCODING=gzip;q=0.1, deflate
--FILE--
<?php
ini_set('zlib.output_compression', 'On');
$type = zlib_get_coding_type();
ini_set('zlib.output_compression', 'Off');
var_dump($type);
?>
--EXPECT--
string(7) "deflate"
