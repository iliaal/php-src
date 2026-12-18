--TEST--
imagecreatefromxpm() reads the opened stream
--EXTENSIONS--
gd
--SKIPIF--
<?php
if (!function_exists("imagecreatefromxpm")) {
    die("skip xpm read support unavailable");
}
if (!GD_BUNDLED) {
    die("skip test requires bundled GD");
}
?>
--FILE--
<?php
$xpm = "/* XPM */\nstatic char *x[] = {\n\"2 1 1 1\",\n\"a c #FF0000\",\n\"aa\"};\n";
$file = __DIR__ . "/imagecreatefromxpm_stream.xpm";
file_put_contents($file, $xpm);
$im = imagecreatefromxpm($file);
echo "file: ", imagesx($im), "x", imagesy($im), "\n";

$im = imagecreatefromxpm("data://text/plain;base64," . base64_encode($xpm));
echo "data stream: ";
var_dump($im instanceof GdImage ? imagesx($im) . "x" . imagesy($im) : $im);

echo "invalid stream: ";
var_dump(@imagecreatefromxpm("data://text/plain,not-an-xpm"));
?>
--CLEAN--
<?php
@unlink(__DIR__ . "/imagecreatefromxpm_stream.xpm");
?>
--EXPECT--
file: 2x1
data stream: string(3) "2x1"
invalid stream: bool(false)
