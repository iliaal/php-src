--TEST--
request_parse_body() throws when a urlencoded body exceeds post_max_size
--ENV--
REQUEST_METHOD=PUT
--POST_RAW--
Content-Type: application/x-www-form-urlencoded
a=1234567890
--FILE--
<?php
foreach ([['post_max_size' => 5], null, ['post_max_size' => 5]] as $options) {
    try {
        var_dump(request_parse_body($options)[0]);
    } catch (Throwable $e) {
        echo $e::class, ': ', $e->getMessage(), "\n";
    }
}
?>
--EXPECT--
RequestParseBodyException: POST Content-Length of 12 bytes exceeds the limit of 5 bytes
array(1) {
  ["a"]=>
  string(10) "1234567890"
}
RequestParseBodyException: POST Content-Length of 12 bytes exceeds the limit of 5 bytes
