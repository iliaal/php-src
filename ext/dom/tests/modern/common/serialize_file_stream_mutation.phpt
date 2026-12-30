--TEST--
Serializing a document to a stream that tries to modify it
--EXTENSIONS--
dom
--FILE--
<?php

class MutatingStream {
    public $context;
    public static $doc;
    public static $data = '';
    public static $error = null;

    public function stream_open(string $path, string $mode, int $options, ?string &$opened_path): bool {
        return true;
    }

    public function stream_write(string $data): int {
        if (self::$doc !== null) {
            $doc = self::$doc;
            self::$doc = null;
            try {
                foreach (iterator_to_array($doc->getElementsByTagName('a')) as $a) {
                    $a->remove();
                }
                gc_collect_cycles();
            } catch (Throwable $e) {
                self::$error = $e::class . ': ' . $e->getMessage();
            }
        }
        self::$data .= $data;
        return strlen($data);
    }
}

stream_wrapper_register('mutating-serializer', MutatingStream::class);

$doc = Dom\XMLDocument::createFromString('<r>' . str_repeat('<a><b>' . str_repeat('x', 100) . '</b></a>', 200) . '</r>');
$expected = $doc->saveXml();
MutatingStream::$doc = $doc;
var_dump($doc->saveXmlFile('mutating-serializer://xml') === strlen($expected));
var_dump(MutatingStream::$data === $expected);
echo MutatingStream::$error, "\n";
$doc->documentElement->firstElementChild->remove();
var_dump($doc->getElementsByTagName('a')->length);

MutatingStream::$data = '';
MutatingStream::$error = null;
$doc = Dom\HTMLDocument::createFromString('<!DOCTYPE html><body>' . str_repeat('<a><b>' . str_repeat('x', 100) . '</b></a>', 200), LIBXML_NOERROR);
$expected = $doc->saveHtml();
MutatingStream::$doc = $doc;
var_dump($doc->saveHtmlFile('mutating-serializer://html') === strlen($expected));
var_dump(MutatingStream::$data === $expected);
echo MutatingStream::$error, "\n";
$doc->body->firstElementChild->remove();
var_dump($doc->getElementsByTagName('a')->length);

?>
--EXPECT--
bool(true)
bool(true)
DOMException: Cannot modify a node while an XPath evaluation, XSLT transformation, or serialization that uses it is in progress
int(199)
bool(true)
bool(true)
DOMException: Cannot modify a node while an XPath evaluation, XSLT transformation, or serialization that uses it is in progress
int(199)
