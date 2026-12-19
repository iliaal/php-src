--TEST--
imagefilter() pixelate with a block far larger than the image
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
$im = imagecreatetruecolor(2, 2);
imagefill($im, 0, 0, imagecolorallocate($im, 10, 20, 30));
imagesetpixel($im, 1, 1, imagecolorallocate($im, 110, 120, 130));
var_dump(imagefilter($im, IMG_FILTER_PIXELATE, 100000, true));
printf("average: %06x\n", imagecolorat($im, 0, 0));
printf("average corner: %06x\n", imagecolorat($im, 1, 1));

$im = imagecreatetruecolor(1, 4);
imagefill($im, 0, 0, imagecolorallocate($im, 0, 0, 0));
imagesetpixel($im, 0, 3, imagecolorallocate($im, 200, 200, 200));
var_dump(imagefilter($im, IMG_FILTER_PIXELATE, PHP_INT_MAX > 2147483647 ? 2147483647 : PHP_INT_MAX, true));
printf("thin image: %06x\n", imagecolorat($im, 0, 3));

$im = imagecreatetruecolor(4, 4);
imagefill($im, 0, 0, imagecolorallocate($im, 10, 10, 10));
imagesetpixel($im, 3, 3, imagecolorallocate($im, 250, 250, 250));
imagesetclip($im, 0, 0, 1, 1);
var_dump(imagefilter($im, IMG_FILTER_PIXELATE, 100000, true));
printf("clipped average ignores outside: %06x\n", imagecolorat($im, 0, 0));
?>
--EXPECT--
bool(true)
average: 232d37
average corner: 232d37
bool(true)
thin image: 323232
bool(true)
clipped average ignores outside: 0a0a0a
