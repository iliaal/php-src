--TEST--
An invalid session.cache_limiter or negative cache_expire is rejected
--EXTENSIONS--
session
--INI--
session.gc_probability=0
session.use_cookies=0
--CGI--
--FILE--
<?php
class H implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string { return ''; }
    public function write(string $id, string $data): bool { return true; }
    public function destroy(string $id): bool { return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
    public function create_sid(): string { return 'cacheid'; }
    public function validateId(string $id): bool { return false; }
}
$warnings = [];
set_error_handler(function ($severity, $message) use (&$warnings) {
    $warnings[] = $message;
    return true;
});
$results = [];
$results[] = ['uppercase', ini_set('session.cache_limiter', 'NOCACHE'), ini_get('session.cache_limiter')];
$results[] = ['empty', ini_set('session.cache_limiter', ''), ini_get('session.cache_limiter')];
$results[] = ['zero expire', ini_set('session.cache_expire', '0'), ini_get('session.cache_expire')];
ini_set('session.cache_limiter', 'private');
ini_set('session.cache_expire', '10');
$results[] = ['typo ini_set', ini_set('session.cache_limiter', 'privat'), ini_get('session.cache_limiter')];
$results[] = ['typo setter', session_cache_limiter('bogus'), session_cache_limiter()];
$results[] = ['negative ini_set', ini_set('session.cache_expire', '-5'), ini_get('session.cache_expire')];
$results[] = ['negative setter', session_cache_expire(-1), session_cache_expire()];
restore_error_handler();
session_set_save_handler(new H);
session_id('cacheid');
$started = session_start();
foreach ($warnings as $warning) {
    echo "Warning: $warning\n";
}
var_dump($results);
echo "started: ";
var_dump($started);
foreach (headers_list() as $header) {
    if (str_starts_with($header, 'Cache-Control:') || str_starts_with($header, 'Pragma:')) {
        echo "$header\n";
    }
}
?>
--EXPECT--
Warning: ini_set(): session.cache_limiter must be "public", "private", "private_no_expire", "nocache", or ""
Warning: session_cache_limiter(): session.cache_limiter must be "public", "private", "private_no_expire", "nocache", or ""
Warning: ini_set(): session.cache_expire must be greater than or equal to 0
Warning: session_cache_expire(): session.cache_expire must be greater than or equal to 0
array(7) {
  [0]=>
  array(3) {
    [0]=>
    string(9) "uppercase"
    [1]=>
    string(7) "nocache"
    [2]=>
    string(7) "NOCACHE"
  }
  [1]=>
  array(3) {
    [0]=>
    string(5) "empty"
    [1]=>
    string(7) "NOCACHE"
    [2]=>
    string(0) ""
  }
  [2]=>
  array(3) {
    [0]=>
    string(11) "zero expire"
    [1]=>
    string(3) "180"
    [2]=>
    string(1) "0"
  }
  [3]=>
  array(3) {
    [0]=>
    string(12) "typo ini_set"
    [1]=>
    bool(false)
    [2]=>
    string(7) "private"
  }
  [4]=>
  array(3) {
    [0]=>
    string(11) "typo setter"
    [1]=>
    string(7) "private"
    [2]=>
    string(7) "private"
  }
  [5]=>
  array(3) {
    [0]=>
    string(16) "negative ini_set"
    [1]=>
    bool(false)
    [2]=>
    string(2) "10"
  }
  [6]=>
  array(3) {
    [0]=>
    string(15) "negative setter"
    [1]=>
    int(10)
    [2]=>
    int(10)
  }
}
started: bool(true)
Cache-Control: private, max-age=600