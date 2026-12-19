--TEST--
imagedashedline() stroke width on a shallow line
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
$im = imagecreatetruecolor(100, 100);
imagedashedline($im, 0, 50, 1000, 51, imagecolorallocate($im, 255, 255, 255));
$n = 0;
for ($y = 0; $y < 100; $y++) {
    for ($x = 0; $x < 100; $x++) {
        if (imagecolorat($im, $x, $y)) {
            $n++;
        }
    }
}
echo "pixels: ";
var_dump($n);
$im = imagecreatetruecolor(100, 100);
imagesetthickness($im, 3);
imagedashedline($im, 0, 10, 99, 20, imagecolorallocate($im, 255, 255, 255));
$n = 0;
for ($y = 0; $y < 100; $y++) {
    if (imagecolorat($im, 0, $y)) {
        $n++;
    }
}
echo "first column matches imageline: ";
var_dump($n);
?>
--EXPECT--
pixels: int(51)
first column matches imageline: int(3)
