--TEST--
Header callback output does not corrupt a chunked output buffer
--CGI--
--INI--
output_buffering=0
--FILE--
<?php
header_register_callback(function () { echo "cb\n"; });
ob_start(null, 4);
echo "ORIGINAL\n";
ob_end_flush();
?>
--EXPECT--
ORIGINAL
cb
