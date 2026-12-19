--TEST--
Cloning an image doesn't leak its brush or tile
--EXTENSIONS--
gd
--SKIPIF--
<?php
if (!GD_BUNDLED) {
    die('skip only for bundled GD');
}
?>
--INI--
memory_limit=-1
--FILE--
<?php
$im = imagecreatetruecolor(10, 10);
$brush = imagecreatetruecolor(2, 2);
imagefill($brush, 0, 0, imagecolorallocate($brush, 255, 0, 0));
imagesetbrush($im, $brush);
$scaled = imagescale($im, 10, 10);
imagesetpixel($scaled, 5, 5, IMG_COLOR_BRUSHED);
printf("brush still works: %06x\n", imagecolorat($scaled, 5, 5));
imagesetbrush($scaled, $brush);
unset($scaled);

$im = imagecreatetruecolor(10, 10);
imagesetbrush($im, imagecreatetruecolor(1000, 1000));
imagesettile($im, imagecreatetruecolor(1000, 1000));
$before = memory_get_usage();
for ($i = 0; $i < 20; $i++) {
    $scaled = imagescale($im, 10, 10);
    unset($scaled);
}
echo "bounded growth: ";
var_dump(memory_get_usage() - $before < 1024 * 1024);
?>
--EXPECT--
brush still works: ff0000
bounded growth: bool(true)
