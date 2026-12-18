--TEST--
Scale, rotate and affine do not convert a palette source in place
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
function source() {
    $im = imagecreate(4, 4);
    imagecolorallocate($im, 255, 0, 0);
    return $im;
}
foreach (["bicubic" => IMG_BICUBIC, "bell" => IMG_BELL, "bicubic fixed" => IMG_BICUBIC_FIXED] as $name => $method) {
    $src = source();
    $dst = imagescale($src, 8, 8, $method);
    echo "$name source truecolor: ";
    var_dump(imageistruecolor($src));
    echo "$name result: ", imagesx($dst), "x", imagesy($dst), "\n";
}
$src = source();
$dst = imagerotate($src, 10, 0);
echo "rotate source truecolor: ";
var_dump(imageistruecolor($src));
echo "rotate result is image: ";
var_dump($dst instanceof GdImage);
$src = source();
$dst = imageaffine($src, [1, 0, 0, 1, 0, 0]);
echo "affine source truecolor: ";
var_dump(imageistruecolor($src));
echo "affine result is image: ";
var_dump($dst instanceof GdImage);
echo "source colour: ", imagecolorat($src, 0, 0), "\n";
?>
--EXPECT--
bicubic source truecolor: bool(false)
bicubic result: 8x8
bell source truecolor: bool(false)
bell result: 8x8
bicubic fixed source truecolor: bool(false)
bicubic fixed result: 8x8
rotate source truecolor: bool(false)
rotate result is image: bool(true)
affine source truecolor: bool(false)
affine result is image: bool(true)
source colour: 0
