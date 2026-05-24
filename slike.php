<?php
include 'config/db.php';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    echo "<div class='access-denied' style='text-align: center; padding: 50px; font-family: sans-serif;'>
            <h2>Pristup odbijen</h2>
            <p>Morate biti prijavljeni kako biste vidjeli i ocjenjivali galeriju slika.</p>
            <a href='{$base_url}auth/login.php' style='display:inline-block; padding:10px 20px; background:#3498db; color:white; text-decoration:none; border-radius:5px;'>Prijavi se</a> | 
            <a href='{$base_url}auth/register.php' style='display:inline-block; padding:10px 20px; background:#2ecc71; color:white; text-decoration:none; border-radius:5px;'>Registriraj se</a>
          </div>";
    include 'includes/footer.php';
    exit();
}

$user_id = $_SESSION['user_id'];
$upload_message = "";
$upload_error = "";


// 1. LOGIKA ZA UPLOAD NOVE SLIKE
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES['nova_slika'])) {
    $target_dir = "public/images/";
    $file_name = basename($_FILES["nova_slika"]["name"]);
    $target_file = $target_dir . $file_name;
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    $file_size = $_FILES["nova_slika"]["size"];

    if ($imageFileType != "jpg" && $imageFileType != "jpeg" && $imageFileType != "png") {
        $upload_error = "Dopušteni formati slika su samo JPG, JPEG i PNG.";
    }
    elseif ($file_size > 5242880) {
        $upload_error = "Slika je prevelika! Maksimalna dopuštena veličina je 5MB.";
    }
    else {
        if (move_uploaded_file($_FILES["nova_slika"]["tmp_name"], $target_file)) {
            $stmt = $conn->prepare("INSERT INTO slike_galerija (ime_slike) VALUES (?)");
            $stmt->bind_param("s", $file_name);
            $stmt->execute();
            $stmt->close();
            $upload_message = "Slika je uspješno dodana u galeriju!";
        } else {
            $upload_error = "Došlo je do pogreške prilikom spremanja datoteke.";
        }
    }
}

// 2. LOGIKA ZA SPREMANJE / AŽURIRANJE OCJENE (ZVIJEZDICE)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ocijeni_sliku'])) {
    $id_slike = $_POST['id_slika'];
    $nova_ocjena = (int)$_POST['ocjena_vrijednost'];

    if ($nova_ocjena >= 1 && $nova_ocjena <= 5) {
        $stmt = $conn->prepare("INSERT INTO ocjene (id_korisnik, id_slika, ocjena) VALUES (?, ?, ?) 
                                ON DUPLICATE KEY UPDATE ocjena = ?, vrijeme_ocjene = CURRENT_TIMESTAMP");
        $stmt->bind_param("isii", $user_id, $id_slike, $nova_ocjena, $nova_ocjena);
        $stmt->execute();
        $stmt->close();
    }
}

// 3. PRIPREMA POPISA SLIKA (Zajedno defaultne + učitane iz baze)
$folder_putanja = "public/images/";
$sve_slike = [];
$brojac = 1; // Dinamički brojač kako bi redni brojevi (Slika 1, Slika 2...) bili ispravni bez rupa

$default_slike = [
    "daft-punk-discovery.png", "toxicity-soad.jpg", "Gorillaz_Demon_Days.PNG",
    "illmatic_nas.jpg", "oasis_wonderwall.jpg", "The_Killers_-_Hot_Fuss.png"
];

// Provjera i dodavanje defaultnih slika
foreach ($default_slike as $ime) {
    $puna_putanja = $folder_putanja . $ime;
    if (file_exists($puna_putanja)) {
        $sve_slike[] = [
            'id' => 'default_' . $brojac,
            'putanja' => $puna_putanja,
            'broj' => $brojac
        ];
        $brojac++;
    }
}

// Provjera i dodavanje slika iz baze podataka
$slike_iz_baze = $conn->query("SELECT * FROM slike_galerija ORDER BY id ASC");
if ($slike_iz_baze && $slike_iz_baze->num_rows > 0) {
    while ($row = $slike_iz_baze->fetch_assoc()) {
        $puna_putanja = $folder_putanja . $row['ime_slike'];
        
        // KLJUČNI POPRAVAK: Prikazuje karticu samo ako datoteka stvarno postoji na disku
        if (file_exists($puna_putanja)) {
            $sve_slike[] = [
                'id' => 'db_' . $row['id'],
                'putanja' => $puna_putanja,
                'broj' => $brojac
            ];
            $brojac++;
        }
    }
}
?>

<link rel="stylesheet" href="public/style/slike.css">

<div class="container galerija">
    <h1>Galerija i ocjenjivanje slika</h1>

    <div class="upload-section">
        <h3>Dodaj novu fotografiju</h3>
        <?php if (!empty($upload_message)): ?>
            <p class="msg success-msg"><?= $upload_message ?></p>
        <?php endif; ?>
        <?php if (!empty($upload_error)): ?>
            <p class="msg error-msg"><?= $upload_error ?></p>
        <?php endif; ?>
        <form method="POST" action="" enctype="multipart/form-data" class="upload-form">
            <input type="file" name="nova_slika" accept=".jpg,.jpeg,.png" required>
            <button type="submit">Učitaj sliku (Maks. 5MB)</button>
        </form>
    </div>

    <div class="img-gallery-magnific">
        <?php 
        foreach ($sve_slike as $slika): 
            $id_slike_trenutna = $slika['id'];
            $stats_query = $conn->query("SELECT AVG(ocjena) as prosjek, COUNT(*) as ukupno FROM ocjene WHERE id_slika = '$id_slike_trenutna'");
            $stats = $stats_query->fetch_assoc();
            $prosjek = $stats['prosjek'] ? round($stats['prosjek'], 1) : "0.0";
            $ukupno_glasova = $stats['ukupno'];

            $moja_ocjena_query = $conn->query("SELECT ocjena FROM ocjene WHERE id_slika = '$id_slike_trenutna' AND id_korisnik = $user_id");
            $moja_ocjena_row = $moja_ocjena_query->fetch_assoc();
            $moja_ocjena = $moja_ocjena_row ? $moja_ocjena_row['ocjena'] : 0;
        ?>
            <div class="magnific-img-card">
                <div class="magnific-img">
                    <a href="#img<?= $slika['broj'] ?>" class="image-popup-vertical-fit">
                        <img src="<?= htmlspecialchars($slika['putanja']) ?>" alt="Slika <?= $slika['broj'] ?>" loading="lazy">
                    </a>
                </div>
                
                <div class="rating-box">
                    <div class="imdb-rating">
                        <span class="star-gold">★</span> 
                        <strong><?= $prosjek ?></strong>/5 
                        <span class="votes-count">(<?= $ukupno_glasova ?>)</span>
                    </div>
                    
                    <form method="POST" action="" class="star-rating-form">
                        <input type="hidden" name="id_slika" value="<?= $slika['id'] ?>">
                        <input type="hidden" name="ocijeni_sliku" value="1">
                        <div class="stars">
                            <?php for($i = 1; $i <= 5; $i++): ?>
                                <button type="submit" name="ocjena_vrijednost" value="<?= $i ?>" class="star-btn <?= $i <= $moja_ocjena ? 'active' : '' ?>" title="Ocijeni s <?= $i ?>">
                                    ★
                                </button>
                            <?php endfor; ?>
                        </div>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php foreach ($sve_slike as $slika): ?>
    <div id="img<?= $slika['broj'] ?>" class="lightbox">
        <a href="#" class="close">&times;</a>
        <img src="<?= htmlspecialchars($slika['putanja']) ?>" alt="Uvećana slika <?= $slika['broj'] ?>">
    </div>
<?php endforeach; ?>

<?php include 'includes/footer.php'; ?>