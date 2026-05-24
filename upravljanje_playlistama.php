<?php
include 'config/db.php';
include 'includes/header.php'; // Ovdje se pokreće session_start() i definira $base_url
?>

<link rel="stylesheet" href="<?= $base_url ?>public/style/playliste.css">

<?php

// ZAŠTITA: Ako korisnik nije prijavljen
if (!isset($_SESSION['user_id'])) {
    echo "
    <div class='access-denied'>
        <h2>Pristup odbijen</h2>
        <p>Morate biti prijavljeni kako biste upravljali playlistama.</p>

        <a href='{$base_url}auth/login.php' class='access-btn access-btn-login'>
            Prijavi se
        </a>

        |

        <a href='{$base_url}auth/register.php' class='access-btn access-btn-register'>
            Registriraj se
        </a>
    </div>
    ";

    include 'includes/footer.php';
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// 1. LOGIKA ZA BRISANJE CIJELE PLAYLISTE
if (isset($_POST['delete_playlist_id'])) {
    $del_id = (int)$_POST['delete_playlist_id'];

    $stmt = $conn->prepare("
        DELETE FROM popis_playlista 
        WHERE id = ? 
        AND korisnik_id = ?
    ");

    $stmt->bind_param("ii", $del_id, $user_id);

    if ($stmt->execute()) {
        $message = "Playlista je uspješno obrisana!";
    }

    $stmt->close();
}

// 2. LOGIKA ZA UREĐIVANJE PLAYLISTE
if (isset($_POST['update_playlist_id']) && isset($_POST['new_name'])) {
    $upd_id = (int)$_POST['update_playlist_id'];
    $new_name = trim($_POST['new_name']);

    if (!empty($new_name)) {
        $stmt = $conn->prepare("
            UPDATE popis_playlista 
            SET naziv_playliste = ? 
            WHERE id = ? 
            AND korisnik_id = ?
        ");

        $stmt->bind_param("sii", $new_name, $upd_id, $user_id);

        if ($stmt->execute()) {
            $message = "Naziv playliste uspješno promijenjen!";
        }

        $stmt->close();
    }
}

// 3. BRISANJE PJESME IZ PLAYLISTE
if (isset($_POST['remove_song_rel_id'])) {
    $rel_id = (int)$_POST['remove_song_rel_id'];

    $stmt = $conn->prepare("
        DELETE pl 
        FROM playliste pl
        JOIN popis_playlista p ON pl.playlist_id = p.id
        WHERE pl.id = ?
        AND p.korisnik_id = ?
    ");

    $stmt->bind_param("ii", $rel_id, $user_id);

    if ($stmt->execute()) {
        $message = "Pjesma je uspješno uklonjena iz playliste!";
    }

    $stmt->close();
}

// Dohvaćanje playlista
$sql = "
    SELECT 
        p.id,
        p.naziv_playliste,
        COUNT(pl.id) AS broj_pjesama
    FROM popis_playlista p
    LEFT JOIN playliste pl ON p.id = pl.playlist_id
    WHERE p.korisnik_id = $user_id
    GROUP BY p.id
    ORDER BY p.naziv_playliste ASC
";

$result = $conn->query($sql);
?>

<main class="content playlist-management-container">

    <h2>Upravljanje mojim playlistama</h2>

    <p>
        <a href="index.php" class="link-back">
            Natrag na tablicu glazbe
        </a>
    </p>

    <?php if (!empty($message)): ?>
        <p class="info-box-message">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <table class="management-table unified-table">
        <thead>
            <tr>
                <th>Moje Playliste</th>
            </tr>
        </thead>
        <tbody>

        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div class="playlist-header-row">
                            
                            <form action="upravljanje_playlistama.php" method="POST" class="inline-edit-form">
                                <input type="hidden" name="update_playlist_id" value="<?= $row['id'] ?>">
                                
                                <input 
                                    type="text" 
                                    name="new_name" 
                                    value="<?= htmlspecialchars($row['naziv_playliste']) ?>" 
                                    required 
                                    class="input-table-edit"
                                >
                                
                                <span class="songs-counter-badge">(<?= $row['broj_pjesama'] ?>)</span>
                                
                                <button type="submit" class="btn-table-save">Spremi</button>
                            </form>

                            <form 
                                action="upravljanje_playlistama.php" 
                                method="POST" 
                                class="delete-playlist-inline-form"
                                onsubmit="return confirm('Jeste li sigurni da želite obrisati cijelu playlistu i sve pjesme u njoj?')"
                            >
                                <input type="hidden" name="delete_playlist_id" value="<?= $row['id'] ?>">
                                <button type="submit" class="btn-table-delete">Briši listu</button>
                            </form>

                        </div>

                        <div class="playlist-songs-list">
                            <?php
                            $playlist_id = $row['id'];
                            $songs_sql = "
                                SELECT
                                    pl.id AS rel_id,
                                    p.naziv,
                                    p.izvodjac
                                FROM playliste pl
                                JOIN pjesme p ON pl.pjesma_id = p.id
                                WHERE pl.playlist_id = $playlist_id
                            ";
                            $songs_result = $conn->query($songs_sql);
                            ?>

                            <?php if ($songs_result && $songs_result->num_rows > 0): ?>
                                <ul class="playlist-song-ul">
                                    <?php while ($song = $songs_result->fetch_assoc()): ?>
                                        <li class="playlist-song-item">
                                            <span class="song-details-text">
                                                <?= htmlspecialchars($song['izvodjac']) ?> - <?= htmlspecialchars($song['naziv']) ?>
                                            </span>

                                            <form 
                                                action="upravljanje_playlistama.php" 
                                                method="POST" 
                                                class="remove-song-form"
                                                onsubmit="return confirm('Ukloniti pjesmu iz ove playliste?')"
                                            >
                                                <input type="hidden" name="remove_song_rel_id" value="<?= $song['rel_id'] ?>">
                                                <button type="submit" class="btn-remove-song" title="Ukloni pjesmu">&times;</button>
                                            </form>
                                        </li>
                                    <?php endwhile; ?>
                                </ul>
                            <?php else: ?>
                                <span class="empty-playlist">Ova playlista je prazna.</span>
                            <?php endif; ?>
                        </div>

                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td class="empty-table-notice">Još niste kreirali niti jednu playlistu.</td>
            </tr>
        <?php endif; ?>

        </tbody>
    </table>

</main>

<?php include 'includes/footer.php'; ?>