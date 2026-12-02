<?php
$currentUser = $_SESSION['user'] ?? null;
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<?php if ($currentPage === 'index.php'): ?>
<!-- MÀN HÌNH CHÀO RENTMAP SPLASH SCREEN (CHỈ HIỆN 1 LẦN KHI MỚI VÀO TRANG CHỦ) -->
<div id="rentmapSplash" class="rm-splash" style="display: none;">
    <div class="rm-circle c1"></div>
    <div class="rm-circle c2"></div>
    <div class="rm-circle c3"></div>

    <span class="rm-float-icon i1">🏠</span>
    <span class="rm-float-icon i2">🗺️</span>
    <span class="rm-float-icon i3">📍</span>
    <span class="rm-float-icon i4">🏢</span>
    <span class="rm-float-icon i5">❤️</span>
    <span class="rm-float-icon i6">🔑</span>

    <div class="rm-splash-center">
        <div class="rm-logo-ring">
            <span class="rm-logo-house">🏠</span>
        </div>
        <h1 class="rm-splash-title">RentMap</h1>
        <p class="rm-splash-sub">TÌM CHỖ Ở • ĐĂNG TIN • KẾT NỐI</p>
        <div class="rm-dots">
            <span></span><span></span><span></span>
        </div>
    </div>
</div>

<style>
    .rm-splash {
        position: fixed;
        inset: 0;
        z-index: 99999;
        background: linear-gradient(135deg, #064e3b 0%, #0f766e 55%, #14b8a6 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        transition: opacity 0.6s ease, visibility 0.6s ease;
    }
    .rm-splash.hide {
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
    }
    .rm-circle {
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.08);
        pointer-events: none;
    }
    .rm-circle.c1 { width: 260px; height: 260px; top: -60px; left: -40px; }
    .rm-circle.c2 { width: 140px; height: 140px; top: 22%; right: 26%; }
    .rm-circle.c3 { width: 320px; height: 320px; bottom: -80px; right: -40px; }

    .rm-float-icon {
        position: absolute;
        font-size: 24px;
        opacity: 0.85;
        animation: rmFloat 3s ease-in-out infinite;
        user-select: none;
    }
    .rm-float-icon.i1 { top: 18%; left: 16%; animation-delay: 0s; }
    .rm-float-icon.i2 { top: 48%; left: 7%; animation-delay: 0.4s; }
    .rm-float-icon.i3 { bottom: 22%; left: 13%; animation-delay: 0.8s; }
    .rm-float-icon.i4 { top: 20%; right: 20%; animation-delay: 0.2s; }
    .rm-float-icon.i5 { top: 47%; right: 12%; animation-delay: 0.6s; }
    .rm-float-icon.i6 { bottom: 20%; right: 16%; animation-delay: 1s; }

    .rm-splash-center {
        text-align: center;
        color: #ffffff;
        z-index: 2;
        animation: rmPopIn 0.6s ease-out;
    }
    .rm-logo-ring {
        width: 86px;
        height: 86px;
        margin: 0 auto 14px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.14);
        border: 2px solid rgba(255, 255, 255, 0.35);
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    }
    .rm-logo-house { font-size: 40px; }
    .rm-splash-title {
        font-size: 36px;
        font-weight: 800;
        margin: 0 0 6px;
        letter-spacing: 0.5px;
    }
    .rm-splash-sub {
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 2px;
        margin: 0 0 16px;
        opacity: 0.92;
    }
    .rm-dots {
        display: flex;
        justify-content: center;
        gap: 7px;
    }
    .rm-dots span {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #ffffff;
        animation: rmPulse 1.2s infinite ease-in-out;
    }
    .rm-dots span:nth-child(2) { animation-delay: 0.2s; }
    .rm-dots span:nth-child(3) { animation-delay: 0.4s; }

    @keyframes rmFloat {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-10px); }
    }
    @keyframes rmPopIn {
        from { opacity: 0; transform: scale(0.9); }
        to { opacity: 1; transform: scale(1); }
    }
    @keyframes rmPulse {
        0%, 80%, 100% { opacity: 0.3; transform: scale(0.85); }
        40% { opacity: 1; transform: scale(1.2); }
    }
</style>

<script>
    (function () {
        const splash = document.getElementById("rentmapSplash");
        if (!splash) return;

        // Chỉ hiện 1 lần trong mỗi phiên mở trình duyệt
        if (!sessionStorage.getItem("rentmap_splash_shown")) {
            splash.style.display = "flex";
            sessionStorage.setItem("rentmap_splash_shown", "1");

            setTimeout(function () {
                splash.classList.add("hide");
            }, 1500);
        }
    })();
</script>
<?php endif; ?>

<header class="header">
    <div class="logo" onclick="window.location.href='index.php'">🏠 <span>Rent</span>Map</div>

    <!-- Nút mở menu trên điện thoại -->
    <button type="button" class="mobile-nav-toggle" onclick="document.getElementById('mainNavMenu').classList.toggle('open')">☰</button>

    <nav class="menu" id="mainNavMenu">
        <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">🏠 Trang chủ</a>
        <a href="rooms.php" class="<?= $currentPage === 'rooms.php' ? 'active' : '' ?>">🏠 Phòng trọ</a>
        <a href="vinhome.php" class="<?= $currentPage === 'vinhome.php' ? 'active' : '' ?>">🏢 Vinhome</a>
        <a href="map.php" class="<?= $currentPage === 'map.php' ? 'active' : '' ?>">🗺️ Bản đồ</a>
        <a href="<?= $currentUser ? 'post.php' : 'login.php' ?>" class="<?= $currentPage === 'post.php' ? 'active' : '' ?>">➕ Đăng tin</a>
    </nav>

    <div class="header-right">
        <button class="dark-mode-toggle" onclick="toggleDarkMode()" title="Chuyển chế độ Sáng/Tối">🌙</button>

        <?php if (!$currentUser): ?>
            <a href="login.php" class="login-btn">Đăng nhập</a>
            <a href="register.php" class="register-btn">Đăng ký</a>
        <?php else: ?>
            <?php $isAdmin = ($currentUser['role'] === 'ADMIN'); ?>
            <div class="account-menu">
                <button class="account-button" onclick="toggleAccountMenu()">
                    <span><?= $isAdmin ? '🛡️' : '👤' ?></span>
                    <span><?= htmlspecialchars($currentUser['full_name']) ?></span>
                </button>
                <div id="accountDropdown" class="account-dropdown">
                    <?php if ($isAdmin): ?>
                        <a href="admin.php" style="color:#2563eb; font-weight:bold;">🛡️ Trang Quản Trị</a>
                    <?php endif; ?>
                    <a href="profile.php">👤 Hồ sơ cá nhân</a>
                    <a href="my_listings.php">📋 Tin của tôi</a>
                    <a href="my_listings.php?tab=deposits">💳 Đặt cọc & Lịch hẹn</a>
                    <a href="logout.php" style="color:#dc2626;">🚪 Đăng xuất</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</header>

<!-- CSS BỔ SUNG CHO GIAO DIỆN ĐIỆN THOẠI -->
<style>
    .mobile-nav-toggle {
        display: none;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.25);
        color: inherit;
        font-size: 20px;
        padding: 6px 12px;
        border-radius: 8px;
        cursor: pointer;
    }
    @media (max-width: 860px) {
        .header { flex-wrap: wrap; gap: 10px; padding: 12px 16px; }
        .mobile-nav-toggle { display: inline-block; order: 2; }
        .header-right { order: 3; margin-left: auto; }
        .menu {
            display: none;
            width: 100%;
            flex-direction: column;
            order: 4;
            padding-top: 10px;
            border-top: 1px solid rgba(148, 163, 184, 0.25);
        }
        .menu.open { display: flex; }
        .menu a { width: 100%; padding: 10px 12px; }
    }
</style>