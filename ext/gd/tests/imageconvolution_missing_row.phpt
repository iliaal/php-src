--TEST--
imageconvolution() rejects a missing or non-array matrix row
--EXTENSIONS--
gd
--FILE--
<?php
$im = imagecreatetruecolor(3, 3);
foreach ([
    [0 => [0,0,0], 1 => [0,1,0], 3 => [0,0,0]],
    [[0,0,0], "x", [0,0,0]],
    [[0,0,0], [0,1,0], [0,0]],
] as $matrix) {
    try {
        imageconvolution($im, $matrix, 1, 0);
        echo "no error\n";
    } catch (ValueError $e) {
        echo $e::class, ': ', $e->getMessage(), PHP_EOL;
    }
}
var_dump(imageconvolution($im, [[0,0,0],[0,1,0],[0,0,0]], 1, 0));
?>
--EXPECT--
ValueError: imageconvolution(): Argument #2 ($matrix) must be a 3x3 array, matrix[2] cannot be found or is not an array
ValueError: imageconvolution(): Argument #2 ($matrix) must be a 3x3 array, matrix[1] cannot be found or is not an array
ValueError: imageconvolution(): Argument #2 ($matrix) must be a 3x3 array, matrix[2] only has 2 elements
bool(true)
