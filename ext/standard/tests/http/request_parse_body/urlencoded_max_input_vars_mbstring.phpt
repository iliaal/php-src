--TEST--
request_parse_body() throws when a urlencoded body with mbstring translation exceeds max_input_vars
--EXTENSIONS--
mbstring
--INI--
mbstring.encoding_translation=1
--ENV--
REQUEST_METHOD=PUT
--POST_RAW--
Content-Type: application/x-www-form-urlencoded
a=1&b=2&c=3
--FILE--
<?php
try {
    var_dump(request_parse_body(['max_input_vars' => 1]));
} catch (Throwable $e) {
    echo $e::class, ': ', $e->getMessage(), "\n";
}
?>
--EXPECT--
RequestParseBodyException: Input variables exceeded 1. To increase the limit change max_input_vars in php.ini.
