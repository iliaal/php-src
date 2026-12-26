--TEST--
Reentrant enum initialization from an autoloader keeps a single case instance
--FILE--
<?php
$nested = [];
spl_autoload_register(function ($class) use (&$nested) {
    if ($class === "C") {
        eval("class C { public const V = 1; }");
        $nested["e"] = E::A;
    }
    if ($class === "D") {
        eval("class D { public const V = 's'; }");
        $nested["f"] = F::cases();
    }
});
enum E: int {
    case A = C::V;
    case B = 2;
}
enum F: string {
    case A = D::V;
}
echo "int identity: ", E::A === $nested["e"] ? "same" : "different", "\n";
echo "int from: ", E::A === E::from(1) ? "same" : "different", "\n";
echo "string identity: ", F::A === $nested["f"][0] ? "same" : "different", "\n";
echo "string from: ", F::A === F::from("s") ? "same" : "different", "\n";
?>
--EXPECT--
int identity: same
int from: same
string identity: same
string from: same
