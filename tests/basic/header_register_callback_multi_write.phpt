--TEST--
A throwing header callback suppresses every write of the triggering operation
--CGI--
--INI--
output_buffering=0
--FILE--
<?php
header('X-Secret: one');
header_register_callback(function () { throw new Exception("cb"); });
try {
    var_dump([1, 2]);
} catch (Throwable $e) {
    $sent = headers_sent() ? "yes" : "no";
    header_remove('X-Secret');
    header('X-After: two');
    echo "caught headers_sent=$sent\n";
}
headers_sent($file, $line);
echo "output started on line $line\n";
?>
--EXPECTHEADERS--
X-After: two
--EXPECT--
caught headers_sent=no
output started on line 10
