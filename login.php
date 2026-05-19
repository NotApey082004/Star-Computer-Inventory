<?php
session_start();
require_once 'db.php';
require_once 'csrf.php';
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: " . ($_SESSION['role'] === 'admin' ? 'admin_panel.php' : 'index.php'));
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) $error = "Security validation failed.";
    else {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['logged_in'] = true;
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            // log login
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $pdo->prepare("INSERT INTO login_history (username, ip_address, user_agent) VALUES (?,?,?)")->execute([$username, $ip, $ua]);
            header("Location: " . ($user['role'] === 'admin' ? 'admin_panel.php' : 'index.php'));
            exit;
        } else $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Star Inventory Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body{background:linear-gradient(135deg,#1e3c72,#2b3b4e);height:100vh;display:flex;align-items:center;justify-content:center;}.login-box{background:white;border-radius:2rem;padding:2rem;max-width:400px;width:100%;}
    </style>
</head>

<body>
    <div class="login-box text-center"><i class="fas fa-microchip fa-3x text-primary"></i>
        <h3>Star Computer Inventory</h3>
        <div class="badge bg-warning text-dark mb-3">STAFF / ADMIN LOGIN</div>
        <?php if($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
            <form method="post">
                <?= csrf_field() ?>
                    <div class="mb-3">
                        <input type="text" name="username" class="form-control" placeholder="Username" required autofocus>
                    </div>
                    <div class="mb-3">
                        <input type="password" name="password" class="form-control" placeholder="Password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Login</button>
            </form>
    </div>
</body>

</html>