--TEST--
Autoloader destructors that re-enter autoloading during cleanup and shutdown
--EXTENSIONS--
spl
--FILE--
<?php

class RegistersMany {
    public function __destruct() {
        for ($i = 0; $i < 100; $i++) {
            $j = $i;
            spl_autoload_register(function ($c) use ($j) {});
        }
    }
}
$o = new RegistersMany;
spl_autoload_register(function () use ($o) {});
for ($i = 0; $i < 5; $i++) {
    $j = $i;
    spl_autoload_register(function ($c) use ($j) {});
}
unset($o);
set_error_handler(fn() => true);
spl_autoload_unregister('spl_autoload_call');
restore_error_handler();
echo "after clean: "; var_dump(count(spl_autoload_functions()));

class D {
    public function __destruct() {
        try {
            new UndefinedClassX;
        } catch (Throwable $e) {
            echo "dtor: ", $e->getMessage(), "\n";
        }
        spl_autoload_register(function ($c) {});
    }
}
ob_start(function ($buf) {
    $o = new D;
    spl_autoload_register(function () use ($o) {});
    return $buf;
});
echo "main\n";

?>
--EXPECT--
after clean: int(0)
main
dtor: Class "UndefinedClassX" not found
