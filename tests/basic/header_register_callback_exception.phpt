--TEST--
A throwing header callback does not send the headers or the triggering output
--CGI--
--FILE--
<?php
header('X-Secret: one');
header_register_callback(function () { throw new Exception("cb"); });
try {
    echo "main body\n";
} catch (Throwable $e) {
    $sent = headers_sent() ? "yes" : "no";
    header_remove('X-Secret');
    header('X-After: two');
    echo "caught: ", $e->getMessage(), " headers_sent=$sent\n";
}
?>
--EXPECTHEADERS--
X-After: two
--EXPECT--
caught: cb headers_sent=no
