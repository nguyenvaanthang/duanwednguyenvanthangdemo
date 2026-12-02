<?php
require_once "config.php";
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
$u = $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Hồ sơ cá nhân - RentMap</title>
    <link rel="stylesheet" href="thang.css">
</head>
<body>
    <?php include "header.php"; ?>

    <section class="account-page active-page">
        <div class="account-page-header">
            <div class="account-page-title">
                <h1>👤 Hồ sơ cá nhân</h1>
                <p>Thông tin tài khoản RentMap của bạn.</p>
            </div>
            <a href="index.php" class="back-arrow-btn">←</a>
        </div>

        <div class="account-shell profile-shell">
            <div class="profile-header-card">
                <div class="profile-avatar-box"><div class="profile-avatar-icon">👤</div></div>
                <div class="profile-main-info">
                    <h2><?= htmlspecialchars($u['full_name']) ?></h2>
                    <span class="role-badge <?= $u['role'] === 'ADMIN' ? 'admin' : '' ?>">
                        <?= $u['role'] === 'ADMIN' ? '🛡️ Quản Trị Viên' : '👤 Thành viên' ?>
                    </span>
                </div>
            </div>

            <div class="profile-details-grid">
                <div class="profile-detail-card">
                    <div class="detail-icon">📧</div>
                    <div><label>Email</label><strong><?= htmlspecialchars($u['email']) ?></strong></div>
                </div>
                <div class="profile-detail-card">
                    <div class="detail-icon">📞</div>
                    <div><label>Số điện thoại</label><strong><?= htmlspecialchars($u['phone'] ?: 'Chưa cập nhật') ?></strong></div>
                </div>
            </div>
        </div>
    </section>

    <?php include "footer.php"; ?>
</body>
</html>