--TEST--
imageellipse() and imagefilledellipse() with a huge flat ellipse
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
foreach (['imageellipse', 'imagefilledellipse'] as $f) {
    $im = imagecreatetruecolor(11, 11);
    $f($im, 5, 5, 200000000, 1, imagecolorallocate($im, 255, 255, 255));
    $row = 0;
    $other = 0;
    for ($y = 0; $y < 11; $y++) {
        for ($x = 0; $x < 11; $x++) {
            if (imagecolorat($im, $x, $y)) {
                $y == 5 ? $row++ : $other++;
            }
        }
    }
    echo "$f row/other: $row/$other\n";
}
$im = imagecreatetruecolor(11, 11);
imageellipse($im, 5, 5, 1, 9, imagecolorallocate($im, 255, 255, 255));
printf("narrow centre: %06x\n", imagecolorat($im, 5, 5));
?>
--EXPECT--
imageellipse row/other: 11/0
imagefilledellipse row/other: 11/0
narrow centre: ffffff
