--TEST--
imagecreatefromgd() clamps palette alpha to the GD range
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
$im = imagecreate(1, 1);
imagecolorallocatealpha($im, 10, 20, 30, 40);
$file = __DIR__ . '/imagecreatefromgd_alpha_range.gd';
imagegd($im, $file);
$data = file_get_contents($file);
$data[16] = "\xff";
file_put_contents($file, $data);
$loaded = imagecreatefromgd($file);
var_dump(imagecolorsforindex($loaded, 0));
imagepalettetotruecolor($loaded);
printf("truecolor pixel: %08x\n", imagecolorat($loaded, 0, 0));
?>
--CLEAN--
<?php
@unlink(__DIR__ . '/imagecreatefromgd_alpha_range.gd');
?>
--EXPECT--
array(4) {
  ["red"]=>
  int(10)
  ["green"]=>
  int(20)
  ["blue"]=>
  int(30)
  ["alpha"]=>
  int(127)
}
truecolor pixel: 7f0a141e
