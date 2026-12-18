--TEST--
Rejected image output calls do not truncate the target file
--EXTENSIONS--
gd
--FILE--
<?php
$im = imagecreatetruecolor(4, 4);
$file = __DIR__ . "/image_output_invalid_quality_truncation.out";
$calls = [];
if (function_exists("imagepng")) {
    $calls["imagepng"] = fn() => imagepng($im, $file, 10);
}
if (function_exists("imagewebp")) {
    $calls["imagewebp"] = fn() => imagewebp($im, $file, -2);
}
if (function_exists("imageavif")) {
    $calls["imageavif quality"] = fn() => imageavif($im, $file, 101);
    $calls["imageavif speed"] = fn() => imageavif($im, $file, 50, 11);
}
if (function_exists("imagejpeg")) {
    $calls["imagejpeg"] = fn() => imagejpeg($im, $file, 101);
}
$preserved = $calls !== [];
foreach ($calls as $name => $call) {
    file_put_contents($file, "original");
    try {
        $call();
        echo "$name: no exception\n";
        $preserved = false;
    } catch (ValueError $e) {
        if (file_get_contents($file) !== "original") {
            echo "$name: target truncated\n";
            $preserved = false;
        }
    }
}
echo "all rejected calls preserved the target: ";
var_dump($preserved);
?>
--CLEAN--
<?php
@unlink(__DIR__ . "/image_output_invalid_quality_truncation.out");
?>
--EXPECT--
all rejected calls preserved the target: bool(true)
