<?php
session_start();
include '../config/db.php';
include '../includes/header.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']); 
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Serverska validacija
    if ($password !== $confirm_password) {
        $message = "Lozinke se ne podudaraju!";
    } else {
        // Provjera postoji li korisnik
        $check_user = $conn->prepare("SELECT id FROM korisnici WHERE korisnicko_ime = ?");
        $check_user->bind_param("s", $username);
        $check_user->execute();
        
        if ($check_user->get_result()->num_rows > 0) {
            $message = "Korisničko ime je zauzeto!";
        } else {
            // Hashiranje lozinke i spremanje
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("INSERT INTO korisnici (korisnicko_ime, lozinka) VALUES (?, ?)");
            $stmt->bind_param("ss", $username, $hashed_password);
            
            if ($stmt->execute()) {
                $new_user_id = $conn->insert_id;
                
                $_SESSION['user_id'] = $new_user_id;

                header("Location: ../index.php?success=registered");
                exit();
            } else {
                $message = "Greška pri registraciji.";
            }
        }
    }
}
?>

<link rel="stylesheet" href="../public/style/style.css">

<div class="login-wrapper">
    <div class="login-box">
        <h2>Registracija novog korisnika</h2>
        
        <?php if(!empty($message)): ?>
            <div class="error-message"><?= htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="input-group">
                <label for="username">Korisničko ime</label>
                <input type="text" id="username" name="username" placeholder="Odaberite korisničko ime" required>
            </div>
            
            <div class="input-group">
                <label for="password">Lozinka</label>
                <input type="password" id="password" name="password" placeholder="Unesite lozinku" required>
            </div>

            <div class="input-group">
                <label for="confirm_password">Potvrdite lozinku</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Ponovite lozinku" required>
            </div>
            
            <button type="submit" class="btn-login">Registriraj se</button>
        </form>
        
        <p class="auth-switch">Već imate račun? <a href="login.php">Prijavite se ovdje</a></p>
    </div>
</div>

<?php 
include '../includes/footer.php'; 
?>