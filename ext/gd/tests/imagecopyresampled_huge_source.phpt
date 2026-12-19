--TEST--
imagecopyresampled() with a source rectangle far larger than the image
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
$src = imagecreatetruecolor(1, 1);
imagefill($src, 0, 0, imagecolorallocate($src, 200, 100, 50));
foreach ([[16777218, 1], [1, 16777218], [2000000000, 2000000000]] as [$w, $h]) {
    $dst = imagecreatetruecolor(1, 1);
    var_dump(imagecopyresampled($dst, $src, 0, 0, 0, 0, 1, 1, $w, $h));
    printf("pixel: %06x\n", imagecolorat($dst, 0, 0));
}

$src = imagecreatetruecolor(2, 2);
imagefill($src, 0, 0, imagecolorallocate($src, 200, 0, 0));
imagesetpixel($src, 1, 1, imagecolorallocate($src, 0, 0, 200));
$dst = imagecreatetruecolor(2, 2);
imagecopyresampled($dst, $src, 0, 0, -1, -1, 2, 2, 4, 4);
printf("partly outside: %06x %06x %06x %06x\n",
    imagecolorat($dst, 0, 0), imagecolorat($dst, 1, 0),
    imagecolorat($dst, 0, 1), imagecolorat($dst, 1, 1));
$s = imagecreate(2, 2);
imagecolorallocate($s, 255, 0, 0);
imagefill($s, 0, 0, imagecolorallocatealpha($s, 0, 0, 0, 127));
$d = imagecreatetruecolor(7, 7);
imagealphablending($d, false);
imagecopyresampled($d, $s, 0, 0, 0, 0, 7, 7, 2, 2);
printf("fully in bounds keeps no palette zero: %08x\n", imagecolorat($d, 3, 5));
?>
--EXPECT--
bool(true)
pixel: 000000
bool(true)
pixel: 000000
bool(true)
pixel: 000000
partly outside: 320000 320000 320000 000032
fully in bounds keeps no palette zero: 7f000000
