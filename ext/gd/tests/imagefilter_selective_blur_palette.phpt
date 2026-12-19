--TEST--
IMG_FILTER_SELECTIVE_BLUR on a palette image and centre alpha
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
$im = imagecreate(3, 3);
imagecolorallocate($im, 255, 0, 0);
imagefilter($im, IMG_FILTER_SELECTIVE_BLUR);
echo "uniform palette centre: ";
var_dump(imagecolorsforindex($im, imagecolorat($im, 1, 1)));

$im = imagecreatetruecolor(3, 3);
imagealphablending($im, false);
imagefill($im, 0, 0, imagecolorallocatealpha($im, 100, 100, 100, 10));
imagesetpixel($im, 2, 2, imagecolorallocatealpha($im, 100, 100, 100, 100));
imagealphablending($im, true);
imagefilter($im, IMG_FILTER_SELECTIVE_BLUR);
printf("centre keeps its alpha: %08x\n", imagecolorat($im, 1, 1));
$im = imagecreatetruecolor(9, 9);
imagefill($im, 0, 0, imagecolorallocate($im, 255, 0, 0));
imagecolortransparent($im, 0xff0000);
imagefilter($im, IMG_FILTER_SELECTIVE_BLUR);
printf("colour-keyed centre: %08x\n", imagecolorat($im, 4, 4));
?>
--EXPECT--
uniform palette centre: array(4) {
  ["red"]=>
  int(255)
  ["green"]=>
  int(0)
  ["blue"]=>
  int(0)
  ["alpha"]=>
  int(0)
}
centre keeps its alpha: 0a646464
colour-keyed centre: 00ff0000
