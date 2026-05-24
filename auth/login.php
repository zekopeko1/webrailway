<?php
session_start();
include '../config/db.php';
include '../includes/header.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, lozinka FROM korisnici WHERE korisnicko_ime = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['lozinka'])) {
        $_SESSION['user_id'] = $user['id'];
        header("Location: ../index.php");
        exit;
    } else {
        $error = "Pogrešno ime ili lozinka!";
    }
}
?>

<link rel="stylesheet" href="../public/style/style.css">

<div class="login-wrapper">
    <div class="login-box">
        <h2>Prijava u sustav</h2>
        
        <?php if (!empty($error)): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="input-group">
                <label for="username">Korisničko ime</label>
                <input type="text" id="username" name="username" placeholder="Unesite korisničko ime" required>
            </div>
            
            <div class="input-group">
                <label for="password">Lozinka</label>
                <input type="password" id="password" name="password" placeholder="Unesite lozinku" required>
            </div>
            
            <button type="submit" class="btn-login">Prijavi se</button>
        </form>
        
        <p class="auth-switch">Nemate račun? <a href="register.php">Registrirajte se ovdje</a></p>
    </div>
</div>

<?php 
include '../includes/footer.php'; 
?>