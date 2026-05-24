<?php
// Postavke baze podataka
$servername = "localhost";
$username = "root";       // Zadano za XAMPP/WAMP
$password = "";           // Zadano za XAMPP (prazno)
$dbname = "glazba";    // Ime baze koju si kreirao u phpMyAdminu

// Kreiranje veze
$conn = new mysqli($servername, $username, $password, $dbname);

// Provjera veze
if ($conn->connect_error) {
    // Ako veza ne uspije, ispisujemo grešku i prekidamo rad skripte
    die("Povezivanje s bazom nije uspjelo: " . $conn->connect_error);
}

$conn->set_charset("utf8");
