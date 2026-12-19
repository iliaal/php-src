--TEST--
GIF, PNG, and JPEG encoding snapshots an image a stream wrapper converts
--EXTENSIONS--
gd
--SKIPIF--
<?php
if (!function_exists("imagepng") || !function_exists("imagejpeg")) {
    die("skip PNG and JPEG support required");
}
?>
--FILE--
<?php
class ConvertingWrapper {
    public $context;
    public static $image;
    public static $convert;
    public static $data;
    public static $converted;

    public function stream_open($path, $mode, $options, &$opened_path) {
        return true;
    }
    public function stream_write($data) {
        self::$data .= $data;
        if (!self::$converted && self::$convert) {
            self::$converted = true;
            (self::$convert)(self::$image);
        }
        return strlen($data);
    }
    public function stream_eof() {
        return true;
    }
    public function stream_close() {}
    public function stream_stat() {
        return [];
    }
}
stream_wrapper_register("converting", ConvertingWrapper::class);

function encode($image, $encoder, $convert = null) {
    ConvertingWrapper::$image = $image;
    ConvertingWrapper::$convert = $convert;
    ConvertingWrapper::$data = "";
    ConvertingWrapper::$converted = false;
    $stream = fopen("converting://image", "wb");
    $result = $encoder($image, $stream);
    fclose($stream);
    return [$result, ConvertingWrapper::$data, ConvertingWrapper::$converted];
}

function noise_truecolor($width, $height) {
    $image = imagecreatetruecolor($width, $height);
    mt_srand(12345);
    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            imagesetpixel($image, $x, $y, mt_rand(0, 0xffffff));
        }
    }
    return $image;
}

function noise_palette($width, $height) {
    $image = imagecreate($width, $height);
    for ($i = 0; $i < 256; $i++) {
        imagecolorallocate($image, $i, ($i * 37) % 256, ($i * 91) % 256);
    }
    mt_srand(12345);
    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            imagesetpixel($image, $x, $y, mt_rand(0, 255));
        }
    }
    return $image;
}

function check($label, $image, $encoder, $convert) {
    [, $control] = encode($image, $encoder);
    [$result, $data, $converted] = encode($image, $encoder, $convert);
    echo "$label: ";
    var_dump($result, $converted, $data === $control, imageistruecolor($image));
}

$image = imagecreate(64, 64);
$red = imagecolorallocate($image, 255, 0, 0);
$blue = imagecolorallocate($image, 0, 0, 255);
imagefilledrectangle($image, 10, 10, 50, 50, $blue);
imagecolortransparent($image, $red);
imagesetbrush($image, $image);
check("palette GIF", $image, fn($image, $stream) => imagegif($image, $stream),
    fn($image) => imagepalettetotruecolor($image));

$image = noise_truecolor(64, 64);
check("truecolor GIF", $image, fn($image, $stream) => imagegif($image, $stream),
    fn($image) => imagetruecolortopalette($image, false, 16));

$image = noise_truecolor(128, 128);
imagealphablending($image, false);
imagesavealpha($image, true);
check("truecolor PNG", $image, fn($image, $stream) => imagepng($image, $stream, 0),
    fn($image) => imagetruecolortopalette($image, false, 256));

$image = noise_palette(128, 128);
imagecolortransparent($image, 3);
check("palette PNG scale", $image, fn($image, $stream) => imagepng($image, $stream, 0),
    fn($image) => imagescale($image, 32, 32, IMG_BICUBIC));

$image = noise_truecolor(256, 256);
check("truecolor JPEG", $image, fn($image, $stream) => imagejpeg($image, $stream, 100),
    fn($image) => imagetruecolortopalette($image, false, 256));

$image = noise_palette(256, 256);
check("palette JPEG", $image, fn($image, $stream) => imagejpeg($image, $stream, 100),
    fn($image) => imagepalettetotruecolor($image));
?>
--EXPECT--
palette GIF: bool(true)
bool(true)
bool(true)
bool(true)
truecolor GIF: bool(true)
bool(true)
bool(true)
bool(false)
truecolor PNG: bool(true)
bool(true)
bool(true)
bool(false)
palette PNG scale: bool(true)
bool(true)
bool(true)
bool(true)
truecolor JPEG: bool(true)
bool(true)
bool(true)
bool(false)
palette JPEG: bool(true)
bool(true)
bool(true)
bool(true)
