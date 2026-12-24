--TEST--
Date serialization keeps properties that collide with internal fields
--FILE--
<?php

class D extends DateTime {
    public $date = "def";
    public $timezone = "def";
    public $timezone_type = "def";
    public $keep = 1;
    private $p = 2;
    public function hidden() { return $this->p; }
}
$d = new D("2020-01-02 03:04:05", new DateTimeZone("UTC"));
$d->date = "mine";
$d->timezone = "tz";
$d->timezone_type = 99;
$u = unserialize(serialize($d));
echo "datetime: ";
var_dump($u->format("c"), $u->date, $u->timezone, $u->timezone_type, $u->keep, $u->hidden());

class DI extends DateTimeImmutable { public $date = "def"; }
$d = new DI("2020-01-02", new DateTimeZone("UTC"));
$d->date = "mine";
$u = unserialize(serialize($d));
echo "immutable: ";
var_dump($u->format("Y-m-d"), $u->date);

class Z extends DateTimeZone {
    public $timezone = "def";
    public $timezone_type = "def";
    public $keep = 1;
}
$z = new Z("UTC");
$z->timezone = "mine";
$z->timezone_type = 99;
$u = unserialize(serialize($z));
echo "timezone: ";
var_dump($u->getName(), $u->timezone, $u->timezone_type, $u->keep);

class I extends DateInterval {
    public $date_string = "def";
    public $from_string = "def";
    public $weekday = 3;
    public $keep = 1;
}
$i = new I("P1Y2D");
$i->date_string = "mine";
$i->from_string = "fs";
$u = unserialize(serialize($i));
echo "interval: ";
var_dump($u->y, $u->d, $u->date_string, $u->from_string, $u->weekday, $u->keep);

$i = new I("P1D");
$i->__unserialize(["from_string" => true, "date_string" => "1 day"]);
$i->date_string = "mine";
get_object_vars($i);
$u = unserialize(serialize($i));
echo "from string: ";
var_dump($u->date_string, $u->keep, (new DateTime("2020-01-01", new DateTimeZone("UTC")))->add($u)->format("Y-m-d"));

#[AllowDynamicProperties]
class N extends DateTime {}
$d = new N("2020-01-02", new DateTimeZone("UTC"));
$d->{"0"} = "zero";
$d->{"-1"} = "neg";
$u = unserialize(serialize($d));
echo "numeric: ";
var_dump($u->{"0"}, $u->{"-1"});

#[AllowDynamicProperties]
class P extends DatePeriod { public $keep = 1; }
$p = new P(new DateTime("2020-01-01", new DateTimeZone("UTC")), new DateInterval("P1D"), 2);
$p->{"0"} = "zero";
$u = unserialize(serialize($p));
echo "period: ";
var_dump($u->{"0"}, $u->keep, $u->getStartDate()->format("Y-m-d"), $u->recurrences);

$o = new stdClass;
$d = new D("2020-01-02", new DateTimeZone("UTC"));
$d->date = $o;
$d->keep = $o;
$u = unserialize(serialize($d));
echo "identity: ";
var_dump($u->date === $u->keep);

class Ordinary extends DateTime { public $keep = 1; }
echo "ordinary: ", serialize(new Ordinary("2020-01-02 03:04:05", new DateTimeZone("UTC"))), "\n";
$j = new DateInterval("P1Y2D");
get_object_vars($j);
$j->d = 5;
echo "ordinary interval: ", serialize($j), "\n";

$u = unserialize('O:8:"Ordinary":4:{s:4:"date";s:26:"2020-01-02 03:04:05.000000";s:13:"timezone_type";i:3;s:8:"timezone";s:3:"UTC";s:4:"keep";i:1;}');
echo "old payload: ";
var_dump($u->format("c"), $u->keep);
$d = new D("2020-01-02", new DateTimeZone("UTC"));
$v = 42;
$d->date = &$v;
$d->keep = &$v;
$u = unserialize(serialize([$d, &$v]));
$u[1] = 5;
echo "reference: ";
var_dump($u[0]->date, $u[0]->keep);

#[AllowDynamicProperties]
class Legacy extends DateTime { public $keep = 0; }
$u = unserialize('O:6:"Legacy":5:{s:4:"date";s:26:"2020-01-02 00:00:00.000000";s:13:"timezone_type";i:3;s:8:"timezone";s:3:"UTC";s:4:"keep";i:1;s:1:"0";a:0:{}}');
echo "legacy flat: ";
var_dump($u->keep);

#[AllowDynamicProperties]
class Equal extends DateInterval {}
$i = new Equal("P1D");
$i->from_string = false;
echo "equal dynamic: ";
var_dump(unserialize(serialize($i))->from_string);

$d = new N("2020-01-02", new DateTimeZone("UTC"));
$d->{"0"} = "zero";
echo "direct: ";
var_dump($d->__serialize()["\0properties"][0]);
class PrivateInterval extends DateInterval { private $y = 99; }
$i = new PrivateInterval("P1Y2D");
$i->y = 55;
$u = unserialize(serialize($i));
echo "private handler field: ";
var_dump($u->y, $u->d, (new ReflectionProperty($u, "y"))->getValue($u));

$i = new Equal("P1D");
$i->from_string = false;
get_object_vars($i);
echo "inspected equal: ";
var_dump(property_exists(unserialize(serialize($i)), "from_string"));

$d = new D("2020-01-02", new DateTimeZone("UTC"));
$d->date = "mine";
$data = $d->__serialize();
$ref = &$data["\0properties"];
$c = new D("1999-01-01", new DateTimeZone("UTC"));
$c->__unserialize($data);
echo "nested reference: ";
var_dump($c->date);
$u = unserialize('O:6:"Legacy":4:{s:4:"date";s:26:"2020-01-02 00:00:00.000000";s:13:"timezone_type";i:3;s:8:"timezone";s:3:"UTC";s:1:"0";a:1:{s:3:"foo";i:42;}}');
echo "legacy only numeric: ";
var_dump(property_exists($u, "foo"));

class Weekday extends DateInterval { public $weekday = 3; }
$u = unserialize('O:7:"Weekday":11:{s:1:"y";i:0;s:1:"m";i:0;s:1:"d";i:1;s:1:"h";i:0;s:1:"i";i:0;s:1:"s";i:0;s:1:"f";d:0;s:6:"invert";i:0;s:4:"days";b:0;s:11:"from_string";b:0;s:7:"weekday";i:5;}');
echo "legacy weekday: ";
var_dump($u->weekday);

$i = new Equal("P1D");
$i->from_string = "mine";
get_object_vars($i);
echo "inspected differing: ";
var_dump(unserialize(serialize($i))->from_string);
?>
--EXPECT--
datetime: string(25) "2020-01-02T03:04:05+00:00"
string(4) "mine"
string(2) "tz"
int(99)
int(1)
int(2)
immutable: string(10) "2020-01-02"
string(4) "mine"
timezone: string(3) "UTC"
string(4) "mine"
int(99)
int(1)
interval: int(1)
int(2)
string(4) "mine"
string(2) "fs"
int(3)
int(1)
from string: string(4) "mine"
int(1)
string(10) "2020-01-02"
numeric: string(4) "zero"
string(3) "neg"
period: string(4) "zero"
int(1)
string(10) "2020-01-01"
int(3)
identity: bool(true)
ordinary: O:8:"Ordinary":4:{s:4:"date";s:26:"2020-01-02 03:04:05.000000";s:13:"timezone_type";i:3;s:8:"timezone";s:3:"UTC";s:4:"keep";i:1;}
ordinary interval: O:12:"DateInterval":10:{s:1:"y";i:1;s:1:"m";i:0;s:1:"d";i:5;s:1:"h";i:0;s:1:"i";i:0;s:1:"s";i:0;s:1:"f";d:0;s:6:"invert";i:0;s:4:"days";b:0;s:11:"from_string";b:0;}
old payload: string(25) "2020-01-02T03:04:05+00:00"
int(1)
reference: int(5)
int(5)
legacy flat: int(1)
equal dynamic: bool(false)
direct: string(4) "zero"
private handler field: int(55)
int(2)
int(55)
inspected equal: bool(true)
nested reference: string(4) "mine"
legacy only numeric: bool(false)
legacy weekday: int(5)
inspected differing: string(4) "mine"
