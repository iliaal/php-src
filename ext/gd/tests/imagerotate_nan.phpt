--TEST--
imagerotate() must reject a NaN angle
--EXTENSIONS--
gd
--FILE--
<?php
$im = imagecreatetruecolor(10, 10);
foreach ([IMG_NEAREST_NEIGHBOUR, IMG_BILINEAR_FIXED, IMG_BICUBIC_FIXED, IMG_BELL] as $method) {
    imagesetinterpolation($im, $method);
    try {
        imagerotate($im, NAN, 0);
        echo "no error\n";
    } catch (Throwable $e) {
        echo $e::class, ': ', $e->getMessage(), "\n";
    }
}
$rotated = imagerotate($im, 45, 0);
echo "rotated: ", $rotated::class, "\n";
?>
--EXPECT--
ValueError: imagerotate(): Argument #2 ($angle) must be between -21474836 and 21474836
ValueError: imagerotate(): Argument #2 ($angle) must be between -21474836 and 21474836
ValueError: imagerotate(): Argument #2 ($angle) must be between -21474836 and 21474836
ValueError: imagerotate(): Argument #2 ($angle) must be between -21474836 and 21474836
rotated: GdImage
