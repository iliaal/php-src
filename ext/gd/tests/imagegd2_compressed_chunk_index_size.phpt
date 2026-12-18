--TEST--
imagegd2() compressed chunk index is not allocated eight times too large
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
$im = imagecreate(6400000, 1);
imagecolorallocate($im, 0, 0, 0);
$file = __DIR__ . "/imagegd2_compressed_chunk_index_size.gd2";
ini_set("memory_limit", (string) (memory_get_usage() + 4 * 1024 * 1024));
echo "write: ";
var_dump(imagegd2($im, $file, 64, IMG_GD2_COMPRESSED));
ini_set("memory_limit", "128M");
echo "output is non-empty: ";
var_dump(filesize($file) > 0);
$small = imagecreate(100, 2);
imagecolorallocate($small, 0, 0, 0);
imagegd2($small, $file, 64, IMG_GD2_COMPRESSED);
$roundtrip = imagecreatefromgd2($file);
echo "roundtrip: ", imagesx($roundtrip), "x", imagesy($roundtrip), "\n";
?>
--CLEAN--
<?php
@unlink(__DIR__ . "/imagegd2_compressed_chunk_index_size.gd2");
?>
--EXPECT--
write: bool(true)
output is non-empty: bool(true)
roundtrip: 100x2
