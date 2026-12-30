--TEST--
Throwing while a cyclic previous chain is pending does not hang
--FILE--
<?php
$self = new Exception("self");
$self->__construct("self", 0, $self);
try {
    try {
        throw $self;
    } finally {
        throw new Exception("next");
    }
} catch (Exception $e) {
    echo $e->getMessage(), " previous: ", $e->getPrevious()?->getMessage() ?? "null", "\n";
}

$a = new Exception("a");
$b = new Exception("b", 0, $a);
$a->__construct("a", 0, $b);
try {
    try {
        throw $a;
    } finally {
        throw new Exception("next");
    }
} catch (Exception $e) {
    echo $e->getMessage(), " previous: ", $e->getPrevious()?->getMessage() ?? "null", "\n";
}

$cyclic = new Exception("cyclic");
$cyclic->__construct("cyclic", 0, $cyclic);
try {
    try {
        throw new Exception("pending");
    } finally {
        throw $cyclic;
    }
} catch (Exception $e) {
    echo $e->getMessage(), " previous: ", $e->getPrevious()->getMessage(), "\n";
}

try {
    try {
        throw new Exception("pending");
    } finally {
        throw new Exception("next", 0, new Exception("explicit"));
    }
} catch (Exception $e) {
    for (; $e !== null; $e = $e->getPrevious()) {
        echo $e->getMessage(), "\n";
    }
}
$next = new Exception("next");
$pending = new Exception("pending", 0, $next);
try {
    try {
        throw $pending;
    } finally {
        throw $next;
    }
} catch (Exception $e) {
    echo "overlap: ", $e->getMessage(), " previous: ", $e->getPrevious()?->getMessage() ?? "null", "\n";
}
$error = new Error("error");
$error->__construct("error", 0, $error);
try {
    try {
        throw $error;
    } finally {
        throw new Exception("next");
    }
} catch (Exception $e) {
    echo "error: ", $e->getPrevious()?->getMessage() ?? "null", "\n";
}
class ThrowsInDestructor extends Exception {
    public function __destruct() {
        throw new Exception("from destructor");
    }
}
$cyclic2 = new Exception("cyclic");
$cyclic2->__construct("cyclic", 0, $cyclic2);
try {
    try {
        throw new ThrowsInDestructor("pending");
    } finally {
        throw $cyclic2;
    }
} catch (Throwable $e) {
    echo "destructor: ", $e->getMessage(), "\n";
}
?>
--EXPECT--
next previous: self
next previous: a
cyclic previous: cyclic
next
explicit
pending
overlap: next previous: null
error: error
destructor: from destructor
