<?php
require_once "config.php";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullName = $conn->real_escape_string(trim($_POST['fullName']));
    $phone = $conn->real_escape_string(trim($_POST['phone']));
    $email = $conn->real_escape_string(strtolower(trim($_POST['email'])));
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];

    if ($password !== $confirmPassword) {
        $error = "Mật khẩu nhập lại không khớp!";
    } else {
        $check = $conn->query("SELECT id FROM users WHERE email='$email'");
        if ($check->num_rows > 0) {
            $error = "Email này đã được đăng ký!";
        } else {
            $sql = "INSERT INTO users (full_name, phone, email, password, role, status) 
                    VALUES ('$fullName', '$phone', '$email', '$password', 'USER', 'ACTIVE')";
            if ($conn->query($sql)) {
                header("Location: login.php?registered=1");
                exit();
            } else {
                $error = "Lỗi đăng ký: " . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký - RentMap</title>
    <link rel="stylesheet" href="thang.css">
</head>
<body>
    <div class="auth-page active-page">
        <div class="auth-background">
            <div class="auth-card">
                <a href="index.php" class="back-arrow-btn auth-back" title="Quay lại trang chủ">←</a>
                <div class="auth-logo">🏠 <span>Rent</span>Map</div>
                <h1>Đăng ký tài khoản</h1>
                <p class="subtitle">Tạo tài khoản để tìm kiếm và đăng tin bất động sản</p>

                <?php if ($error): ?>
                    <div style="background:#fee2e2; color:#dc2626; padding:10px; border-radius:8px; margin-bottom:15px; font-size:13px; text-align:center;">
                        <?= $error ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="register.php">
                    <div class="form-group">
                        <label>Họ và tên</label>
                        <input type="text" name="fullName" placeholder="Nhập họ và tên" required>
                    </div>
                    <div class="form-group">
                        <label>Số điện thoại</label>
                        <input type="tel" name="phone" placeholder="Nhập số điện thoại" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" placeholder="Nhập email" required>
                    </div>
                    <div class="form-group">
                        <label>Mật khẩu</label>
                        <div class="password-box">
                            <input type="password" id="registerPassword" name="password" placeholder="Nhập mật khẩu" required>
                            <button type="button" onclick="togglePassword('registerPassword')">👁</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Nhập lại mật khẩu</label>
                        <div class="password-box">
                            <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Nhập lại mật khẩu" required>
                            <button type="button" onclick="togglePassword('confirmPassword')">👁</button>
                        </div>
                    </div>
                    <div class="terms">
                        <label><input type="checkbox" required> Tôi đồng ý với điều khoản dịch vụ</label>
                    </div>
                    <button type="submit" class="register-button">Đăng ký</button>
                </form>

                <div class="login-link">
                    Đã có tài khoản? <a href="login.php">Đăng nhập</a>
                </div>
            </div>
        </div>
    </div>
    <script>
        function togglePassword(id) {
            const input = document.getElementById(id);
            input.type = input.type === "password" ? "text" : "password";
        }
    </script>
</body>
</html>