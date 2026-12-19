<?php
$dir = sys_get_temp_dir() . '/php_preload_failed_child_' . getmypid() . '_' . bin2hex(random_bytes(4));
mkdir($dir);
$files = [];
for ($i = 0; $i < 240; $i++) {
    $file = "$dir/f$i.php";
    file_put_contents($file, "<?php\nclass PreloadFailedChild$i {}\n");
    opcache_compile_file($file);
    $files[] = $file;
}
foreach ($files as $file) {
    unlink($file);
}
rmdir($dir);
