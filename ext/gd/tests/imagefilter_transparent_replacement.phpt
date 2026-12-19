--TEST--
Filters replace transparent pixels instead of blending with them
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
function mk(){$i=imagecreatetruecolor(3,3); imagealphablending($i,false); imagefill($i,0,0,imagecolorallocatealpha($i,100,0,0,127)); imagealphablending($i,true); return $i;}
foreach(['negate'=>fn($i)=>imagefilter($i,IMG_FILTER_NEGATE),'brightness'=>fn($i)=>imagefilter($i,IMG_FILTER_BRIGHTNESS,10),'contrast'=>fn($i)=>imagefilter($i,IMG_FILTER_CONTRAST,-10),'colorize'=>fn($i)=>imagefilter($i,IMG_FILTER_COLORIZE,0,10,0),'gamma'=>fn($i)=>imagegammacorrect($i,1,2),'conv'=>fn($i)=>imageconvolution($i,[[0,0,0],[0,0,0],[0,0,0]],1,10),'pixelate'=>fn($i)=>imagefilter($i,IMG_FILTER_PIXELATE,3,true)] as $k=>$f){$i=mk(); $f($i); printf("%s %08x\n",$k,imagecolorat($i,1,1));}
$i = mk();
imageconvolution($i, [[0,0,0],[0,1,0],[0,0,0]], 1, 0);
printf("identity conv: %08x\n", imagecolorat($i, 1, 1));
?>
--EXPECT--
negate 7f9bffff
brightness 7f6e0a0a
contrast 7f5e0000
colorize 7f640a00
gamma 7fa00000
conv 7f0a0a0a
pixelate 7f640000
identity conv: 7f640000
