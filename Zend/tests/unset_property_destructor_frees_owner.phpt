--TEST--
unset() of a declared property whose value destructor releases the owner
--FILE--
<?php
class Victim { public $p; public $q = 1; }
class Evil {
    function __destruct() { unset($GLOBALS['container']); echo "evil\n"; }
}
$container = new Victim;
$container->p = new Evil;
unset($container->p);
var_dump($container ?? null);

// The owner survives a destructor that keeps another reference.
$container = new Victim;
$keep = $container;
$container->p = new Evil;
unset($container->p);
var_dump(isset($keep->p), $keep->q, get_object_vars($keep));

// Scalar and dynamic properties still unset.
$keep->q = 2;
unset($keep->q);
var_dump(get_object_vars($keep));
#[AllowDynamicProperties]
class Dyn {}
$d = new Dyn;
$d->p = new Evil;
$GLOBALS['container'] = $d;
unset($d->p);
var_dump(get_object_vars($d));
echo "done\n";
?>
--EXPECT--
evil
NULL
evil
bool(false)
int(1)
array(1) {
  ["q"]=>
  int(1)
}
array(0) {
}
evil
array(0) {
}
done
