--TEST--
Cloning a lazy proxy whose __clone() resets or releases the proxy
--EXTENSIONS--
reflection
--FILE--
<?php

class ResetGhost {
    public $p = 42;
    public function __clone() {
        (new ReflectionClass($GLOBALS['proxy']))->resetAsLazyGhost($GLOBALS['proxy'], function ($o) {
            $o->p = 1;
        });
    }
}
$proxy = (new ReflectionClass(ResetGhost::class))->newLazyProxy(fn() => new ResetGhost);
$clone = clone $proxy;
echo "ghost clone: "; var_dump($clone->p);
echo "ghost proxy: "; var_dump($proxy->p);

class ResetProxy {
    public $p = 42;
    public function __clone() {
        (new ReflectionClass($GLOBALS['proxy']))->resetAsLazyProxy($GLOBALS['proxy'], function () {
            $o = new ResetProxy;
            $o->p = 2;
            return $o;
        });
    }
}
$proxy = (new ReflectionClass(ResetProxy::class))->newLazyProxy(fn() => new ResetProxy);
$clone = clone $proxy;
echo "proxy clone: "; var_dump($clone->p);
echo "proxy proxy: "; var_dump($proxy->p);

class Released {
    public $p = 42;
    public function __clone() {
        $GLOBALS['proxy'] = null;
    }
}
$proxy = (new ReflectionClass(Released::class))->newLazyProxy(fn() => new Released);
$clone = clone $proxy;
echo "released clone: "; var_dump($clone->p);

class ResetsDuringInit {
    public function __destruct() {
        try {
            (new ReflectionClass($GLOBALS['proxy']))->resetAsLazyProxy($GLOBALS['proxy'], fn() => new WithRaw);
        } catch (Throwable $e) {
            echo "reset: ", $e->getMessage(), "\n";
        }
    }
}
class WithRaw { public $p = 42; public $d; }
$proxy = (new ReflectionClass(WithRaw::class))->newLazyProxy(fn() => new WithRaw);
(new ReflectionProperty(WithRaw::class, 'd'))->setRawValueWithoutLazyInitialization($proxy, new ResetsDuringInit);
$clone = clone $proxy;
echo "init clone: "; var_dump($clone->p);

class ReleasedDuringInit { public $p = 42; }
$proxy = (new ReflectionClass(ReleasedDuringInit::class))->newLazyProxy(function () {
    $GLOBALS['proxy'] = null;
    return new ReleasedDuringInit;
});
try {
    clone $proxy;
} catch (Throwable $e) {
    echo $e::class, ': ', $e->getMessage(), "\n";
}

?>
--EXPECT--
ghost clone: int(42)
ghost proxy: int(1)
proxy clone: int(42)
proxy proxy: int(2)
released clone: int(42)
reset: Can not reset an object while it is being initialized
init clone: int(42)
Error: Lazy object was released during initialization
