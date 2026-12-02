<?php
require_once "config.php";
date_default_timezone_set('Asia/Ho_Chi_Minh');

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'ADMIN') {
    header("Location: login.php");
    exit();
}

// Tự động bổ sung cột thời gian đăng (created_at) nếu bảng listings chưa có
$checkCol = $conn->query("SHOW COLUMNS FROM listings LIKE 'created_at'");
if ($checkCol && $checkCol->num_rows === 0) {
    $conn->query("ALTER TABLE listings ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
}

// Các thao tác quản trị của Admin

//duyệt tin 
if (isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    $conn->query("UPDATE listings SET status='APPROVED' WHERE id=$id");
    header("Location: admin.php"); exit();
}
//từ chối tin 
if (isset($_GET['reject'])) {
    $id = (int)$_GET['reject'];
    $conn->query("UPDATE listings SET status='REJECTED' WHERE id=$id");
    header("Location: admin.php"); exit();
}
// gán hoặc bỏ víp 
if (isset($_GET['toggle_vip'])) {
    $id = (int)$_GET['toggle_vip'];
    $conn->query("UPDATE listings SET is_vip = 1 - is_vip WHERE id=$id");
    header("Location: admin.php"); exit();
}
// xóa người dùng 
if (isset($_GET['del_user'])) {
    $uid = (int)$_GET['del_user'];
    $conn->query("DELETE FROM users WHERE id=$uid AND role != 'ADMIN'");
    header("Location: admin.php?tab=users"); exit();
}
// xóa báo cáo vi phạm 
if (isset($_GET['del_report'])) {
    $rid = (int)$_GET['del_report'];
    $conn->query("DELETE FROM reports WHERE id=$rid");
    header("Location: admin.php?tab=reports"); exit();
}
//xóa đơn đặt cọc 
if (isset($_GET['confirm_deposit'])) {
    $did = (int)$_GET['confirm_deposit'];
    $dep = $conn->query("SELECT listing_id FROM deposits WHERE id=$did")->fetch_assoc();
    if ($dep) {
        $lid = (int)$dep['listing_id'];
        $conn->query("UPDATE deposits SET status='CONFIRMED' WHERE id=$did");
        $conn->query("UPDATE listings SET is_rented=1 WHERE id=$lid");
    }
    header("Location: admin.php?tab=deposits"); exit();
}
if (isset($_GET['del_deposit'])) {
    $did = (int)$_GET['del_deposit'];
    $conn->query("DELETE FROM deposits WHERE id=$did");
    header("Location: admin.php?tab=deposits"); exit();
}

$tab = $_GET['tab'] ?? 'listings';

// Thống kê tổng quan
$totalListings = $conn->query("SELECT COUNT(*) AS c FROM listings")->fetch_assoc()['c'];
$pendingListings = $conn->query("SELECT COUNT(*) AS c FROM listings WHERE status='PENDING'")->fetch_assoc()['c'];
$approvedListings = $conn->query("SELECT COUNT(*) AS c FROM listings WHERE status='APPROVED'")->fetch_assoc()['c'];
$totalReports = $conn->query("SELECT COUNT(*) AS c FROM reports")->fetch_assoc()['c'];
$totalDeposits = 0;
$depCountRes = $conn->query("SELECT COUNT(*) AS c FROM deposits WHERE status='PENDING'");
if ($depCountRes) $totalDeposits = $depCountRes->fetch_assoc()['c'];

// Thống kê số tài khoản đăng tin trong 1 ngày & số bài được đăng trong 1 tháng
$statDate  = isset($_GET['stat_date']) && $_GET['stat_date'] !== '' ? $conn->real_escape_string($_GET['stat_date']) : date('Y-m-d');
$statMonth = isset($_GET['stat_month']) && $_GET['stat_month'] !== '' ? $conn->real_escape_string($_GET['stat_month']) : date('Y-m');

$resUsersToday = $conn->query("SELECT COUNT(DISTINCT owner_email) AS c FROM listings WHERE DATE(created_at) = '$statDate'");
$accountsPostedToday = ($resUsersToday) ? (int)$resUsersToday->fetch_assoc()['c'] : 0;

$resPostsMonth = $conn->query("SELECT COUNT(*) AS c FROM listings WHERE DATE_FORMAT(created_at, '%Y-%m') = '$statMonth'");
$postsThisMonth = ($resPostsMonth) ? (int)$resPostsMonth->fetch_assoc()['c'] : 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Trang Quản Trị - RentMap</title>
    <link rel="stylesheet" href="thang.css">
</head>
<body>
    <?php include "header.php"; ?>

    <section class="account-page active-page">
        <div class="account-page-header">
            <div class="account-page-title">
                <h1>🛡️ Trang Quản Trị Viên (Admin)</h1>
                <p>Kiểm duyệt tin đăng, quản lý người dùng, đặt cọc và xử lý báo cáo vi phạm.</p>
            </div>
            <a href="index.php" class="back-arrow-btn">←</a>
        </div>

        <div class="account-shell">
            <!-- BỘ LỌC & THỐNG KÊ THEO NGÀY / THÁNG -->
            <div style="background: rgba(13, 148, 136, 0.06); border: 1px solid rgba(13, 148, 136, 0.25); border-radius: 14px; padding: 16px; margin-bottom: 20px;">
                <form method="GET" action="admin.php" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center; margin-bottom: 14px;">
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                    <strong style="font-size: 15px;">📊 Thống kê hoạt động đăng tin:</strong>
                    <label style="font-size: 13px; display: flex; align-items: center; gap: 6px;">
                        Ngày:
                        <input type="date" name="stat_date" value="<?= htmlspecialchars($statDate) ?>" style="padding: 5px 10px; border-radius: 8px; border: 1px solid #cbd5e1;">
                    </label>
                    <label style="font-size: 13px; display: flex; align-items: center; gap: 6px;">
                        Tháng:
                        <input type="month" name="stat_month" value="<?= htmlspecialchars($statMonth) ?>" style="padding: 5px 10px; border-radius: 8px; border: 1px solid #cbd5e1;">
                    </label>
                    <button type="submit" style="background: #0d9488; color: #fff; border: none; padding: 6px 14px; border-radius: 8px; cursor: pointer; font-weight: bold;">Xem thống kê</button>
                </form>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 14px;">
                    <div class="admin-stat-card" style="border-left: 4px solid #0d9488; text-align: left;">
                        <h3>👤 Tài khoản đăng tin (Ngày <?= date('d/m/Y', strtotime($statDate)) ?>)</h3>
                        <strong style="color: #0d9488;"><?= $accountsPostedToday ?> <span style="font-size: 14px; font-weight: normal;">tài khoản</span></strong>
                    </div>
                    <div class="admin-stat-card" style="border-left: 4px solid #6366f1; text-align: left;">
                        <h3>📝 Tổng bài được đăng (Tháng <?= date('m/Y', strtotime($statMonth . '-01')) ?>)</h3>
                        <strong style="color: #6366f1;"><?= $postsThisMonth ?> <span style="font-size: 14px; font-weight: normal;">bài viết</span></strong>
                    </div>
                </div>
            </div>

            <!-- THỐNG KÊ TỔNG QUAN -->
            <div class="admin-stats-grid">
                <div class="admin-stat-card"><h3>📦 Tổng tin đăng</h3><strong><?= $totalListings ?></strong></div>
                <div class="admin-stat-card"><h3>⏳ Tin chờ duyệt</h3><strong><?= $pendingListings ?></strong></div>
                <div class="admin-stat-card"><h3>✅ Tin đã duyệt</h3><strong><?= $approvedListings ?></strong></div>
                <div class="admin-stat-card"><h3>💳 Cọc chờ duyệt</h3><strong><?= $totalDeposits ?></strong></div>
                <div class="admin-stat-card"><h3>🚩 Báo cáo vi phạm</h3><strong><?= $totalReports ?></strong></div>
            </div>

            <div class="admin-tabs">
                <a href="admin.php?tab=listings" class="admin-tab-btn <?= $tab === 'listings' ? 'active' : '' ?>">📋 Duyệt tin đăng</a>
                <a href="admin.php?tab=deposits" class="admin-tab-btn <?= $tab === 'deposits' ? 'active' : '' ?>">💳 Quản lý Đặt cọc</a>
                <a href="admin.php?tab=users" class="admin-tab-btn <?= $tab === 'users' ? 'active' : '' ?>">👥 Quản lý người dùng</a>
                <a href="admin.php?tab=reports" class="admin-tab-btn <?= $tab === 'reports' ? 'active' : '' ?>">🚩 Quản lý Báo cáo</a>
            </div>

            <?php if ($tab === 'listings'): ?>
                <?php $res = $conn->query("SELECT * FROM listings ORDER BY id DESC"); ?>
                <?php while ($item = $res->fetch_assoc()): ?>
                    <div class="admin-card-item">
                        <div>
                            <h3><?= htmlspecialchars($item['title']) ?> <?= $item['is_vip'] ? '⭐ VIP' : '' ?></h3>
                            <p>
                                👤 Người đăng: <strong><?= htmlspecialchars($item['owner_email']) ?></strong> 
                                | Trạng thái: <strong><?= $item['status'] ?></strong>
                                | <span style="color: #0d9488; font-weight: 600;">🕒 Giờ đăng: <?= !empty($item['created_at']) ? date('H:i - d/m/Y', strtotime($item['created_at'])) : 'Chưa cập nhật' ?></span>
                            </p>
                        </div>
                        <div style="display:flex; gap:8px;">
                            <?php if ($item['status'] !== 'APPROVED'): ?>
                                <a href="admin.php?approve=<?= $item['id'] ?>" style="padding:8px 14px; background:#16a34a; color:white; border-radius:8px; font-weight:bold;">✅ Duyệt</a>
                            <?php endif; ?>
                            <?php if ($item['status'] !== 'REJECTED'): ?>
                                <a href="admin.php?reject=<?= $item['id'] ?>" style="padding:8px 14px; background:#dc2626; color:white; border-radius:8px; font-weight:bold;">❌ Từ chối</a>
                            <?php endif; ?>
                            <a href="admin.php?toggle_vip=<?= $item['id'] ?>" style="padding:8px 14px; background:#f59e0b; color:white; border-radius:8px; font-weight:bold;">
                                <?= $item['is_vip'] ? '⭐ Bỏ VIP' : '⭐ Gán VIP' ?>
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>

            <?php elseif ($tab === 'deposits'): ?>
                <?php $deps = $conn->query("SELECT * FROM deposits ORDER BY id DESC"); ?>
                <?php if ($deps && $deps->num_rows > 0): ?>
                    <?php while ($d = $deps->fetch_assoc()): ?>
                        <div class="admin-card-item">
                            <div>
                                <h3>🏢 <?= htmlspecialchars($d['listing_title']) ?> (Mã #<?= (int)$d['listing_id'] ?>)</h3>
                                <p>👤 Khách đặt: <strong><?= htmlspecialchars($d['user_email']) ?></strong> | 💰 Số tiền: <strong style="color:#dc2626;"><?= number_format($d['amount'], 0, ',', '.') ?>đ</strong> | Trạng thái: <strong><?= $d['status'] === 'CONFIRMED' ? '✅ ĐÃ XÁC NHẬN' : '⏳ CHỜ KIỂM TRA' ?></strong></p>
                            </div>
                            <div style="display:flex; gap:8px;">
                                <?php if ($d['status'] !== 'CONFIRMED'): ?>
                                    <a href="admin.php?confirm_deposit=<?= $d['id'] ?>" style="padding:8px 14px; background:#16a34a; color:white; border-radius:8px; font-weight:bold;">✅ Xác nhận đã cọc</a>
                                <?php endif; ?>
                                <a href="admin.php?del_deposit=<?= $d['id'] ?>" onclick="return confirm('Xóa đơn đặt cọc này?')" style="padding:8px 14px; background:#dc2626; color:white; border-radius:8px; font-weight:bold;">🗑️ Xóa</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="padding:30px; text-align:center; color:#64748b;">Chưa có yêu cầu đặt cọc Vinhome nào.</p>
                <?php endif; ?>

            <?php elseif ($tab === 'users'): ?>
                <?php $users = $conn->query("SELECT * FROM users ORDER BY id DESC"); ?>
                <?php while ($u = $users->fetch_assoc()): ?>
                    <div class="admin-card-item">
                        <div>
                            <h3>👤 <?= htmlspecialchars($u['full_name']) ?> (<?= $u['role'] ?>)</h3>
                            <p>📧 <?= htmlspecialchars($u['email']) ?> | 📞 <?= htmlspecialchars($u['phone']) ?></p>
                        </div>
                        <?php if ($u['role'] !== 'ADMIN'): ?>
                            <a href="admin.php?del_user=<?= $u['id'] ?>" onclick="return confirm('Xóa tài khoản này?')" style="padding:8px 14px; background:#dc2626; color:white; border-radius:8px; font-weight:bold;">🗑️ Xóa</a>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>

            <?php elseif ($tab === 'reports'): ?>
                <?php $reps = $conn->query("SELECT * FROM reports ORDER BY id DESC"); ?>
                <?php while ($r = $reps->fetch_assoc()): ?>
                    <div class="admin-card-item">
                        <div>
                            <h3 style="color:#dc2626;">🚩 <?= htmlspecialchars($r['listing_title']) ?></h3>
                            <p>Lý do: <?= htmlspecialchars($r['reason']) ?></p>
                        </div>
                        <a href="admin.php?del_report=<?= $r['id'] ?>" style="padding:8px 14px; background:#dc2626; color:white; border-radius:8px; font-weight:bold;">🗑️ Xóa báo cáo</a>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </section>

    <?php include "footer.php"; ?>
</body>
</html>