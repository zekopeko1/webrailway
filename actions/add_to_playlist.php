<?php
session_start();
include '../config/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $song_id = (int)$_POST['song_id'];
    $playlist_option = $_POST['playlist_option'];
    $new_playlist_name = trim($_POST['new_playlist_name'] ?? '');
    $force_add = $_POST['force_add'] ?? ''; // 'yes', 'no' ili prazno (prvi pokušaj)

    $target_playlist_id = 0;

    // 1. Ako se kreira potpuno nova playlista
    if ($playlist_option === 'new') {
        if (empty($new_playlist_name)) {
            header("Location: ../index.php?error=empty_name");
            exit();
        }
        // Izrada nove playliste u bazi
        $stmt_new = $conn->prepare("INSERT INTO popis_playlista (korisnik_id, naziv_playliste) VALUES (?, ?)");
        $stmt_new->bind_param("is", $user_id, $new_playlist_name);
        $stmt_new->execute();
        $target_playlist_id = $conn->insert_id;
        $stmt_new->close();
    } else {
        $target_playlist_id = (int)$playlist_option;
    }

    if ($target_playlist_id <= 0) {
        header("Location: ../index.php?error=invalid_playlist");
        exit();
    }

    // 2. Provjera duplikata (ako već nismo dobili eksplicitan odgovor preko force_add)
    if (empty($force_add)) {
        $check = $conn->prepare("SELECT id FROM playliste WHERE playlist_id = ? AND pjesma_id = ?");
        $check->bind_param("ii", $target_playlist_id, $song_id);
        $check->execute();
        $has_duplicate = $check->get_result()->num_rows > 0;
        $check->close();

        if ($has_duplicate) {
            // Šaljemo korisnika natrag na index.php s posebnim parametrima da ga pitamo želi li nastaviti
            header("Location: ../index.php?duplicate_check=1&song_id=$song_id&target_playlist=$target_playlist_id&new_playlist_name=" . urlencode($new_playlist_name));
            exit();
        }
    }

    // 3. Izvršavanje akcije na temelju odgovora o duplikatu
    if ($force_add === 'no') {
        // Korisnik je odabrao 'NE' -> preskačemo dodavanje i vraćamo se natrag s informacijom
        header("Location: ../index.php?view_playlist=$target_playlist_id");
        exit();
    }

    // Ako je force_add === 'yes' ili nema duplikata, regularno dodajemo pjesmu u bazu
    $stmt = $conn->prepare("INSERT INTO playliste (playlist_id, pjesma_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $target_playlist_id, $song_id);
    $stmt->execute();
    $stmt->close();

    header("Location: ../index.php?success=added&view_playlist=$target_playlist_id");
    exit();
} else {
    header("Location: ../index.php");
    exit();
}