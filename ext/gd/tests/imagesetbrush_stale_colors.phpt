--TEST--
Brush and tile colours allocated after imagesetbrush() or imagesettile()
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
$dst = imagecreate(5, 5);
imagecolorallocate($dst, 0, 0, 0);
$brush = imagecreate(1, 1);
imagecolorallocate($brush, 0, 0, 0);
imagesetbrush($dst, $brush);
$red = imagecolorallocate($brush, 255, 0, 0);
imagesetpixel($brush, 0, 0, $red);
imagesetpixel($dst, 2, 2, IMG_COLOR_BRUSHED);
echo "brush: ";
var_dump(imagecolorsforindex($dst, imagecolorat($dst, 2, 2))['red']);

$dst = imagecreate(5, 5);
imagecolorallocate($dst, 0, 0, 0);
$tile = imagecreate(1, 1);
imagecolorallocate($tile, 0, 0, 0);
imagesettile($dst, $tile);
$red = imagecolorallocate($tile, 255, 0, 0);
imagesetpixel($tile, 0, 0, $red);
imagesetpixel($dst, 2, 2, IMG_COLOR_TILED);
echo "tile: ";
var_dump(imagecolorsforindex($dst, imagecolorat($dst, 2, 2))['red']);
?>
--EXPECT--
brush: int(255)
tile: int(255)
