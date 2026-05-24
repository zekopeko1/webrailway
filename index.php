<?php
include 'config/db.php';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    echo "<div class='access-denied'>
            <h2>Pristup odbijen</h2>
            <p>Morate biti prijavljeni kako biste upravljali playlistama.</p>
            <a href='auth/login.php' class='btn'>Prijavi se</a> | 
            <a href='auth/register.php' class='btn'>Registriraj se</a>
          </div>";
    include 'includes/footer.php';
    exit();
}

$user_id = $_SESSION['user_id'];

// Dohvaćanje svih kreiranih playlista korisnika za padajuće izbornike
$playliste_korisnika = [];
$p_sql = "SELECT * FROM popis_playlista WHERE korisnik_id = $user_id ORDER BY naziv_playliste ASC";
$p_res = $conn->query($p_sql);
if ($p_res) {
    while ($p_row = $p_res->fetch_assoc()) {
        $playliste_korisnika[] = $p_row;
    }
}

// Dinamičko dohvaćanje svih jedinstvenih žanrova iz baze podataka (prema CSV-u)
$zanrovi_iz_baze = [];
$g_sql = "SELECT DISTINCT zanr FROM pjesme WHERE zanr IS NOT NULL AND zanr != '' ORDER BY zanr ASC";
$g_res = $conn->query($g_sql);
if ($g_res) {
    while ($g_row = $g_res->fetch_assoc()) {
        $zanrovi_iz_baze[] = $g_row['zanr'];
    }
}

// Filtriranje pjesama
$genre_filter = $_GET['genre'] ?? '';
$year_filter = $_GET['year'] ?? '';
$mood_filter = $_GET['mood'] ?? '';

$sql = "SELECT * FROM pjesme WHERE 1=1";
if (!empty($genre_filter)) $sql .= " AND zanr = '" . $conn->real_escape_string($genre_filter) . "'";
if (!empty($year_filter))  $sql .= " AND godina_izdanja = " . (int)$year_filter;
if (!empty($mood_filter))  $sql .= " AND raspolozenje = '" . $conn->real_escape_string($mood_filter) . "'";

$result = $conn->query($sql);
?>

<main class="main-container">
    <h1>TABLICA GLAZBE</h1>

    <div class="navigation-wrapper" style="display: flex; gap: 15px; margin-bottom: 20px; align-items: center; flex-wrap: wrap;">
        <a href="upravljanje_playlistama.php" class="btn-manage-playlists">Upravljanje mojim playlistama (Pregled/Uređivanje)</a>
        
        <form action="actions/import_csv.php" method="POST" enctype="multipart/form-data" class="import-csv-form" style="display: inline-flex; align-items: center; gap: 10px; background: #f1f5f9; padding: 8px 15px; border-radius: 6px; border: 1px solid #cbd5e1;">
            <label for="csv_file" style="font-weight: 600; font-size: 0.9rem; color: #334155;">Uvezi pjesme (CSV):</label>
            <input type="file" name="csv_file" id="csv_file" accept=".csv" required style="font-size: 0.85rem;">
            <button type="submit" name="import" class="btn-inline-submit" style="margin: 0; padding: 6px 12px;">Uvezi</button>
        </form>
    </div>

    <?php if(isset($_GET['success']) && $_GET['success'] == 'added'): ?>
        <p class="alert success">Pjesma uspješno dodana u playlistu!</p>
    <?php endif; ?>
    <?php if(isset($_GET['success']) && $_GET['success'] == 'created'): ?>
        <p class="alert success">Nova playlista je stvorena i pjesma je dodana!</p>
    <?php endif; ?>
    <?php if(isset($_GET['success']) && $_GET['success'] == 'imported'): ?>
        <p class="alert success">Uvoz završen! Uspješno dodano pjesama: <strong><?= (int)($_GET['count'] ?? 0) ?></strong></p>
    <?php endif; ?>
    <?php if(isset($_GET['error']) && $_GET['error'] == 'no_file'): ?>
        <p class="alert error">Greška: Datoteka nije odabrana ili je prazna!</p>
    <?php endif; ?>

    <?php if (isset($_GET['duplicate_check']) && isset($_GET['song_id'])): 
        $dup_song = (int)$_GET['song_id'];
        $dup_p_id = (int)$_GET['target_playlist'];
        $new_name = htmlspecialchars($_GET['new_playlist_name'] ?? '');
    ?>
        <div class="alert warning">
            <h3>Upozorenje o dvostrukom unosu</h3>
            <p>Ova pjesma se već nalazi u odabranoj playlisti! Želite li je svejedno ponovno dodati?</p>
            <div class="warning-actions">
                <form action="actions/add_to_playlist.php" method="POST">
                    <input type="hidden" name="song_id" value="<?= $dup_song ?>">
                    <input type="hidden" name="playlist_option" value="<?= $dup_p_id ?>">
                    <input type="hidden" name="new_playlist_name" value="<?= $new_name ?>">
                    <input type="hidden" name="force_add" value="yes">
                    <button type="submit" class="btn-confirm-yes">Da, dodaj ponovno</button>
                </form>
                <form action="actions/add_to_playlist.php" method="POST">
                    <input type="hidden" name="song_id" value="<?= $dup_song ?>">
                    <input type="hidden" name="playlist_option" value="<?= $dup_p_id ?>">
                    <input type="hidden" name="new_playlist_name" value="<?= $new_name ?>">
                    <input type="hidden" name="force_add" value="no">
                    <button type="submit" class="btn-confirm-no">Ne, preskoči duplikat</button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="filters-inline">
        <form method="GET" action="index.php">
            <select name="genre">
                <option value="">Izaberi žanr</option>
                <?php foreach ($zanrovi_iz_baze as $z): ?>
                    <option value="<?= htmlspecialchars($z) ?>" <?php if($genre_filter == $z) echo 'selected'; ?>>
                        <?= htmlspecialchars($z) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <input type="number" name="year" placeholder="Godina" value="<?= htmlspecialchars($year_filter) ?>">
            
            <select name="mood">
                <option value="">Izaberi raspoloženje</option>
                <option value="Energetic" <?php if($mood_filter == 'Energetic') echo 'selected'; ?>>Energetic</option>
                <option value="Happy" <?php if($mood_filter == 'Happy') echo 'selected'; ?>>Happy</option>
                <option value="Melancholic" <?php if($mood_filter == 'Melancholic') echo 'selected'; ?>>Melancholic</option>
                <option value="Dramatic" <?php if($mood_filter == 'Dramatic') echo 'selected'; ?>>Dramatic</option>
                <option value="Dark" <?php if($mood_filter == 'Dark') echo 'selected'; ?>>Dark</option>
                <option value="Cheerful" <?php if($mood_filter == 'Cheerful') echo 'selected'; ?>>Cheerful</option>
                <option value="Powerful" <?php if($mood_filter == 'Powerful') echo 'selected'; ?>>Powerful</option>
                <option value="Aggressive" <?php if($mood_filter == 'Aggressive') echo 'selected'; ?>>Aggressive</option>
                <option value="Emotional" <?php if($mood_filter == 'Emotional') echo 'selected'; ?>>Emotional</option>
                <option value="Groovy" <?php if($mood_filter == 'Groovy') echo 'selected'; ?>>Groovy</option>
                <option value="Inspirational" <?php if($mood_filter == 'Inspirational') echo 'selected'; ?>>Inspirational</option>
                <option value="Passionate" <?php if($mood_filter == 'Passionate') echo 'selected'; ?>>Passionate</option>
                <option value="Relaxed" <?php if($mood_filter == 'Relaxed') echo 'selected'; ?>>Relaxed</option>
                <option value="Festive" <?php if($mood_filter == 'Festive') echo 'selected'; ?>>Festive</option>
                <option value="Determined" <?php if($mood_filter == 'Determined') echo 'selected'; ?>>Determined</option>
                <option value="Dreamy" <?php if($mood_filter == 'Dreamy') echo 'selected'; ?>>Dreamy</option>
                <option value="Intense" <?php if($mood_filter == 'Intense') echo 'selected'; ?>>Intense</option>
                <option value="Funky" <?php if($mood_filter == 'Funky') echo 'selected'; ?>>Funky</option>
                <option value="Danceable" <?php if($mood_filter == 'Danceable') echo 'selected'; ?>>Danceable</option>
                <option value="Anthemic" <?php if($mood_filter == 'Anthemic') echo 'selected'; ?>>Anthemic</option>
                <option value="Moody" <?php if($mood_filter == 'Moody') echo 'selected'; ?>>Moody</option>
                <option value="Confident" <?php if($mood_filter == 'Confident') echo 'selected'; ?>>Confident</option>
                <option value="Empowering" <?php if($mood_filter == 'Empowering') echo 'selected'; ?>>Empowering</option>
                <option value="Wild" <?php if($mood_filter == 'Wild') echo 'selected'; ?>>Wild</option>
                <option value="Romantic" <?php if($mood_filter == 'Romantic') echo 'selected'; ?>>Romantic</option>
                <option value="Serious" <?php if($mood_filter == 'Serious') echo 'selected'; ?>>Serious</option>
                <option value="Gritty" <?php if($mood_filter == 'Gritty') echo 'selected'; ?>>Gritty</option>
                <option value="Uplifting" <?php if($mood_filter == 'Uplifting') echo 'selected'; ?>>Uplifting</option>
                <option value="Summer Vibes" <?php if($mood_filter == 'Summer Vibes') echo 'selected'; ?>>Summer Vibes</option>
            </select>
            
            <button type="submit" class="btn-inline-submit">Filtriraj</button>
            <a href="index.php" class="btn-inline-clear">Očisti</a>
        </form>
    </div>

    <div class="content-wrapper text-left">
        <section class="music-list">
            <table>
                <thead>
                    <tr>
                        <th>Naziv</th>
                        <th>Izvođač</th>
                        <th>Godina</th>
                        <th>Žanr</th>
                        <th>Mood</th>
                        <th>Akcija</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['naziv']) ?></td>
                                <td><?= htmlspecialchars($row['izvodjac']) ?></td>
                                <td><?= $row['godina_izdanja'] ?></td>
                                <td><?= htmlspecialchars($row['zanr']) ?></td>
                                <td><?= htmlspecialchars($row['raspolozenje']) ?></td>
                                <td>
                                    <form action="actions/add_to_playlist.php" method="POST" class="add-song-form">
                                        <input type="hidden" name="song_id" value="<?= $row['id'] ?>">
                                        
                                        <select name="playlist_option" onchange="toggleNewPlaylistInput(this, 'new_p_<?= $row['id'] ?>')" required class="select-playlist">
                                            <?php if (empty($playliste_korisnika)): ?>
                                                <option value="new">Kreiraj novu playlistu</option>
                                            <?php else: ?>
                                                <option value="">Odaberi listu</option>
                                                <?php foreach ($playliste_korisnika as $pl): ?>
                                                    <option value="<?= $pl['id'] ?>"><?= htmlspecialchars($pl['naziv_playliste']) ?></option>
                                                <?php endforeach; ?>
                                                <option value="new">Nova playlista</option>
                                            <?php endif; ?>
                                        </select>

                                        <input type="text" id="new_p_<?= $row['id'] ?>" name="new_playlist_name" placeholder="Ime nove playliste" class="input-new-playlist" style="display: <?= empty($playliste_korisnika) ? 'block' : 'none' ?>;" <?= empty($playliste_korisnika) ? 'required' : '' ?>>

                                        <button type="submit" class="btn-add-submit">Dodaj u playlistu</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6">Nema rezultata.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <aside class="personal-playlist">
            <h2>Brzi Pregled</h2>
            <form method="GET" action="index.php">
                <select name="view_playlist" onchange="this.form.submit()" class="select-view-playlist">
                    <option value="">Odaberi playlistu za prikaz</option>
                    <?php foreach ($playliste_korisnika as $pl): ?>
                        <option value="<?= $pl['id'] ?>" <?php if(isset($_GET['view_playlist']) && $_GET['view_playlist'] == $pl['id']) echo 'selected'; ?>><?= htmlspecialchars($pl['naziv_playliste']) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>Pjesma</th>
                        <th>Ukloni</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $selected_view_id = isset($_GET['view_playlist']) ? (int)$_GET['view_playlist'] : 0;
                    if ($selected_view_id > 0) {
                        $playlist_sql = "SELECT playliste.id as rel_id, pjesme.naziv, pjesme.izvodjac 
                                         FROM playliste 
                                         JOIN pjesme ON playliste.pjesma_id = pjesme.id 
                                         WHERE playliste.playlist_id = $selected_view_id";
                        $playlist_res = $conn->query($playlist_sql);

                        if ($playlist_res && $playlist_res->num_rows > 0) {
                            while($item = $playlist_res->fetch_assoc()) { ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['izvodjac']) ?> - <?= htmlspecialchars($item['naziv']) ?></td>
                                    <td>
                                        <form action="actions/remove_from_playlist.php" method="POST">
                                            <input type="hidden" name="playlist_id" value="<?= $item['rel_id'] ?>">
                                            <input type="hidden" name="redirect_back" value="index.php?view_playlist=<?= $selected_view_id ?>">
                                            <button type="submit" class="btn-text-remove" onclick="return confirm('Ukloniti iz playliste?')">Ukloni</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php }
                        } else {
                            echo "<tr><td colspan='2'>Ova playlista je prazna.</td></tr>";
                        }
                    } else {
                        echo "<tr><td colspan='2'>Odaberite playlistu iznad za prikaz pjesama.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </aside>
    </div>
</main>

<script>
function toggleNewPlaylistInput(selectElement, inputId) {
    var inputField = document.getElementById(inputId);
    if (selectElement.value === 'new') {
        inputField.style.display = 'block';
        inputField.required = true;
    } else {
        inputField.style.display = 'none';
        inputField.required = false;
    }
}
</script>

<?php include 'includes/footer.php'; ?>