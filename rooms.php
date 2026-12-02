<?php
require_once "config.php";
$location = trim($_GET['location'] ?? '');
$priceRange = $_GET['priceRange'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

$where = ["status = 'APPROVED'", "is_rented = 0", "type = 'room'"];
if ($location !== '') {
    $safeLoc = $conn->real_escape_string($location);
    $where[] = "(location LIKE '%$safeLoc%' OR title LIKE '%$safeLoc%' OR address LIKE '%$safeLoc%')";
}
if ($priceRange === 'under3') {
    $where[] = "price < 3000000";
} elseif ($priceRange === '3to5') {
    $where[] = "price BETWEEN 3000000 AND 5000000";
} elseif ($priceRange === '5to10') {
    $where[] = "price BETWEEN 5000000 AND 10000000";
} elseif ($priceRange === 'over10') {
    $where[] = "price > 10000000";
}

$orderBy = "is_vip DESC, id DESC";
if ($sort === 'price_asc') $orderBy = "price ASC";
elseif ($sort === 'price_desc') $orderBy = "price DESC";

$res = $conn->query("SELECT * FROM listings WHERE " . implode(" AND ", $where) . " ORDER BY $orderBy");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danh sách Phòng trọ - RentMap</title>
    <link rel="stylesheet" href="thang.css">
</head>
<body>
    <?php include "header.php"; ?>

    <section class="property-section" style="min-height: 80vh; padding-top: 40px;">
        <div class="section-title property-heading">
            <div>
                <span class="section-mini-title">DANH MỤC PHÒNG TRỌ</span>
                <h2>Phòng trọ sinh viên & Người đi làm</h2>
                <p>Tất cả phòng trọ đã được kiểm duyệt trên hệ thống.</p>
            </div>
        </div>

        <!-- Bộ lọc khoảng giá & sắp xếp ngay tại trang Phòng trọ -->
        <form method="GET" action="rooms.php" class="search-box" style="margin: 0 auto 35px; grid-template-columns: 2fr 1.2fr 1.2fr auto;">
            <div class="search-item">
                <label>📍 Khu vực / Quận</label>
                <input type="text" name="location" value="<?= htmlspecialchars($location) ?>" placeholder="VD: Cầu Giấy, Đống Đa, Hà Nội...">
            </div>
            <div class="search-item">
                <label>💰 Khoảng giá</label>
                <select name="priceRange" style="width:100%; border:none; background:transparent; font-size:14px; outline:none;">
                    <option value="">Tất cả mức giá</option>
                    <option value="under3" <?= $priceRange === 'under3' ? 'selected' : '' ?>>Dưới 3 triệu</option>
                    <option value="3to5" <?= $priceRange === '3to5' ? 'selected' : '' ?>>3 – 5 triệu</option>
                    <option value="5to10" <?= $priceRange === '5to10' ? 'selected' : '' ?>>5 – 10 triệu</option>
                    <option value="over10" <?= $priceRange === 'over10' ? 'selected' : '' ?>>Trên 10 triệu</option>
                </select>
            </div>
            <div class="search-item">
                <label>🔃 Sắp xếp</label>
                <select name="sort" style="width:100%; border:none; background:transparent; font-size:14px; outline:none;">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất & VIP</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
                </select>
            </div>
            <button type="submit" class="btn-search">🔍 Lọc phòng</button>
        </form>

        <div class="property-container">
            <?php if ($res && $res->num_rows > 0): ?>
                <?php while ($item = $res->fetch_assoc()): ?>
                    <div class="property-card <?= $item['is_vip'] ? 'is-vip' : '' ?>" onclick="window.location.href='detail.php?id=<?= $item['id'] ?>'">
                        <?php if ($item['is_vip']): ?><span class="vip-badge">⭐ VIP</span><?php endif; ?>
                        <div class="property-image room-image" style="<?= !empty($item['image_url']) ? "background-image:url('" . htmlspecialchars($item['image_url']) . "')" : '' ?>">
                            <?php if (empty($item['image_url'])): ?><span class="image-icon">🏠</span><?php endif; ?>
                        </div>
                        <div class="property-info">
                            <span class="property-type room-label">PHÒNG TRỌ</span>
                            <h3><?= htmlspecialchars($item['title']) ?></h3>
                            <p class="location">📍 <?= htmlspecialchars($item['location']) ?></p>
                            <div style="display:flex; justify-content:space-between; margin-top:10px;">
                                <p class="price"><?= number_format($item['price'], 0, ',', '.') ?>đ</p>
                                <span style="font-size:12px; color:#64748b;">👁 <?= (int)$item['views'] ?> lượt xem</span>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="grid-column: 1 / -1; text-align:center; padding:40px; color:#64748b;">Không tìm thấy phòng trọ phù hợp với bộ lọc hiện tại.</p>
            <?php endif; ?>
        </div>
    </section>

    <?php include "footer.php"; ?>
</body>
</html>