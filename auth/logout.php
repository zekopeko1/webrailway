<?php
session_start();

// Brisanje svih varijabli sesije
$_SESSION = array();

// Uništavanje sesije
session_destroy();

// Preusmjeravanje na prijavu
header("Location: login.php");
exit();
?>