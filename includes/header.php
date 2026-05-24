<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Saznajemo ime trenutne datoteke (npr. login.php ili register.php)
$trenutna_stranica = basename($_SERVER['PHP_SELF']);

$skripta_putanja = dirname($_SERVER['SCRIPT_NAME']);
// Ako smo u podmapi 'auth', maknut ćemo je iz base_url-a kako bismo dobili glavni korijen projekta
if (basename($skripta_putanja) === 'auth') {
    $base_url = rtrim(dirname($skripta_putanja), '/\\') . '/';
} else {
    $base_url = rtrim($skripta_putanja, '/\\') . '/';
}
?>

<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Glazbena Playlista</title>
    <link rel="stylesheet" href="<?= $base_url ?>public/style/style.css">
</head>
<body>
    <header>
        <h1>Dobrodošli na moju web stranicu</h1>
    </header>
    
    <nav>
        <div class="nav-container">
            <input type="checkbox" id="menu-toggle">
            <label for="menu-toggle" class="hamburger">☰</label>

            <div class="nav-links">
                <a href="<?= $base_url ?>index.php">POČETNA</a>
                <a href="<?= $base_url ?>grafikon.php">GRAFIKON</a>
                <a href="<?= $base_url ?>slike.php">SLIKE</a>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="<?= $base_url ?>auth/logout.php" style="color: #ff6b6b;">ODJAVA</a>
                <?php else: ?>
                    <?php if ($trenutna_stranica !== 'login.php'): ?>
                        <a href="<?= $base_url ?>auth/login.php">PRIJAVA</a>
                    <?php endif; ?>

                    <?php if ($trenutna_stranica !== 'register.php'): ?>
                        <a href="<?= $base_url ?>auth/register.php">REGISTRACIJA</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </nav>