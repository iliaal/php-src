--TEST--
Affine matrices and polygon points must have every integer index
--EXTENSIONS--
gd
--FILE--
<?php
$im = imagecreatetruecolor(10, 10);
$matrix = ['a' => 1, 'b' => 0, 'c' => 0, 'd' => 1, 'e' => 0, 'f' => 0];
$checks = [
    fn() => imageaffine($im, $matrix),
    fn() => imageaffinematrixconcat($matrix, [1, 0, 0, 1, 0, 0]),
    fn() => imageaffinematrixconcat([1, 0, 0, 1, 0, 0], $matrix),
    fn() => imagepolygon($im, ['a' => 0, 'b' => 0, 'c' => 9, 'd' => 0, 'e' => 0, 'f' => 9], 0xffffff),
    fn() => imagefilledpolygon($im, [0, 0, 9, 0, 0, 'f' => 9], 0xffffff),
];
foreach ($checks as $check) {
    try {
        $check();
        echo "no error\n";
    } catch (Throwable $e) {
        echo $e::class, ': ', $e->getMessage(), "\n";
    }
}
var_dump(imageaffinematrixconcat([1, 0, 0, 1, 0, 0], [1, 0, 0, 1, 0, 0]));
var_dump(imagepolygon($im, [0, 0, 9, 0, 0, 9], 0xffffff));
?>
--EXPECT--
ValueError: imageaffine(): Argument #2 ($affine) must have an element at index 0
ValueError: imageaffinematrixconcat(): Argument #1 ($matrix1) must have an element at index 0
ValueError: imageaffinematrixconcat(): Argument #2 ($matrix2) must have an element at index 0
ValueError: imagepolygon(): Argument #2 ($points) must have an element at index 0
ValueError: imagefilledpolygon(): Argument #2 ($points) must have an element at index 5
array(6) {
  [0]=>
  float(1)
  [1]=>
  float(0)
  [2]=>
  float(0)
  [3]=>
  float(1)
  [4]=>
  float(0)
  [5]=>
  float(0)
}
bool(true)
