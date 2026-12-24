--TEST--
imagefilter() colorize and scatter with extreme scalars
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
$im = imagecreatetruecolor(1, 1);
imagefill($im, 0, 0, imagecolorallocate($im, 255, 0, 10));
var_dump(imagefilter($im, IMG_FILTER_COLORIZE, 2147483647, -2147483648, 2147483647, 0));
printf("clamped: %08x\n", imagecolorat($im, 0, 0));
$im = imagecreatetruecolor(3, 1);
imagefill($im, 0, 0, imagecolorallocate($im, 1, 2, 3));
var_dump(imagefilter($im, IMG_FILTER_SCATTER, 2147483646, 2147483647));
printf("scatter outside: %06x\n", imagecolorat($im, 2, 0));
?>
--EXPECT--
bool(true)
clamped: 00ff00ff
bool(true)
scatter outside: 010203
