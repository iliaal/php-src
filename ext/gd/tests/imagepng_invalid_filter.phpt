--TEST--
imagepng() returns false for an unknown filter with bundled GD
--EXTENSIONS--
gd
--SKIPIF--
<?php
$support = gd_info();
if (empty($support['PNG Support']) || !str_starts_with($support['GD Version'], 'bundled')) {
    die('skip bundled GD with PNG support required');
}
?>
--FILE--
<?php
$file = __DIR__ . '/imagepng_invalid_filter.png';
$image = imagecreatetruecolor(4, 4);
var_dump(imagepng($image, $file, -1, 1));
var_dump(filesize($file));
var_dump(imagepng($image, $file, -1, PNG_FILTER_SUB));
var_dump(str_starts_with(file_get_contents($file), "\x89PNG\r\n\x1a\n"));
?>
--CLEAN--
<?php
@unlink(__DIR__ . '/imagepng_invalid_filter.png');
?>
--EXPECTF--
Warning: imagepng(): gd-png error: invalid filter mask
 in %s on line %d
bool(false)
int(0)
bool(true)
bool(true)
