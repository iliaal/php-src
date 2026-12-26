--TEST--
zlib parses Accept-Encoding tokens and q-values (xgzip, deflatex)
--EXTENSIONS--
zlib
--ENV--
HTTP_ACCEPT_ENCODING=xgzip, deflatex
--FILE--
<?php
ini_set('zlib.output_compression', 'On');
$type = zlib_get_coding_type();
ini_set('zlib.output_compression', 'Off');
var_dump($type);
?>
--EXPECT--
bool(false)
