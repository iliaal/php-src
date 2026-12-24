--TEST--
imagepolygon() with a deprecated point count the array can't support
--EXTENSIONS--
gd
--FILE--
<?php
$im = imagecreatetruecolor(10, 10);
foreach ([1500000000, PHP_INT_MAX] as $n) {
    try {
        @imagepolygon($im, [0,0, 5,0, 5,5], $n, 0);
        echo "no error\n";
    } catch (ValueError $e) {
        echo $e::class, ': ', preg_replace('/\d+ points/', 'N points', $e->getMessage()), PHP_EOL;
    }
}
var_dump(imagepolygon($im, [0,0, 5,0, 5,5], 0));
?>
--EXPECT--
ValueError: Trying to use N points in array with only N points
ValueError: Trying to use N points in array with only N points
bool(true)
