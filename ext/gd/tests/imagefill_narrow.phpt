--TEST--
imagefill() fills the connected region of a narrow image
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
function rows($im) {
    for ($y = 0; $y < imagesy($im); $y++) {
        for ($x = 0; $x < imagesx($im); $x++) {
            echo match (imagecolorat($im, $x, $y)) { 0xff0000 => "R", 0x0000ff => "B", default => "." };
        }
        echo "\n";
    }
}
$im = imagecreatetruecolor(3, 3);
imagefill($im, 1, 1, 0xff0000);
echo "3x3 centre:\n";
rows($im);
$im = imagecreatetruecolor(3, 1);
imagefill($im, 2, 0, 0xff0000);
echo "3x1 right:\n";
rows($im);
$im = imagecreatetruecolor(3, 3);
for ($y = 0; $y < 3; $y++) {
    imagesetpixel($im, 1, $y, 0x0000ff);
}
imagefill($im, 2, 2, 0xff0000);
echo "barrier:\n";
rows($im);
$im = imagecreatetruecolor(1, 5);
imagesetpixel($im, 0, 2, 0x0000ff);
imagefill($im, 0, 4, 0xff0000);
echo "1x5 barrier:\n";
rows($im);
$im = imagecreatetruecolor(3, 3);
for ($x = 0; $x < 3; $x++) {
    imagesetpixel($im, $x, 1, 0x0000ff);
}
imagesetclip($im, 1, 0, 1, 2);
imagefill($im, 1, 2, 0xff0000);
imagesetclip($im, 0, 0, 2, 2);
echo "clip:\n";
rows($im);
$im = imagecreatetruecolor(3, 3);
imagesetclip($im, 1, 0, 1, 2);
imagefill($im, 0, 1, 0xff0000);
imagesetclip($im, 0, 0, 2, 2);
echo "seed outside clip:\n";
rows($im);
foreach ([false, true] as $tiled) {
    $im = imagecreatetruecolor(5, 3);
    for ($x = 0; $x < 5; $x++) {
        imagesetpixel($im, $x, 1, 0x0000ff);
    }
    $color = 0xff0000;
    if ($tiled) {
        $tile = imagecreatetruecolor(1, 1);
        imagesetpixel($tile, 0, 0, 0xff0000);
        imagesettile($im, $tile);
        $color = IMG_COLOR_TILED;
    }
    imagesetclip($im, 1, 0, 1, 2);
    imagefill($im, 1, 2, $color);
    imagesetclip($im, 0, 0, 4, 2);
    echo $tiled ? "tiled clip:\n" : "wide clip:\n";
    rows($im);
}
$tile = imagecreatetruecolor(1, 1);
imagesetpixel($tile, 0, 0, 0xff0000);
foreach ([[3, 1, 1, 0], [3, 3, 1, 1], [1, 3, 0, 1]] as [$w, $h, $sx, $sy]) {
    $im = imagecreatetruecolor($w, $h);
    imagesettile($im, $tile);
    imagefill($im, $sx, $sy, IMG_COLOR_TILED);
    echo "tiled {$w}x{$h}:\n";
    rows($im);
}
$im = imagecreatetruecolor(5, 59);
for ($y = 1; $y < 59; $y += 2) {
    for ($x = 1; $x < 5; $x += 2) {
        imagesetpixel($im, $x, $y, 0x0000ff);
    }
}
imagefill($im, 1, 0, 0xff0000);
$unfilled = 0;
for ($y = 0; $y < 59; $y++) {
    for ($x = 0; $x < 5; $x++) {
        $unfilled += imagecolorat($im, $x, $y) === 0;
    }
}
echo "comb unfilled: $unfilled\n";
$im = imagecreatetruecolor(5, 3);
imagesetpixel($im, 1, 1, 0x0000ff);
imagesetpixel($im, 3, 1, 0x0000ff);
imagesetstyle($im, [0]);
imagefill($im, 0, 0, IMG_COLOR_STYLED);
echo "styled same colour:\n";
rows($im);
$im = imagecreatetruecolor(3, 2);
imagesetstyle($im, [1, 2, 3, 4, 5, 6]);
imagefill($im, 0, 0, IMG_COLOR_STYLED);
echo "narrow styled order:\n";
for ($y = 0; $y < 2; $y++) {
    for ($x = 0; $x < 3; $x++) {
        echo imagecolorat($im, $x, $y);
    }
    echo "\n";
}
$im = imagecreatetruecolor(6, 2);
imagefilledrectangle($im, 0, 0, 5, 1, 4);
imagesetstyle($im, [1, 2, 3]);
imagefill($im, 0, 0, IMG_COLOR_STYLED);
echo "styled order:\n";
for ($y = 0; $y < 2; $y++) {
    for ($x = 0; $x < 6; $x++) {
        echo imagecolorat($im, $x, $y);
    }
    echo "\n";
}
?>
--EXPECT--
3x3 centre:
RRR
RRR
RRR
3x1 right:
RRR
barrier:
.BR
.BR
.BR
1x5 barrier:
.
.
B
R
R
clip:
...
BBB
.R.
seed outside clip:
...
...
...
wide clip:
.....
BBBBB
.R...
tiled clip:
.....
BBBBB
.R...
tiled 3x1:
RRR
tiled 3x3:
RRR
RRR
RRR
tiled 1x3:
R
R
R
comb unfilled: 0
styled same colour:
.....
.B.B.
.....
narrow styled order:
123
456
styled order:
123123
213123
