--TEST--
imagettftext() with JIS conversion handles input longer than the conversion buffer
--EXTENSIONS--
gd
--SKIPIF--
<?php
if (!function_exists('imagettftext')) die('skip imagettftext() not available');
if (!gd_info()['JIS-mapped Japanese Font Support']) die('skip requires --enable-gd-jis-conv');
?>
--FILE--
<?php
$font = __DIR__ . '/Tuffy.ttf';
$im = imagecreatetruecolor(100, 100);
$text = "\x81\x40" . str_repeat("\xA1", 6000);
var_dump(count(imagettftext($im, 12, 0, 0, 20, 0xFFFFFF, $font, $text)));
$text = "\xF0\x8E\x41";
var_dump(count(imagettftext($im, 12, 0, 0, 20, 0xFFFFFF, $font, $text)));
?>
--EXPECTF--
%Aint(8)
%Aint(8)
