--TEST--
imagepalettecopy() from an empty palette and with deallocated slots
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
$to = imagecreate(2, 2);
imagecolorallocate($to, 255, 0, 0);
imagepalettecopy($to, imagecreate(1, 1));
echo "empty source total: ";
var_dump(imagecolorstotal($to));
echo "empty source pixel: ";
var_dump(imagecolorat($to, 0, 0));

$from = imagecreate(1, 1);
imagecolorallocate($from, 0, 0, 0);
$c = imagecolorallocate($from, 10, 20, 30);
imagecolorallocate($from, 200, 0, 0);
imagecolordeallocate($from, $c);
$to = imagecreate(1, 1);
imagecolorallocate($to, 200, 0, 0);
imagepalettecopy($to, $from);
echo "reused slot: ";
var_dump(imagecolorallocate($to, 1, 2, 3));
?>
--EXPECT--
empty source total: int(1)
empty source pixel: int(0)
reused slot: int(1)
