--TEST--
imagefilltoborder() with a partial clip and with a very tall image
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
$im = imagecreatetruecolor(10, 10);
$white = imagecolorallocate($im, 255, 255, 255);
$red = imagecolorallocate($im, 255, 0, 0);
$blue = imagecolorallocate($im, 0, 0, 255);
imagefill($im, 0, 0, $white);
imagesetclip($im, 0, 5, 9, 5);
var_dump(imagefilltoborder($im, 5, 5, $red, $blue));
imagesetclip($im, 0, 0, 9, 9);
printf("clipped row: %06x above: %06x below: %06x\n",
    imagecolorat($im, 0, 5), imagecolorat($im, 5, 4), imagecolorat($im, 5, 6));

$im = imagecreatetruecolor(6, 6);
imagefill($im, 0, 0, $white);
imagerectangle($im, 1, 1, 4, 4, $red);
imagesetpixel($im, 2, 2, $blue);
imagefilltoborder($im, 2, 2, $red, $blue);
printf("enclosed from colour seed: %06x %06x outside: %06x\n",
    imagecolorat($im, 3, 3), imagecolorat($im, 2, 3), imagecolorat($im, 0, 0));

$im = imagecreatetruecolor(1, 200000);
imagefill($im, 0, 0, $white);
imagefilltoborder($im, 0, 0, $red, $blue);
printf("tall end: %06x\n", imagecolorat($im, 0, 199999));
?>
--EXPECT--
bool(true)
clipped row: 0000ff above: ffffff below: ffffff
enclosed from colour seed: 0000ff 0000ff outside: ffffff
tall end: 0000ff
