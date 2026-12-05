<?php

include_once 'db.php';

// Expire customer cookies only
$PastExpiry = time() - 86400;

setcookie("UserId", "", $PastExpiry, "/");
setcookie("UserName", "", $PastExpiry, "/");
setcookie("UserEmail", "", $PastExpiry, "/");

unset($_COOKIE['UserId'], $_COOKIE['UserName'], $_COOKIE['UserEmail']);

header('location:login.php');
exit();
?>