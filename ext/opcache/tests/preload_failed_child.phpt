--TEST--
Failed preload subprocess fails startup instead of loading partial shared memory
--INI--
opcache.enable=1
opcache.enable_cli=1
opcache.file_cache_only=0
opcache.file_update_protection=0
opcache.max_accelerated_files=223
opcache.memory_consumption=64
opcache.preload={PWD}/preload_failed_child.inc
opcache.preload_user={ENV:TEST_NON_ROOT_USER}
--EXTENSIONS--
opcache
posix
--SKIPIF--
<?php
if (PHP_OS_FAMILY == 'Windows') die('skip Preloading is not supported on Windows');
if (posix_geteuid() !== 0) die('skip Test needs root user');
$user = getenv('TEST_NON_ROOT_USER');
if (!$user || ($pw = posix_getpwnam($user)) === false || $pw['uid'] === 0) die('skip Test needs a non-root TEST_NON_ROOT_USER');
?>
--FILE--
<?php
echo "should not reach here\n";
?>
--EXPECTF--
%sFatal Error Not enough entries in hash table for preloading. Consider increasing the value for the opcache.max_accelerated_files directive in php.ini.
%sFatal Error Preloading failed: the preload subprocess exited with status %d
