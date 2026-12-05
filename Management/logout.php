<?php
include_once("Encryption.php");

// Expire admin cookies only
$past = time() - 86400;

setcookie("UserUId",    "", $past, "/");
setcookie("Username",   "", $past, "/");
setcookie("UserType",   "", $past, "/");
setcookie("FirstName",  "", $past, "/");
setcookie("LastName",   "", $past, "/");

header("Location: Login.php");
exit();
?>
