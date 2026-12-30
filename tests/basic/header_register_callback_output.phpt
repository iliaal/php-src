--TEST--
Output from a header callback does not send the headers twice
--CGI--
--FILE--
<?php
header('X-Test: one');
header('Set-Cookie: sid=secret');
header_register_callback(function () { echo "callback body\n"; });
echo "main body\n";
?>
--EXPECTHEADERS--
X-Test: one
Set-Cookie: sid=secret
--EXPECT--
callback body
main body
