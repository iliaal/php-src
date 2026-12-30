--TEST--
isset()/empty() on a variable-variable whose name destructor unsets and grows the symbol table
--FILE--
<?php
class Name {
    public function __construct(private string $name) {}
    public function __toString(): string { return $this->name; }
    public function __destruct() {
        unset($GLOBALS[$this->name]);
        for ($i = 0; $i < 20000; $i++) {
            $GLOBALS["pad$i"] = $i;
        }
    }
}
function make(string $name) { return new Name($name); }

$foo = "bar";
var_dump(isset(${make("foo")}));
var_dump(isset($foo));

$baz = "x";
var_dump(empty(${make("baz")}));
var_dump(isset($baz));

$missing_pad = 1;
var_dump(isset(${make("no_such_var")}));
var_dump(empty(${make("no_such_var")}));
$GLOBALS['nan'] = NAN;
set_error_handler(function () {
    unset($GLOBALS['nan']);
    for ($i = 0; $i < 20000; $i++) $GLOBALS["q$i"] = $i;
    return true;
});
var_dump(empty(${'nan'}));
$a = ['x' => NAN];
set_error_handler(function () use (&$a) { $a = null; return true; });
var_dump(empty($a['x']));
echo "done\n";
?>
--EXPECT--
bool(true)
bool(false)
bool(false)
bool(false)
bool(false)
bool(true)
bool(false)
bool(false)
done
