--TEST--
mail.log flattens CRLF in the recipient and subject without additional headers
--INI--
sendmail_path={MAIL:mail_crlf.out}
mail.log=mail_crlf.log
--FILE--
<?php
$logfile = ini_get("mail.log");
if (file_exists($logfile)) {
    unlink($logfile);
}
var_dump(mail("a@example.com\r\n FORGED_TO", "hi\r\n FORGED mail() on [/x:1]: To: victim", "body"));
var_dump(mail("a@example.com", "hi\r\n FORGED2", "body", "From: x@example.com"));
foreach (file($logfile) as $line) {
    echo preg_replace('/^\[[^]]+\] mail\(\) on \[[^]]+\]: /', '', $line);
}
?>
--CLEAN--
<?php
@unlink("mail_crlf.log");
@unlink("mail_crlf.out");
?>
--EXPECT--
bool(true)
bool(true)
To: a@example.com   FORGED_TO -- Headers:  -- Subject: hi   FORGED mail() on [/x:1]: To: victim
To: a@example.com -- Headers: From: x@example.com -- Subject: hi   FORGED2
