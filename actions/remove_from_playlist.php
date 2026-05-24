<?php
session_start();
include '../config/db.php';

if (isset($_SESSION['user_id']) && isset($_POST['playlist_id'])) {
    $user_id = $_SESSION['user_id'];
    $playlist_id = (int)$_POST['playlist_id'];
    $redirect_back = $_POST['redirect_back'] ?? 'index.php';

    // Briše zapis iz tablice povezivanja provjeravajući vlasništvo preko podupita
    $stmt = $conn->prepare("DELETE pl FROM playliste pl 
                            JOIN popis_playlista pp ON pl.playlist_id = pp.id 
                            WHERE pl.id = ? AND pp.korisnik_id = ?");
    $stmt->bind_param("ii", $playlist_id, $user_id);

    if ($stmt->execute()) {
        header("Location: ../" . $redirect_back);
    } else {
        header("Location: ../index.php?error=delete_failed");
    }
    $stmt->close();
} else {
    header("Location: ../index.php");
}
exit();
?>