--TEST--
WSDL disk cache must not trust symlinks, shared-writable or truncated entries
--EXTENSIONS--
soap
--SKIPIF--
<?php if (PHP_OS_FAMILY === 'Windows') die('skip POSIX ownership and symlinks'); ?>
--INI--
soap.wsdl_cache_enabled=1
--FILE--
<?php
$dir = __DIR__ . '/wsdl_cache_untrusted_dir';
@mkdir($dir);
ini_set('soap.wsdl_cache_dir', $dir);
$wsdl = $dir . '/test.wsdl';
copy(__DIR__ . '/headerfault_cache.wsdl', $wsdl);
$options = ['cache_wsdl' => WSDL_CACHE_DISK];

$c = new SoapClient($wsdl, $options);
var_dump($c->__getFunctions());
$cache = glob($dir . '/wsdl-*')[0];
copy($cache, $dir . '/copy.bin');

function attempt($label, $wsdl, $options) {
    try {
        $c = new SoapClient($wsdl, $options);
        echo $label, ": accepted\n";
    } catch (Throwable $e) {
        echo $label, ": rejected ", $e::class, "\n";
    }
}

unlink($wsdl);
attempt('trusted', $wsdl, $options);

unlink($cache);
symlink($dir . '/copy.bin', $cache);
attempt('symlink', $wsdl, $options);

unlink($cache);
copy($dir . '/copy.bin', $cache);
chmod($cache, 0666);
attempt('world-writable', $wsdl, $options);

chmod($cache, 0600);
file_put_contents($cache, 'ws');
attempt('truncated', $wsdl, $options);

copy(__DIR__ . '/headerfault_cache.wsdl', $wsdl);
$c = new SoapClient($wsdl, $options);
echo "refetched: ", count($c->__getFunctions()), "\n";
?>
--CLEAN--
<?php
$dir = __DIR__ . '/wsdl_cache_untrusted_dir';
if (is_dir($dir)) {
    foreach (scandir($dir) as $f) {
        if ($f !== '.' && $f !== '..') {
            @unlink($dir . '/' . $f);
        }
    }
    @rmdir($dir);
}
?>
--EXPECT--
array(1) {
  [0]=>
  string(32) "string testHeader(string $param)"
}
trusted: accepted
symlink: rejected SoapFault
world-writable: rejected SoapFault
truncated: rejected SoapFault
refetched: 1
