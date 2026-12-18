--TEST--
imagegif() rejects dimensions that do not fit the GIF header
--EXTENSIONS--
gd
--FILE--
<?php
$file = __DIR__ . "/imagegif_dimensions_too_large.gif";
file_put_contents($file, "original");
foreach ([[65536, 1], [1, 65536]] as [$width, $height]) {
    $im = imagecreate($width, $height);
    imagecolorallocate($im, 0, 0, 0);
    echo "{$width}x{$height}: ";
    var_dump(imagegif($im, $file));
}
echo "target: ", file_get_contents($file), "\n";

$im = imagecreate(65535, 1);
imagecolorallocate($im, 0, 0, 0);
echo "65535x1: ";
var_dump(imagegif($im, $file));
echo "header width: ", unpack("v", substr(file_get_contents($file), 6, 2))[1], "\n";
?>
--CLEAN--
<?php
@unlink(__DIR__ . "/imagegif_dimensions_too_large.gif");
?>
--EXPECTF--
65536x1: 
Warning: imagegif(): Image dimensions must not exceed 65535x65535 in %s on line %d
bool(false)
1x65536: 
Warning: imagegif(): Image dimensions must not exceed 65535x65535 in %s on line %d
bool(false)
target: original
65535x1: bool(true)
header width: 65535
