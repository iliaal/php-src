--TEST--
imagerectangle() with thickness and a huge span
--EXTENSIONS--
gd
--SKIPIF--
<?php
if (!GD_BUNDLED) {
    die('skip only for bundled GD');
}
?>
--FILE--
<?php
function count_pixels($im) {
    $n = 0;
    for ($y = 0; $y < imagesy($im); $y++) {
        for ($x = 0; $x < imagesx($im); $x++) {
            if (imagecolorat($im, $x, $y)) {
                $n++;
            }
        }
    }
    return $n;
}
$im = imagecreatetruecolor(10, 10);
imagesetthickness($im, 2);
imagerectangle($im, 0, 0, 200000000, 9, 0xffffff);
echo "huge: ";
var_dump(count_pixels($im));
$im = imagecreatetruecolor(10, 10);
imagesetthickness($im, 3);
imagerectangle($im, 2, 2, 7, 7, 0xffffff);
echo "ordinary: ";
var_dump(count_pixels($im));
?>
--EXPECT--
huge: int(36)
ordinary: int(64)
