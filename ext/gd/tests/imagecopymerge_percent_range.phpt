--TEST--
imagecopymerge() clamps out-of-range percentages and honours self-merge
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
$int_min = PHP_INT_SIZE === 8 ? -2147483648 : PHP_INT_MIN;
foreach ([100000, 2147483647, $int_min] as $pct) {
    $dst = imagecreate(2, 2);
    imagecolorallocate($dst, 0, 0, 255);
    $src = imagecreatetruecolor(2, 2);
    imagefill($src, 0, 0, imagecolorallocate($src, 255, 0, 0));
    imagecopymerge($dst, $src, 0, 0, 0, 0, 2, 2, $pct);
    $c = imagecolorsforindex($dst, imagecolorat($dst, 0, 0));
    echo "$pct: {$c['red']} {$c['green']} {$c['blue']}\n";
}
$dst = imagecreate(2, 2);
imagecolorallocate($dst, 0, 0, 255);
$src = imagecreatetruecolor(2, 2);
imagefill($src, 0, 0, imagecolorallocate($src, 255, 0, 0));
imagecopymergegray($dst, $src, 0, 0, 0, 0, 2, 2, 100000);
$c = imagecolorsforindex($dst, imagecolorat($dst, 0, 0));
echo "gray 100000: {$c['red']} {$c['green']} {$c['blue']}\n";

$im = imagecreatetruecolor(2, 1);
imagefill($im, 0, 0, imagecolorallocate($im, 0, 0, 255));
imagesetpixel($im, 1, 0, imagecolorallocate($im, 255, 0, 0));
imagecopymerge($im, $im, 0, 0, 1, 0, 1, 1, 0);
echo "self-merge 0: ", dechex(imagecolorat($im, 0, 0)), "\n";
imagecopymerge($im, $im, 0, 0, 1, 0, 1, 1, 100);
echo "self-merge 100: ", dechex(imagecolorat($im, 0, 0)), "\n";
$im = imagecreatetruecolor(1, 1);
imagesetpixel($im, 0, 0, 0x030303);
imagecopymerge($im, $im, 0, 0, 0, 0, 1, 1, 30);
echo "identical self-merge: ", dechex(imagecolorat($im, 0, 0)), "\n";
?>
--EXPECT--
100000: 255 0 0
2147483647: 255 0 0
-2147483648: 0 0 255
gray 100000: 255 0 0
self-merge 0: ff
self-merge 100: ff0000
identical self-merge: 30303
