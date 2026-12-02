<?php
require_once "config.php";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $conn->real_escape_string(strtolower(trim($_POST['email'])));
    $password = $conn->real_escape_string($_POST['password']);

    $res = $conn->query("SELECT * FROM users WHERE email='$email' AND password='$password'");
    if ($user = $res->fetch_assoc()) {
        if ($user['status'] === 'BLOCKED') {
            $error = "Tài khoản của bạn đã bị khóa!";
        } else {
            $_SESSION['user'] = $user;
            if ($user['role'] === 'ADMIN') {
                header("Location: admin.php");
            } else {
                header("Location: index.php");
            }
            exit();
        }
    } else {
        $error = "Email hoặc mật khẩu không chính xác!";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - RentMap</title>
    <link rel="stylesheet" href="thang.css">
</head>
<body>
    <div class="auth-page active-page">
        <div class="auth-background">
            <div class="auth-card">
                <a href="index.php" class="back-arrow-btn auth-back" title="Quay lại trang chủ">←</a>
                <div class="auth-logo">🏠 <span>Rent</span>Map</div>
                <h1>Đăng nhập</h1>
                <p class="subtitle">Đăng nhập để tìm kiếm và đăng tin bất động sản</p>

                <?php if (isset($_GET['registered'])): ?>
                    <div style="background:#dcfce7; color:#15803d; padding:10px; border-radius:8px; margin-bottom:15px; font-size:13px; text-align:center;">
                        🎉 Đăng ký thành công! Vui lòng đăng nhập.
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div style="background:#fee2e2; color:#dc2626; padding:10px; border-radius:8px; margin-bottom:15px; font-size:13px; text-align:center;">
                        <?= $error ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" placeholder="Nhập email của bạn" required>
                    </div>
                    <div class="form-group">
                        <label>Mật khẩu</label>
                        <div class="password-box">
                            <input type="password" id="loginPassword" name="password" placeholder="Nhập mật khẩu" required>
                            <button type="button" onclick="toggleLoginPassword()">👁</button>
                        </div>
                    </div>
                    <div class="remember">
                        <label><input type="checkbox"> Ghi nhớ đăng nhập</label>
                    </div>
                    <button type="submit" class="login-button">Đăng nhập</button>
                </form>

                <div class="register-link">
                    Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a>
                </div>
            </div>
        </div>
    </div>
    <script>
        function toggleLoginPassword() {
            const pwd = document.getElementById("loginPassword");
            pwd.type = pwd.type === "password" ? "text" : "password";
        }
    </script>
</body>
</html>