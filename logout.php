<?php
declare(strict_types=1);



session_start();
$_SESSION = [];
session_destroy();
header('Location: index.php');
exit;

// login.php wrote a note in session memory $_SESSION userid =7
// log out erases that note and sends you home []
// blank array user ID is gone from memory