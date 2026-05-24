<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    die("Pristup odbijen.");
}

if (isset($_POST["import"]) && $_FILES["csv_file"]["size"] > 0) {
    $filename = $_FILES["csv_file"]["tmp_name"];
    $file = fopen($filename, "r");

    // Preskačemo prvi red koji sadrži naslove (ID, Naslov, Izvođač...)
    fgetcsv($file); 

    $imported_count = 0;

    // Čitamo red po red iz CSV datoteke
    while (($column = fgetcsv($file, 1000, ",")) !== FALSE) {
        
        // Mapiranje prema tvom CSV rasporedu:
        $naziv        = $column[1]; // Naslov
        $izvodjac     = $column[2]; // Izvođač
        $zanr         = $column[3]; // Žanr
        $bpm          = (int)$column[4]; // BPM
        
        // Korištenje PHP DateTime klase za konverziju/validaciju godine (stupac 5)
        try {
            $dateObj = new DateTime($column[5]); // Čita godinu/datum iz CSV-a
            $godina = $dateObj->format('Y'); 
        } catch (Exception $e) {
            $godina = date("Y"); // Fallback na trenutnu godinu ako pukne format
        }

        // Stupac 6 (Popularnost) preskačemo jer ga nemaš u tablici 'pjesme'
        $raspolozenje = $column[7]; // Raspoloženje

        // Budući da u CSV-u nemaš trajanje, u bazu šaljemo NULL ili predefiniranu vrijednost '00:00:00'
        $trajanje = '00:00:00'; 

        // SQL upit za unos u bazu podataka
        $sqlInsert = "INSERT INTO pjesme (naziv, izvodjac, zanr, trajanje, bpm, godina_izdanja, raspolozenje) 
                      VALUES (?, ?, ?, ?, ?, ?, ?)";
                      
        $stmt = $conn->prepare($sqlInsert);
        
        // "ssssiis" označava tipove podataka: s = string, i = integer
        // Povezujemo varijable s upitom
        $stmt->bind_param("ssssiis", $naziv, $izvodjac, $zanr, $trajanje, $bpm, $godina, $raspolozenje);
        
        if ($stmt->execute()) {
            $imported_count++;
        }
        $stmt->close();
    }
    
    fclose($file);
    header("Location: ../index.php?success=imported&count=" . $imported_count);
} else {
    header("Location: ../index.php?error=no_file");
}
exit();
?>