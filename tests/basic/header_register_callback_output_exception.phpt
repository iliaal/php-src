--TEST--
A header callback that outputs and then throws drops the triggering output
--CGI--
--FILE--
<?php
header('X-Test: one');
header_register_callback(function () {
    echo "callback body\n";
    throw new Exception("cb");
});
try {
    echo "main body\n";
} catch (Throwable $e) {
    echo "caught: ", $e->getMessage(), " headers_sent=", headers_sent() ? "yes" : "no", "\n";
}
?>
--EXPECTHEADERS--
X-Test: one
--EXPECT--
callback body
caught: cb headers_sent=yes
