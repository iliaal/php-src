--TEST--
imagetruecolortopalette() does not keep alpha from an earlier palette
--EXTENSIONS--
gd
--SKIPIF--
<?php
if (!GD_BUNDLED) {
    die("skip test requires bundled GD");
}
?>
--FILE--
<?php
$im = imagecreate(4, 4);
$blue = imagecolorallocatealpha($im, 0, 0, 255, 60);
imagefill($im, 0, 0, $blue);
imagepalettetotruecolor($im);
imagefill($im, 0, 0, imagecolorallocate($im, 255, 0, 0));
imagetruecolortopalette($im, false, 256);
$c = imagecolorsforindex($im, imagecolorat($im, 0, 0));
echo "alpha: ", $c['alpha'], "\n";
echo "red is dominant: ";
var_dump($c['red'] > $c['green'] && $c['red'] > $c['blue']);
?>
--EXPECT--
alpha: 0
red is dominant: bool(true)
