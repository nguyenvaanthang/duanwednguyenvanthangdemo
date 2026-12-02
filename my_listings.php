<?php
require_once "config.php";
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$email = $conn->real_escape_string($_SESSION['user']['email']);
$tab = $_GET['tab'] ?? 'listings';

// Xử lý đánh dấu đã thuê / còn trống hoặc xóa tin
if (isset($_GET['toggle_rented'])) {
    $lid = (int)$_GET['toggle_rented'];
    $conn->query("UPDATE listings SET is_rented = 1 - is_rented WHERE id=$lid AND owner_email='$email'");
    header("Location: my_listings.php?tab=listings"); exit();
}
if (isset($_GET['del'])) {
    $lid = (int)$_GET['del'];
    $conn->query("DELETE FROM listings WHERE id=$lid AND owner_email='$email'");
    header("Location: my_listings.php?tab=listings"); exit();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý cá nhân - RentMap</title>
    <link rel="stylesheet" href="thang.css">
</head>
<body>
    <?php include "header.php"; ?>

    <section class="account-page active-page">
        <div class="account-page-header">
            <div class="account-page-title">
                <h1>📂 Không gian quản lý của tôi</h1>
                <p>Theo dõi tin đăng, trạng thái đặt cọc Vinhome, lịch hẹn xem phòng và danh sách yêu thích.</p>
            </div>
            <a href="index.php" class="back-arrow-btn">←</a>
        </div>

        <div class="account-shell">
            <div class="admin-tabs">
                <a href="my_listings.php?tab=listings" class="admin-tab-btn <?= $tab === 'listings' ? 'active' : '' ?>">📋 Tin đã đăng</a>
                <a href="my_listings.php?tab=deposits" class="admin-tab-btn <?= $tab === 'deposits' ? 'active' : '' ?>">💳 Đặt cọc của tôi</a>
                <a href="my_listings.php?tab=bookings" class="admin-tab-btn <?= $tab === 'bookings' ? 'active' : '' ?>">📅 Lịch hẹn xem phòng</a>
                <a href="my_listings.php?tab=favorites" class="admin-tab-btn <?= $tab === 'favorites' ? 'active' : '' ?>">❤️ Tin đã lưu</a>
            </div>

            <?php if ($tab === 'listings'): ?>
                <?php $res = $conn->query("SELECT * FROM listings WHERE owner_email='$email' ORDER BY id DESC"); ?>
                <?php if ($res && $res->num_rows > 0): ?>
                    <?php while ($item = $res->fetch_assoc()): ?>
                        <div class="admin-card-item">
                            <div>
                                <h3><?= htmlspecialchars($item['title']) ?> <?= $item['is_rented'] ? '<span style="color:#dc2626;">(Đã cho thuê)</span>' : '' ?></h3>
                                <p>💰 <?= number_format($item['price'], 0, ',', '.') ?>đ/tháng | Trạng thái duyệt: <strong><?= $item['status'] ?></strong></p>
                            </div>
                            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                <a href="detail.php?id=<?= $item['id'] ?>" style="padding:8px 12px; background:#2563eb; color:#fff; border-radius:8px; font-weight:bold;">👁️ Xem</a>
                                <a href="my_listings.php?toggle_rented=<?= $item['id'] ?>" style="padding:8px 12px; background:#f59e0b; color:#fff; border-radius:8px; font-weight:bold;">
                                    <?= $item['is_rented'] ? '🔓 Mở lại phòng' : '🔒 Báo hết phòng' ?>
                                </a>
                                <a href="my_listings.php?del=<?= $item['id'] ?>" onclick="return confirm('Xóa tin này?')" style="padding:8px 12px; background:#dc2626; color:#fff; border-radius:8px; font-weight:bold;">🗑️ Xóa</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="padding:30px; text-align:center; color:#64748b;">Bạn chưa đăng tin nào. <a href="post.php" style="color:#2563eb; font-weight:bold;">Đăng tin ngay →</a></p>
                <?php endif; ?>

            <?php elseif ($tab === 'deposits'): ?>
                <?php $deps = $conn->query("SELECT * FROM deposits WHERE user_email='$email' ORDER BY id DESC"); ?>
                <?php if ($deps && $deps->num_rows > 0): ?>
                    <?php while ($d = $deps->fetch_assoc()): ?>
                        <div class="admin-card-item">
                            <div>
                                <h3>🏢 <?= htmlspecialchars($d['listing_title']) ?> (Mã căn #<?= (int)$d['listing_id'] ?>)</h3>
                                <p>💰 Tiền cọc: <strong style="color:#dc2626;"><?= number_format($d['amount'], 0, ',', '.') ?>đ</strong> | 🕒 Ngày gửi: <?= $d['created_at'] ?></p>
                            </div>
                            <div>
                                <?php if ($d['status'] === 'CONFIRMED'): ?>
                                    <span style="padding:8px 14px; background:#dcfce7; color:#15803d; border-radius:8px; font-weight:bold;">✅ Đã xác nhận giữ căn</span>
                                <?php else: ?>
                                    <span style="padding:8px 14px; background:#fef3c7; color:#b45309; border-radius:8px; font-weight:bold;">⏳ Chờ Admin xác nhận</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="padding:30px; text-align:center; color:#64748b;">Bạn chưa có giao dịch đặt cọc Vinhome nào.</p>
                <?php endif; ?>

            <?php elseif ($tab === 'bookings'): ?>
                <?php $books = $conn->query("SELECT b.*, l.title FROM bookings b LEFT JOIN listings l ON b.listing_id = l.id WHERE b.user_email='$email' ORDER BY b.id DESC"); ?>
                <?php if ($books && $books->num_rows > 0): ?>
                    <?php while ($b = $books->fetch_assoc()): ?>
                        <div class="admin-card-item">
                            <div>
                                <h3>🏠 <?= htmlspecialchars($b['title'] ?? 'Phòng #' . $b['listing_id']) ?></h3>
                                <p>📅 Ngày hẹn: <strong><?= htmlspecialchars($b['booking_date']) ?></strong> lúc <strong><?= htmlspecialchars($b['booking_time']) ?></strong> | Ghi chú: <?= htmlspecialchars($b['note'] ?: 'Không có') ?></p>
                            </div>
                            <a href="detail.php?id=<?= (int)$b['listing_id'] ?>" style="padding:8px 14px; background:#0d9488; color:#fff; border-radius:8px; font-weight:bold;">Xem phòng</a>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="padding:30px; text-align:center; color:#64748b;">Bạn chưa đặt lịch hẹn xem phòng nào.</p>
                <?php endif; ?>

            <?php elseif ($tab === 'favorites'): ?>
                <div id="favoritesContainer"></div>
                <script>
                    const favs = JSON.parse(localStorage.getItem("rentmap_favs") || "[]");
                    const container = document.getElementById("favoritesContainer");
                    if (favs.length === 0) {
                        container.innerHTML = '<p style="padding:30px; text-align:center; color:#64748b;">Danh sách yêu thích đang trống. Hãy bấm nút "❤️ Lưu tin" ở trang chi tiết phòng!</p>';
                    } else {
                        container.innerHTML = favs.map(item => `
                            <div class="admin-card-item">
                                <div>
                                    <h3>❤️ ${item.title}</h3>
                                    <p>📍 ${item.address} | 💰 <strong style="color:#dc2626;">${Number(item.price).toLocaleString('vi-VN')}đ/tháng</strong></p>
                                </div>
                                <div style="display:flex; gap:8px;">
                                    <a href="detail.php?id=${item.id}" style="padding:8px 14px; background:#2563eb; color:#fff; border-radius:8px; font-weight:bold;">Xem chi tiết</a>
                                    <button onclick="removeFav(${item.id})" style="padding:8px 14px; background:#dc2626; color:#fff; border:none; border-radius:8px; font-weight:bold; cursor:pointer;">Bỏ lưu</button>
                                </div>
                            </div>
                        `).join("");
                    }
                    function removeFav(id) {
                        const updated = JSON.parse(localStorage.getItem("rentmap_favs") || "[]").filter(i => i.id !== id);
                        localStorage.setItem("rentmap_favs", JSON.stringify(updated));
                        location.reload();
                    }
                </script>
            <?php endif; ?>
        </div>
    </section>

    <?php include "footer.php"; ?>
</body>
</html>