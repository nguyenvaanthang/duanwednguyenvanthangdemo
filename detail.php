<?php
require_once "config.php";
$id = (int)($_GET['id'] ?? 0);

// Tự động tạo bảng reviews nếu chưa có trong MySQL
$conn->query("CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    listing_id INT NOT NULL,
    user_name VARCHAR(100) NOT NULL,
    user_email VARCHAR(150) NOT NULL,
    rating INT DEFAULT 5,
    comment TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$alertMsg = "";

// 1. Xử lý gửi Hỏi đáp / Đánh giá
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['review_submit'])) {
    if (isset($_SESSION['user'])) {
        $uName = $conn->real_escape_string($_SESSION['user']['full_name']);
        $uEmail = $conn->real_escape_string($_SESSION['user']['email']);
        $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $comment = trim($_POST['comment'] ?? '');
        if ($comment !== '') {
            $safeComment = $conn->real_escape_string($comment);
            $conn->query("INSERT INTO reviews (listing_id, user_name, user_email, rating, comment) VALUES ($id, '$uName', '$uEmail', $rating, '$safeComment')");
            $alertMsg = "💬 Đã gửi câu hỏi / đánh giá của bạn thành công!";
        }
    }
}

// 2. Xử lý xóa bình luận (Admin hoặc chính chủ bình luận)
if (isset($_GET['del_review']) && isset($_SESSION['user'])) {
    $revId = (int)$_GET['del_review'];
    $currEmail = $conn->real_escape_string($_SESSION['user']['email']);
    $isAdm = ($_SESSION['user']['role'] ?? '') === 'ADMIN';
    if ($isAdm) {
        $conn->query("DELETE FROM reviews WHERE id = $revId AND listing_id = $id");
    } else {
        $conn->query("DELETE FROM reviews WHERE id = $revId AND listing_id = $id AND user_email = '$currEmail'");
    }
    header("Location: detail.php?id=$id#reviewSection");
    exit();
}

// 3. Xử lý đặt lịch hẹn
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['book_submit'])) {
    $date = $conn->real_escape_string($_POST['bookingDate']);
    $time = $conn->real_escape_string($_POST['bookingTime']);
    $note = $conn->real_escape_string($_POST['bookingNote']);
    $email = $_SESSION['user']['email'] ?? 'Khách vãng lai';
    $conn->query("INSERT INTO bookings (listing_id, user_email, booking_date, booking_time, note) VALUES ($id, '$email', '$date', '$time', '$note')");
    $alertMsg = "🎉 Đặt lịch hẹn xem phòng thành công! Bạn có thể theo dõi trong mục Quản lý & Đặt cọc.";
}

// 4. Xử lý xác nhận đặt cọc giữ căn Vinhome
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['deposit_submit'])) {
    $resTitle = $conn->query("SELECT title FROM listings WHERE id=$id")->fetch_assoc();
    $t = $conn->real_escape_string($resTitle['title'] ?? '');
    $email = $_SESSION['user']['email'] ?? 'Khách vãng lai';
    $depositAmount = (int)($_POST['depositAmount'] ?? 1000000);
    $conn->query("INSERT INTO deposits (listing_id, listing_title, user_email, amount, status) VALUES ($id, '$t', '$email', $depositAmount, 'PENDING')");
    $alertMsg = "💳 Đã ghi nhận yêu cầu đặt cọc giữ căn! Quản trị viên sẽ kiểm tra giao dịch và xác nhận sớm nhất.";
}

// 5. Xử lý báo cáo vi phạm
if (isset($_GET['report'])) {
    $resTitle = $conn->query("SELECT title FROM listings WHERE id=$id")->fetch_assoc();
    $t = $conn->real_escape_string($resTitle['title'] ?? '');
    $conn->query("INSERT INTO reports (listing_id, listing_title) VALUES ($id, '$t')");
    $alertMsg = "🚩 Đã gửi báo cáo tin vi phạm tới Quản trị viên!";
}

$conn->query("UPDATE listings SET views = views + 1 WHERE id = $id");
$property = $conn->query("SELECT * FROM listings WHERE id = $id")->fetch_assoc();
if (!$property) {
    header("Location: index.php");
    exit();
}

// Lấy thông tin SĐT chủ bài đăng từ bảng users
$ownerEmail = $conn->real_escape_string($property['owner_email'] ?? '');
$ownerInfo = $conn->query("SELECT full_name, phone FROM users WHERE email = '$ownerEmail'")->fetch_assoc();
$ownerName = $ownerInfo['full_name'] ?? 'Chủ nhà';
$ownerPhoneRaw = preg_replace('/[^0-9]/', '', $ownerInfo['phone'] ?? '0987654321');

// Lấy danh sách đánh giá & tính điểm trung bình
$reviewsRes = $conn->query("SELECT * FROM reviews WHERE listing_id = $id ORDER BY id DESC");
$statRes = $conn->query("SELECT COUNT(*) as total, AVG(rating) as avg_rating FROM reviews WHERE listing_id = $id")->fetch_assoc();
$totalReviews = (int)($statRes['total'] ?? 0);
$avgRating = $totalReviews > 0 ? round((float)$statRes['avg_rating'], 1) : 5.0;

// Gom danh sách hình ảnh
$defaultImg = 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80';
$allImages = [];
if (!empty($property['image_url'])) $allImages[] = $property['image_url'];
if (!empty($property['gallery_images'])) {
    $rawGallery = trim($property['gallery_images']);
    $decoded = json_decode($rawGallery, true);
    if (is_array($decoded)) {
        foreach ($decoded as $img) {
            if (!empty($img) && !in_array($img, $allImages)) $allImages[] = $img;
        }
    } else {
        foreach (array_map('trim', explode(',', $rawGallery)) as $img) {
            if (!empty($img) && !in_array($img, $allImages)) $allImages[] = $img;
        }
    }
}
if (empty($allImages)) $allImages[] = $defaultImg;
$mainImage = $allImages[0];

// Link VietQR Vinhome
$depositFee = 1000000;
$transferNote = "COC VINHOME " . $id;
$vietQrUrl = "https://img.vietqr.io/image/MB-115616668-compact2.png?amount=" . $depositFee . "&addInfo=" . urlencode($transferNote) . "&accountName=" . urlencode("NGUYEN VAN THANG");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($property['title']) ?> - RentMap</title>
    <link rel="stylesheet" href="thang.css">
    <style>
        .detail-gallery-wrapper { display: flex; flex-direction: column; background: #0f172a; position: relative; }
        .detail-gallery-wrapper .property-detail-image { flex: 1; min-height: 360px; transition: background-image 0.25s ease-in-out; position: relative; }
        .gallery-nav-btn { position: absolute; top: 50%; transform: translateY(-50%); background: rgba(15, 23, 42, 0.65); color: #fff; border: none; width: 36px; height: 36px; border-radius: 50%; font-size: 18px; font-weight: bold; cursor: pointer; display: flex; align-items: center; justify-content: center; z-index: 2; }
        .gallery-nav-btn:hover { background: #0d9488; }
        .gallery-prev-btn { left: 12px; }
        .gallery-next-btn { right: 12px; }
        .gallery-counter-badge { position: absolute; bottom: 12px; right: 12px; background: rgba(15, 23, 42, 0.75); color: #fff; font-size: 12px; font-weight: bold; padding: 4px 10px; border-radius: 999px; }
        .gallery-thumbs-strip { display: flex; gap: 8px; padding: 10px 12px; background: #f8fafc; border-top: 1px solid #e2e8f0; overflow-x: auto; }
        .gallery-thumb-item { width: 68px; height: 54px; flex-shrink: 0; border-radius: 8px; object-fit: cover; cursor: pointer; border: 2px solid transparent; opacity: 0.7; }
        .gallery-thumb-item.active { border-color: #0d9488; opacity: 1; }
        .contact-owner-bar { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 14px; padding: 12px; background: #f1f5f9; border-radius: 12px; align-items: center; }
        .btn-call { background: #16a34a; color: #fff; padding: 10px 16px; border-radius: 10px; font-weight: bold; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .btn-zalo { background: #0284c7; color: #fff; padding: 10px 16px; border-radius: 10px; font-weight: bold; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .btn-fav { background: #fff; color: #dc2626; border: 1.5px solid #dc2626; padding: 9px 14px; border-radius: 10px; font-weight: bold; cursor: pointer; }
        .btn-fav.saved { background: #dc2626; color: #fff; }
        .vinhome-deposit-box { margin-top: 16px; padding: 16px; border-radius: 12px; border: 1.5px solid #f59e0b; background: rgba(245, 158, 11, 0.08); }
        .vinhome-deposit-content { display: flex; gap: 16px; align-items: center; margin-top: 12px; flex-wrap: wrap; }
        .vinhome-deposit-content img { width: 170px; border-radius: 10px; background: #fff; padding: 6px; border: 1px solid #e2e8f0; }

        /* Khu vực Hỏi đáp & Đánh giá */
        .review-section-box {
            max-width: 1100px;
            margin: 24px auto 0;
            background: #ffffff;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);
            border: 1px solid #e2e8f0;
        }
        body.dark-mode .review-section-box {
            background: #1e293b;
            border-color: #334155;
            color: #f1f5f9;
        }
        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            padding-bottom: 14px;
            border-bottom: 1px solid #e2e8f0;
        }
        body.dark-mode .review-header { border-color: #334155; }
        .rating-badge {
            background: #fef3c7;
            color: #b45309;
            padding: 6px 14px;
            border-radius: 999px;
            font-weight: bold;
            font-size: 14px;
        }
        .star-picker {
            display: flex;
            gap: 6px;
            margin: 10px 0;
        }
        .star-picker label {
            cursor: pointer;
            padding: 6px 12px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            font-size: 13px;
            font-weight: 600;
            transition: 0.2s;
        }
        .star-picker input[type="radio"] { display: none; }
        .star-picker input[type="radio"]:checked + label {
            background: #f59e0b;
            color: #fff;
            border-color: #f59e0b;
        }
        .review-textarea {
            width: 100%;
            min-height: 85px;
            padding: 12px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            font-family: inherit;
            font-size: 14px;
            resize: vertical;
            margin-top: 6px;
        }
        body.dark-mode .review-textarea {
            background: #0f172a;
            color: #f8fafc;
            border-color: #475569;
        }
        .review-item {
            padding: 14px 0;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
        }
        body.dark-mode .review-item { border-color: #334155; }
        .review-item:last-child { border-bottom: none; }
        .review-stars { color: #f59e0b; font-size: 14px; letter-spacing: 1px; }
    </style>
</head>
<body>
    <?php include "header.php"; ?>

    <section class="property-detail-page active-page">
        <?php if ($alertMsg): ?>
            <div style="max-width:1100px; margin:0 auto 15px; background:#dcfce7; color:#15803d; padding:12px 20px; border-radius:12px; font-weight:bold;">
                <?= $alertMsg ?>
            </div>
        <?php endif; ?>

        <main class="property-detail-content" style="max-width:1100px; margin:auto;">
            <article class="property-detail-card">
                <div class="detail-gallery-wrapper">
                    <div class="property-detail-image" id="propertyDetailImgBox" style="background-image:url('<?= htmlspecialchars($mainImage, ENT_QUOTES) ?>')">
                        <?php if (count($allImages) > 1): ?>
                            <button type="button" class="gallery-nav-btn gallery-prev-btn" onclick="changeGallerySlide(-1)">‹</button>
                            <button type="button" class="gallery-nav-btn gallery-next-btn" onclick="changeGallerySlide(1)">›</button>
                            <span class="gallery-counter-badge" id="galleryCounterBadge">1 / <?= count($allImages) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (count($allImages) > 1): ?>
                        <div class="gallery-thumbs-strip">
                            <?php foreach ($allImages as $idx => $imgSrc): ?>
                                <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES) ?>" class="gallery-thumb-item <?= $idx === 0 ? 'active' : '' ?>" onclick="selectGalleryImage(<?= $idx ?>)">
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="property-detail-info">
                    <div>
                        <span class="property-type <?= $property['type'] === 'room' ? 'room-label' : 'vinhome-label' ?>">
                            <?= $property['type'] === 'room' ? 'PHÒNG TRỌ' : 'VINHOME' ?>
                        </span>
                        <h1><?= htmlspecialchars($property['title']) ?></h1>
                        <p class="location">📍 <?= htmlspecialchars($property['address']) ?></p>

                        <div class="property-detail-facts">
                            <div><span>Diện tích</span><strong><?= (int)$property['area'] ?>m²</strong></div>
                            <div><span>Tiện ích</span><strong><?= htmlspecialchars($property['amenities'] ?: 'Khép kín') ?></strong></div>
                            <div><span>Lượt xem</span><strong><?= (int)$property['views'] ?></strong></div>
                        </div>

                        <div class="property-detail-price">
                            <span>Giá thuê: </span><strong style="color:#dc2626; font-size:22px;"><?= number_format($property['price'], 0, ',', '.') ?>đ</strong><span>/tháng</span>
                        </div>

                        <!-- THANH LIÊN HỆ NHANH & LƯU TIN -->
                        <div class="contact-owner-bar">
                            <div style="width:100%; font-size:13px; color:#334155;">👤 Người đăng: <strong><?= htmlspecialchars($ownerName) ?></strong></div>
                            <a href="tel:<?= $ownerPhoneRaw ?>" class="btn-call">📞 Gọi <?= htmlspecialchars($ownerPhoneRaw) ?></a>
                            <a href="https://zalo.me/<?= $ownerPhoneRaw ?>" target="_blank" class="btn-zalo">💬 Chat Zalo</a>
                            <button type="button" id="favBtn" class="btn-fav" onclick="toggleFavoriteListing()">❤️ Lưu tin</button>
                        </div>

                        <p style="margin-top:15px; color:#4b5563; line-height:1.6;">
                            <?= nl2br(htmlspecialchars($property['description'])) ?>
                        </p>
                    </div>

                    <?php if ($property['type'] === 'vinhome'): ?>
                    <div class="vinhome-deposit-box">
                        <h3 style="color:#d97706; margin:0;">💳 Đặt cọc giữ căn Vinhome trực tuyến</h3>
                        <p style="font-size:13px; margin-top:4px; color:#64748b;">Quét mã VietQR bên dưới để giữ chỗ căn hộ trước khi đến ký hợp đồng.</p>
                        <div class="vinhome-deposit-content">
                            <img src="<?= $vietQrUrl ?>" alt="Mã VietQR đặt cọc">
                            <div style="flex:1; min-width:200px; font-size:13px; line-height:1.7;">
                                <div>🏦 Ngân hàng: <strong>MB Bank</strong></div>
                                <div>👤 Chủ TK: <strong>NGUYEN VAN THANG</strong></div>
                                <div>🔢 Số TK: <strong>115616668</strong></div>
                                <div>💰 Tiền cọc giữ chỗ: <strong style="color:#dc2626;"><?= number_format($depositFee, 0, ',', '.') ?>đ</strong></div>
                                <div>📝 Nội dung CK: <strong style="color:#2563eb;"><?= $transferNote ?></strong></div>
                                <form method="POST" action="detail.php?id=<?= $id ?>" style="margin-top:10px;">
                                    <input type="hidden" name="depositAmount" value="<?= $depositFee ?>">
                                    <button type="submit" name="deposit_submit" style="width:100%; padding:10px; background:#f59e0b; color:white; border:none; border-radius:8px; font-weight:bold; cursor:pointer;">
                                        ✅ Tôi đã chuyển khoản đặt cọc
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="booking-box">
                        <h3>📅 Đặt lịch hẹn xem phòng</h3>
                        <form method="POST" action="detail.php?id=<?= $id ?>">
                            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px; margin-top:10px;">
                                <input type="date" name="bookingDate" required>
                                <input type="time" name="bookingTime" required>
                            </div>
                            <input type="text" name="bookingNote" placeholder="Ghi chú thêm (VD: Hẹn gặp lúc 17h)...">
                            <button type="submit" name="book_submit" class="btn-search" style="width:100%; margin-top:10px; padding:10px;">Gửi yêu cầu hẹn gặp</button>
                        </form>
                    </div>

                    <div style="display:flex; gap:10px; margin-top:15px;">
                        <a href="index.php#mapSection" class="btn-search" style="padding:10px 16px; display:inline-block;">🗺️ Xem bản đồ</a>
                        <a href="detail.php?id=<?= $id ?>&report=1" style="padding:10px 16px; background:#dc2626; color:white; border-radius:10px; font-weight:bold;">🚩 Báo cáo vi phạm</a>
                    </div>
                </div>
            </article>
        </main>

        <!-- KHU VỰC HỎI ĐÁP & ĐÁNH GIÁ DƯỚI BÀI ĐĂNG -->
        <div class="review-section-box" id="reviewSection">
            <div class="review-header">
                <div>
                    <h2 style="margin:0; font-size:20px;">💬 Hỏi đáp & Đánh giá thực tế</h2>
                    <p style="margin:4px 0 0; font-size:13px; color:#64748b;">Đặt câu hỏi cho chủ nhà hoặc chia sẻ trải nghiệm sau khi xem phòng.</p>
                </div>
                <div class="rating-badge">
                    ⭐ <?= $totalReviews > 0 ? "$avgRating / 5 ($totalReviews đánh giá)" : "Chưa có đánh giá" ?>
                </div>
            </div>

            <!-- Form gửi bình luận -->
            <?php if (isset($_SESSION['user'])): ?>
                <form method="POST" action="detail.php?id=<?= $id ?>#reviewSection" style="margin-top:16px;">
                    <div style="font-size:13px; font-weight:600;">Chọn mức đánh giá của bạn:</div>
                    <div class="star-picker">
                        <input type="radio" name="rating" id="r5" value="5" checked><label for="r5">⭐⭐⭐⭐⭐ 5 sao</label>
                        <input type="radio" name="rating" id="r4" value="4"><label for="r4">⭐⭐⭐⭐ 4 sao</label>
                        <input type="radio" name="rating" id="r3" value="3"><label for="r3">⭐⭐⭐ 3 sao</label>
                        <input type="radio" name="rating" id="r2" value="2"><label for="r2">⭐⭐ 2 sao</label>
                        <input type="radio" name="rating" id="r1" value="1"><label for="r1">⭐ 1 sao</label>
                    </div>
                    <textarea name="comment" class="review-textarea" required placeholder="Nhập câu hỏi về giá điện nước, giờ giấc hoặc đánh giá căn phòng này..."></textarea>
                    <button type="submit" name="review_submit" class="btn-search" style="margin-top:10px; padding:10px 20px; border-radius:10px; font-weight:bold;">
                        📩 Gửi hỏi đáp / đánh giá
                    </button>
                </form>
            <?php else: ?>
                <div style="margin-top:16px; padding:14px; background:#f8fafc; border-radius:10px; text-align:center; font-size:14px; color:#475569;">
                    Vui lòng <a href="login.php" style="color:#0d9488; font-weight:bold;">Đăng nhập</a> để đặt câu hỏi hoặc gửi đánh giá cho bài đăng này.
                </div>
            <?php endif; ?>

            <!-- Danh sách bình luận đã gửi -->
            <div style="margin-top:20px;">
                <?php if ($reviewsRes && $reviewsRes->num_rows > 0): ?>
                    <?php while ($rev = $reviewsRes->fetch_assoc()): ?>
                        <?php
                            $starsStr = str_repeat('⭐', (int)$rev['rating']);
                            $canDelete = isset($_SESSION['user']) && (
                                ($_SESSION['user']['role'] ?? '') === 'ADMIN' ||
                                ($_SESSION['user']['email'] ?? '') === $rev['user_email']
                            );
                        ?>
                        <div class="review-item">
                            <div>
                                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                    <strong>👤 <?= htmlspecialchars($rev['user_name']) ?></strong>
                                    <?php if ($rev['user_email'] === $property['owner_email']): ?>
                                        <span style="background:#dcfce7; color:#15803d; font-size:11px; padding:2px 8px; border-radius:999px; font-weight:bold;">Chủ phòng</span>
                                    <?php endif; ?>
                                    <span class="review-stars"><?= $starsStr ?></span>
                                    <span style="font-size:12px; color:#94a3b8;">• <?= date('d/m/Y H:i', strtotime($rev['created_at'])) ?></span>
                                </div>
                                <p style="margin:6px 0 0; font-size:14px; line-height:1.5;">
                                    <?= nl2br(htmlspecialchars($rev['comment'])) ?>
                                </p>
                            </div>
                            <?php if ($canDelete): ?>
                                <a href="detail.php?id=<?= $id ?>&del_review=<?= (int)$rev['id'] ?>" onclick="return confirm('Xóa bình luận này?')" style="color:#dc2626; font-size:12px; font-weight:bold; white-space:nowrap;">🗑️ Xóa</a>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align:center; color:#94a3b8; padding:20px 0; font-size:14px;">Chưa có câu hỏi hay đánh giá nào. Hãy là người đầu tiên bình luận!</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php include "footer.php"; ?>

    <script>
        const currentListing = {
            id: <?= $id ?>,
            title: <?= json_encode($property['title'], JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            price: <?= (int)$property['price'] ?>,
            address: <?= json_encode($property['address'], JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            image: <?= json_encode($mainImage, JSON_UNESCAPED_SLASHES) ?>
        };

        function updateFavButton() {
            const favs = JSON.parse(localStorage.getItem("rentmap_favs") || "[]");
            const exists = favs.some(item => item.id === currentListing.id);
            const btn = document.getElementById("favBtn");
            if (exists) {
                btn.classList.add("saved");
                btn.textContent = "💖 Đã lưu tin";
            } else {
                btn.classList.remove("saved");
                btn.textContent = "❤️ Lưu tin";
            }
        }

        function toggleFavoriteListing() {
            let favs = JSON.parse(localStorage.getItem("rentmap_favs") || "[]");
            const idx = favs.findIndex(item => item.id === currentListing.id);
            if (idx > -1) {
                favs.splice(idx, 1);
            } else {
                favs.push(currentListing);
            }
            localStorage.setItem("rentmap_favs", JSON.stringify(favs));
            updateFavButton();
        }
        updateFavButton();

        const galleryImages = <?= json_encode(array_values($allImages), JSON_UNESCAPED_SLASHES) ?>;
        let currentImageIdx = 0;
        function selectGalleryImage(index) {
            if (index < 0 || index >= galleryImages.length) return;
            currentImageIdx = index;
            document.getElementById("propertyDetailImgBox").style.backgroundImage = `url('${galleryImages[currentImageIdx]}')`;
            const counter = document.getElementById("galleryCounterBadge");
            if (counter) counter.textContent = `${currentImageIdx + 1} / ${galleryImages.length}`;
            document.querySelectorAll(".gallery-thumb-item").forEach((t, i) => t.classList.toggle("active", i === currentImageIdx));
        }
        function changeGallerySlide(step) {
            selectGalleryImage((currentImageIdx + step + galleryImages.length) % galleryImages.length);
        }
    </script>
</body>
</html>