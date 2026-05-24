<?php
include 'config/db.php';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    echo "<div class='access-denied' style='text-align: center; padding: 50px; font-family: sans-serif;'>
            <h2>Pristup odbijen</h2>
            <p>Morate biti prijavljeni kako biste vidjeli statistiku žanrova.</p>
            <a href='{$base_url}auth/login.php' style='display:inline-block; padding:10px 20px; background:#3498db; color:white; text-decoration:none; border-radius:5px;'>Prijavi se</a> | 
            <a href='{$base_url}auth/register.php' style='display:inline-block; padding:10px 20px; background:#2ecc71; color:white; text-decoration:none; border-radius:5px;'>Registriraj se</a>
          </div>";
    include 'includes/footer.php';
    exit();
}

// 1. Dohvaćanje statistike žanrova iz baze podataka
$sql = "SELECT zanr, COUNT(*) as broj FROM pjesme WHERE zanr IS NOT NULL AND zanr != '' GROUP BY zanr ORDER BY broj DESC";
$result = $conn->query($sql);

$stats = [];
$total = 0;

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $stats[] = $row;
        $total += $row['broj'];
    }
}

$poznati_zanrovi = [
    'pop', 'hardrock', 'rock', 'hiphop', 'funk', 'numetal', 'softrock', 
    'synthwave', 'edm', 'grunge', 'garagerock', 'house', 'funkrock', 
    'discopop', 'jazz', 'rb', 'soul', 'indierock', 'electropop', 'thrashmetal'
];

function ocistiZanr($ime) {
    $cisto = strtolower(trim($ime));
    $cisto = str_replace('&', '', $cisto); // uklanja &
    $cisto = preg_replace('/\s+/', '', $cisto); // uklanja sve razmake
    $cisto = preg_replace('/[^a-z0-9]/', '', $cisto); // za svaki slučaj miče crtice ako ih ima
    return $cisto;
}

// 2. Priprema Conic Gradienta za Pie Chart
$gradient_parts = [];
$current_percent = 0;

foreach ($stats as $s) {
    $zanr_klasa = ocistiZanr($s['zanr']);

    if (!in_array($zanr_klasa, $poznati_zanrovi)) {
        $zanr_klasa = 'unknown';
    }

    $postotak = ($s['broj'] / $total) * 100;
    $sljedeci_percent = $current_percent + $postotak;

    $gradient_parts[] = "var(--color-{$zanr_klasa}) " . round($current_percent, 2) . "% " . round($sljedeci_percent, 2) . "%";
    $current_percent = $sljedeci_percent;
}

$conic_gradient_style = implode(", ", $gradient_parts);
?>

<link rel="stylesheet" href="public/style/grafikon.css">

<div class="chart-wrapper">
    <h1>Statistika žanrova iz baze</h1>

    <?php if ($total > 0): ?>
        
        <div class="chart bar-chart">
            <?php foreach($stats as $s): 
                $klasa = ocistiZanr($s['zanr']);
                if (!in_array($klasa, $poznati_zanrovi)) $klasa = 'unknown';
            ?>
                <div class="bar <?= $klasa ?>" style="--value:<?= $s['broj'] ?>">
                    <?= htmlspecialchars($s['zanr']) ?> (<?= $s['broj'] ?>)
                </div>
            <?php endforeach; ?>
        </div>

        <div class="pie-container">
            <div class="pie-chart" style="background: conic-gradient(<?= $conic_gradient_style ?>);"></div>

            <div class="pie-legend">
                <?php foreach($stats as $s): 
                    $klasa = ocistiZanr($s['zanr']);
                    if (!in_array($klasa, $poznati_zanrovi)) $klasa = 'unknown';
                ?>
                    <div>
                        <span class="legend-color <?= $klasa ?>"></span> 
                        <?= htmlspecialchars($s['zanr']) ?> (<?= $s['broj'] ?>)
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

    <?php else: ?>
        <p style="text-align: center; color: #7f8c8d;">Trenutno nema pjesama u bazi podataka za prikaz statistike.</p>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>