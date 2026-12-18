--TEST--
zlib parses Accept-Encoding tokens and q-values (gzip;q=0, deflate;q=0.000)
--EXTENSIONS--
zlib
--ENV--
HTTP_ACCEPT_ENCODING=gzip;q=0, deflate;q=0.000
--FILE--
<?php
ini_set('zlib.output_compression', 'On');
$type = zlib_get_coding_type();
ini_set('zlib.output_compression', 'Off');
var_dump($type);
?>
--EXPECT--
bool(false)
