<?php
require_once "config.php";
$location = trim($_GET['location'] ?? '');
$priceRange = $_GET['priceRange'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

$where = ["status = 'APPROVED'", "is_rented = 0", "type = 'vinhome'"];
if ($location !== '') {
    $safeLoc = $conn->real_escape_string($location);
    $where[] = "(location LIKE '%$safeLoc%' OR title LIKE '%$safeLoc%' OR address LIKE '%$safeLoc%')";
}
if ($priceRange === 'under5') {
    $where[] = "price < 5000000";
} elseif ($priceRange === '5to10') {
    $where[] = "price BETWEEN 5000000 AND 10000000";
} elseif ($priceRange === '10to20') {
    $where[] = "price BETWEEN 10000000 AND 20000000";
} elseif ($priceRange === 'over20') {
    $where[] = "price > 20000000";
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
    <title>Danh sách Căn hộ Vinhome - RentMap</title>
    <link rel="stylesheet" href="thang.css">
</head>
<body>
    <?php include "header.php"; ?>

    <section class="property-section" style="min-height: 80vh; padding-top: 40px;">
        <div class="section-title property-heading">
            <div>
                <span class="section-mini-title">DANH MỤC VINHOME</span>
                <h2>Căn hộ Vinhome cao cấp & Đầy đủ tiện ích</h2>
                <p>Hỗ trợ đặt cọc giữ căn trực tuyến qua VietQR an toàn, minh bạch.</p>
            </div>
        </div>

        <form method="GET" action="vinhome.php" class="search-box" style="margin: 0 auto 35px; grid-template-columns: 2fr 1.2fr 1.2fr auto;">
            <div class="search-item">
                <label>📍 Khu đô thị / Quận</label>
                <input type="text" name="location" value="<?= htmlspecialchars($location) ?>" placeholder="VD: Ocean Park, Smart City, Times City...">
            </div>
            <div class="search-item">
                <label>💰 Khoảng giá</label>
                <select name="priceRange" style="width:100%; border:none; background:transparent; font-size:14px; outline:none;">
                    <option value="">Tất cả mức giá</option>
                    <option value="under5" <?= $priceRange === 'under5' ? 'selected' : '' ?>>Dưới 5 triệu</option>
                    <option value="5to10" <?= $priceRange === '5to10' ? 'selected' : '' ?>>5 – 10 triệu</option>
                    <option value="10to20" <?= $priceRange === '10to20' ? 'selected' : '' ?>>10 – 20 triệu</option>
                    <option value="over20" <?= $priceRange === 'over20' ? 'selected' : '' ?>>Trên 20 triệu</option>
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
            <button type="submit" class="btn-search">🔍 Lọc căn hộ</button>
        </form>

        <div class="property-container">
            <?php if ($res && $res->num_rows > 0): ?>
                <?php while ($item = $res->fetch_assoc()): ?>
                    <div class="property-card <?= $item['is_vip'] ? 'is-vip' : '' ?>" onclick="window.location.href='detail.php?id=<?= $item['id'] ?>'">
                        <?php if ($item['is_vip']): ?><span class="vip-badge">⭐ VIP</span><?php endif; ?>
                        <div class="property-image vinhome-image" style="<?= !empty($item['image_url']) ? "background-image:url('" . htmlspecialchars($item['image_url']) . "')" : '' ?>">
                            <?php if (empty($item['image_url'])): ?><span class="image-icon">🏢</span><?php endif; ?>
                        </div>
                        <div class="property-info">
                            <span class="property-type vinhome-label">VINHOME</span>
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
                <p style="grid-column: 1 / -1; text-align:center; padding:40px; color:#64748b;">Không tìm thấy căn hộ Vinhome phù hợp với bộ lọc hiện tại.</p>
            <?php endif; ?>
        </div>
    </section>

    <?php include "footer.php"; ?>
</body>
</html>