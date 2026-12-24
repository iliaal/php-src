--TEST--
imagerotate() with nearest neighbour keeps border pixels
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
foreach ([1, 2, 5] as $n) {
    $im = imagecreatetruecolor($n, $n);
    imagefill($im, 0, 0, imagecolorallocate($im, 255, 0, 0));
    imagesetinterpolation($im, IMG_NEAREST_NEIGHBOUR);
    $r = imagerotate($im, 10, 0);
    $c = 0;
    for ($y = 0; $y < imagesy($r); $y++) {
        for ($x = 0; $x < imagesx($r); $x++) {
            if (imagecolorat($r, $x, $y) == 0xff0000) {
                $c++;
            }
        }
    }
    echo "$n red pixels: ";
    var_dump($c);
}
?>
--EXPECT--
1 red pixels: int(1)
2 red pixels: int(4)
5 red pixels: int(25)
