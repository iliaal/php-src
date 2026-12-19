--TEST--
Procedural session_set_save_handler() clears optional callbacks it does not supply
--EXTENSIONS--
session
--INI--
session.gc_probability=0
session.use_cookies=0
session.cache_limiter=
session.use_strict_mode=1
--FILE--
<?php
ob_start();
function mandatory(string $tag): array {
    return [
        function ($path, $name) use ($tag) { echo "$tag open\n"; return true; },
        function () use ($tag) { echo "$tag close\n"; return true; },
        function ($id) use ($tag) { echo "$tag read\n"; return 'x|i:1;'; },
        function ($id, $data) use ($tag) { echo "$tag write\n"; return true; },
        function ($id) { return true; },
        function ($max_lifetime) { return 0; },
    ];
}
[$open, $close, $read, $write, $destroy, $gc] = mandatory('A');
session_set_save_handler($open, $close, $read, $write, $destroy, $gc,
    function () { echo "A create_sid\n"; return 'staleid'; },
    function ($id) { echo "A validateId\n"; return true; },
    function ($id, $data) { echo "A updateTimestamp\n"; return true; });

[$open, $close, $read, $write, $destroy, $gc] = mandatory('B');
session_set_save_handler($open, $close, $read, $write, $destroy, $gc);
$r = session_start();
echo "created ID start: ";
var_dump($r);
echo "ID is stale: ";
var_dump(session_id() === 'staleid');
session_write_close();

session_id('knownid');
$r = session_start();
echo "known ID start: ";
var_dump($r);
session_write_close();

[$open, $close, $read, $write, $destroy, $gc] = mandatory('C');
session_set_save_handler($open, $close, $read, $write, $destroy, $gc, null, null, null);
session_id('knownid2');
$r = session_start();
echo "explicit nulls start: ";
var_dump($r);
session_write_close();
?>
--EXPECTF--
Deprecated: session_set_save_handler(): Providing individual callbacks instead of an object implementing SessionHandlerInterface is deprecated in %s on line %d

Deprecated: session_set_save_handler(): Providing individual callbacks instead of an object implementing SessionHandlerInterface is deprecated in %s on line %d
B open
B read
created ID start: bool(true)
ID is stale: bool(false)
B write
B close
B open
B read
known ID start: bool(true)
B write
B close

Deprecated: session_set_save_handler(): Providing individual callbacks instead of an object implementing SessionHandlerInterface is deprecated in %s on line %d
C open
C read
explicit nulls start: bool(true)
C write
C close
