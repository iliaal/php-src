--TEST--
imageavif() returns false when nothing is written
--EXTENSIONS--
gd
--SKIPIF--
<?php
if (!function_exists("imageavif")) {
    die("skip avif support unavailable");
}
?>
--FILE--
<?php
class FailingWrapper {
    public $context;
    public function stream_open($path, $mode, $options, &$opened_path) { return true; }
    public function stream_write($data) { return 0; }
    public function stream_eof() { return true; }
    public function stream_stat() { return []; }
}
stream_wrapper_register("gd-failing", FailingWrapper::class);
$file = __DIR__ . "/imageavif_failure.avif";

$palette = imagecreate(16, 16);
imagecolorallocate($palette, 255, 0, 0);
echo "palette: ";
var_dump(@imageavif($palette, $file, 50, 10));

$im = imagecreatetruecolor(16, 16);
echo "failing stream: ";
var_dump(@imageavif($im, "gd-failing://x", 50, 10));
echo "valid: ";
var_dump(imageavif($im, $file, 50, 10));
echo "valid output is non-empty: ";
var_dump(filesize($file) > 0);
?>
--CLEAN--
<?php
@unlink(__DIR__ . "/imageavif_failure.avif");
?>
--EXPECT--
palette: bool(false)
failing stream: bool(false)
valid: bool(true)
valid output is non-empty: bool(true)
