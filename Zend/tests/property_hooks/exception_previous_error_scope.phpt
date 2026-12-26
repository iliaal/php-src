--TEST--
Error subclass with a property hook keeps the previous exception passed to its constructor
--FILE--
<?php
class HookedError extends Error {
    public int $x { get => 1; }
}
class HookedException extends Exception {
    public int $x { get => 1; }
}
$previous = new Exception("prev");
$error = new HookedError("err", 0, $previous);
echo "error: ", $error->getPrevious()?->getMessage() ?? "null", "\n";
echo "dynamic previous: ", array_key_exists("previous", get_object_vars($error)) ? "yes" : "no", "\n";
$exception = new HookedException("exc", 0, $previous);
echo "exception: ", $exception->getPrevious()?->getMessage() ?? "null", "\n";
?>
--EXPECT--
error: prev
dynamic previous: no
exception: prev
