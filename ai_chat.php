<?php
error_reporting(0);
require_once "config.php";
header('Content-Type: application/json; charset=utf-8');

$raw = json_decode(file_get_contents("php://input"), true);
$msg = trim($_POST['message'] ?? ($raw['message'] ?? ''));

if ($msg === '') {
    echo json_encode([
        'reply' => 'Bạn hãy nhập từ khóa bất kỳ (tên phòng, quận/huyện, tiện ích, mức giá hoặc chức năng web) để AI liệt kê tất cả kết quả nhé!',
        'rooms' => []
    ]);
    exit();
}

// Chuyển chữ hoa tiếng Việt sang chữ thường không cần thư viện mbstring
function vnToLower($str) {
    $upper = ['À','Á','Ạ','Ả','Ã','Â','Ầ','Ấ','Ậ','Ẩ','Ẫ','Ă','Ằ','Ắ','Ặ','Ẳ','Ẵ','È','É','Ẹ','Ẻ','Ẽ','Ê','Ề','Ế','Ệ','Ể','Ễ','Ì','Í','Ị','Ỉ','Ĩ','Ò','Ó','Ọ','Ỏ','Õ','Ô','Ồ','Ố','Ộ','Ổ','Ỗ','Ơ','Ờ','Ớ','Ợ','Ở','Ỡ','Ù','Ú','Ụ','Ủ','Ũ','Ư','Ừ','Ứ','Ự','Ử','Ữ','Ỳ','Ý','Ỵ','Ỷ','Ỹ','Đ'];
    $lower = ['à','á','ạ','ả','ã','â','ầ','ấ','ậ','ẩ','ẫ','ă','ằ','ắ','ặ','ẳ','ẵ','è','é','ẹ','ẻ','ẽ','ê','ề','ế','ệ','ể','ễ','ì','í','ị','ỉ','ĩ','ò','ó','ọ','ỏ','õ','ô','ồ','ố','ộ','ổ','ỗ','ơ','ờ','ớ','ợ','ở','ỡ','ù','ú','ụ','ủ','ũ','ư','ừ','ứ','ự','ử','ữ','ỳ','ý','ỵ','ỷ','ỹ','đ'];
    return strtolower(str_replace($upper, $lower, $str));
}

$q = vnToLower($msg);
$replyParts = [];
$conditions = ["status = 'APPROVED'"];
$cleanQuery = $q;

// =========================================================================
// PHẦN 1: TỰ ĐỘNG NHẬN DIỆN CÂU HỎI VỀ WEBSITE, CHỨC NĂNG & THỐNG KÊ
// =========================================================================
if (preg_match('/(bao nhiêu phòng|tổng số|thống kê|có mấy phòng|có mấy tin)/', $q)) {
    $cAll = $conn->query("SELECT COUNT(*) AS c FROM listings WHERE status='APPROVED'")->fetch_assoc()['c'] ?? 0;
    $cRoom = $conn->query("SELECT COUNT(*) AS c FROM listings WHERE status='APPROVED' AND type='room'")->fetch_assoc()['c'] ?? 0;
    $cVin = $conn->query("SELECT COUNT(*) AS c FROM listings WHERE status='APPROVED' AND type='vinhome'")->fetch_assoc()['c'] ?? 0;
    $replyParts[] = "📊 <strong>Thống kê dữ liệu hiện tại trên RentMap:</strong><br>• Tổng số tin đang mở: <strong>{$cAll} căn</strong><br>• Phòng trọ: <strong>{$cRoom} phòng</strong><br>• Căn hộ Vinhome: <strong>{$cVin} căn</strong>";
}

if (strpos($q, 'bản đồ') !== false || strpos($q, 'map') !== false || strpos($q, 'vị trí') !== false) {
    $replyParts[] = "🗺️ <strong>Bản đồ tìm phòng trực quan:</strong> Bạn có thể xem vị trí từng căn hộ trên bản đồ số tại <a href='map.php' style='color:#0d9488;font-weight:bold;text-decoration:underline;'>Trang Bản Đồ (map.php)</a>.";
}

if (strpos($q, 'đặt cọc') !== false || strpos($q, 'vietqr') !== false || strpos($q, 'chuyển khoản') !== false || strpos($q, 'giữ căn') !== false) {
    $replyParts[] = "💳 <strong>Đặt cọc giữ căn Vinhome qua VietQR:</strong> Vào chi tiết căn hộ Vinhome → quét mã QR tự điền 1.000.000đ + nội dung <code>COC VINHOME [Mã căn]</code> → bấm xác nhận để Admin khóa căn.";
}

if (strpos($q, 'đăng tin') !== false || strpos($q, 'cho thuê') !== false || strpos($q, 'up bài') !== false) {
    $replyParts[] = "📝 <strong>Đăng tin cho thuê mới:</strong> Truy cập <a href='post.php' style='color:#0d9488;font-weight:bold;text-decoration:underline;'>Trang Đăng Tin (post.php)</a> để nhập thông tin, tải tối đa 8 ảnh và ghim tọa độ bản đồ.";
}

if (strpos($q, 'đăng nhập') !== false || strpos($q, 'đăng ký') !== false || strpos($q, 'tài khoản') !== false || strpos($q, 'hồ sơ') !== false) {
    $replyParts[] = "👤 <strong>Quản lý tài khoản:</strong> Bạn có thể <a href='login.php' style='color:#0d9488;font-weight:bold;'>Đăng nhập</a>, <a href='register.php' style='color:#0d9488;font-weight:bold;'>Đăng ký</a> hoặc xem <a href='my_listings.php' style='color:#0d9488;font-weight:bold;'>Tin đã đăng & Lịch hẹn</a>.";
}

if (strpos($q, 'liên hệ') !== false || strpos($q, 'zalo') !== false || strpos($q, 'gọi') !== false || strpos($q, 'đặt lịch') !== false || strpos($q, 'đánh giá') !== false || strpos($q, 'báo cáo') !== false) {
    $replyParts[] = "📞 <strong>Tương tác trên trang chi tiết:</strong> Mở bất kỳ phòng nào bên dưới để <strong>Gọi điện</strong>, <strong>Chat Zalo</strong>, <strong>Đặt lịch xem phòng</strong>, <strong>Đánh giá 1-5 sao</strong> hoặc <strong>Báo cáo vi phạm</strong>.";
}

if (strpos($q, 'rentmap') !== false || strpos($q, 'giới thiệu') !== false || strpos($q, 'là gì') !== false || strpos($q, 'wed') !== false || strpos($q, 'web') !== false) {
    if (empty($replyParts)) {
        $replyParts[] = "🏠 <strong>RentMap</strong> là nền tảng tìm kiếm & cho thuê phòng trọ, căn hộ Vinhome tích hợp bản đồ số, đặt lịch hẹn và thanh toán cọc tự động VietQR.";
    }
}

// =========================================================================
// PHẦN 2: BÓC TÁCH ĐIỀU KIỆN LỌC GIÁ, LOẠI HÌNH & SẮP XẾP
// =========================================================================
if (strpos($q, 'vinhome') !== false || strpos($q, 'chung cư') !== false || strpos($q, 'căn hộ') !== false) {
    $conditions[] = "type = 'vinhome'";
    $cleanQuery = str_replace(['vinhome', 'chung cư', 'căn hộ'], '', $cleanQuery);
} elseif (strpos($q, 'phòng trọ') !== false || strpos($q, 'nhà trọ') !== false) {
    $conditions[] = "type = 'room'";
    $cleanQuery = str_replace(['phòng trọ', 'nhà trọ'], '', $cleanQuery);
}

if (preg_match('/dưới\s*(\d+(?:[\.,]\d+)?)\s*(tr|triệu)?/', $q, $m)) {
    $maxPrice = (float)str_replace(',', '.', $m[1]) * 1000000;
    $conditions[] = "price <= " . (int)$maxPrice;
    $cleanQuery = str_replace($m[0], '', $cleanQuery);
} elseif (preg_match('/trên\s*(\d+(?:[\.,]\d+)?)\s*(tr|triệu)?/', $q, $m)) {
    $minPrice = (float)str_replace(',', '.', $m[1]) * 1000000;
    $conditions[] = "price >= " . (int)$minPrice;
    $cleanQuery = str_replace($m[0], '', $cleanQuery);
} elseif (preg_match('/(\d+(?:[\.,]\d+)?)\s*(?:-|đến|tới)\s*(\d+(?:[\.,]\d+)?)\s*(tr|triệu)?/', $q, $m)) {
    $p1 = (float)str_replace(',', '.', $m[1]) * 1000000;
    $p2 = (float)str_replace(',', '.', $m[2]) * 1000000;
    $conditions[] = "price BETWEEN " . (int)$p1 . " AND " . (int)$p2;
    $cleanQuery = str_replace($m[0], '', $cleanQuery);
}

$orderBy = "is_vip DESC, id DESC";
if (strpos($q, 'rẻ') !== false || strpos($q, 'giá thấp') !== false) {
    $orderBy = "price ASC";
    $cleanQuery = str_replace(['giá rẻ nhất', 'giá rẻ', 'rẻ nhất', 'rẻ', 'giá thấp'], '', $cleanQuery);
} elseif (strpos($q, 'đắt') !== false || strpos($q, 'cao nhất') !== false) {
    $orderBy = "price DESC";
    $cleanQuery = str_replace(['giá cao nhất', 'cao nhất', 'đắt nhất', 'đắt'], '', $cleanQuery);
} elseif (strpos($q, 'vip') !== false) {
    $conditions[] = "is_vip = 1";
    $cleanQuery = str_replace('vip', '', $cleanQuery);
}

// =========================================================================
// PHẦN 3: TÌM KIẾM TỪ KHÓA MỞ RỘNG TRÊN TOÀN BỘ CÁC CỘT DATABASE
// =========================================================================
$isShowAll = preg_match('/(tất cả|toàn bộ|hết|danh sách|xem phòng|có những phòng nào)/', $q);

// Loại bỏ các từ nối thông dụng để giữ lại từ khóa cốt lõi
$stopWords = ['có thể', 'giúp tôi', 'cho tôi', 'tìm kiếm', 'tìm', 'kiếm', 'muốn', 'thuê', 'phòng', 'ở', 'tại', 'khu vực', 'khu', 'giá', 'nào', 'không', 'ko', 'với', 'và', 'hoặc', 'là', 'của', 'các', 'những', 'tất cả', 'toàn bộ', 'danh sách', 'liên quan', 'đến', 'wed', 'web', 'trang', 'giúp', 'tôi', 'mình', 'em', 'anh', 'chị', 'bạn', 'ơi', 'nhé', 'ạ', 'gợi ý', 'xem'];
$keywordPhrase = trim(preg_replace('/\s+/', ' ', str_replace($stopWords, ' ', $cleanQuery)));

// Nếu người dùng nhập cụm từ khóa cụ thể (VD: "gác lửng", "bình thạnh", "full nội thất", "điều hòa"...)
if ($keywordPhrase !== '' && !$isShowAll) {
    $safeFull = $conn->real_escape_string($keywordPhrase);
    $words = array_filter(explode(' ', $keywordPhrase), function($w) {
        return strlen($w) >= 2;
    });

    $subLikes = [];
    // Ưu tiên khớp cả cụm từ hoặc khớp từng từ trong tất cả các cột
    $subLikes[] = "(title LIKE '%$safeFull%' OR address LIKE '%$safeFull%' OR location LIKE '%$safeFull%' OR description LIKE '%$safeFull%' OR amenities LIKE '%$safeFull%')";
    
    if (count($words) > 1) {
        $wordAnds = [];
        foreach ($words as $w) {
            $sw = $conn->real_escape_string($w);
            $wordAnds[] = "(title LIKE '%$sw%' OR address LIKE '%$sw%' OR location LIKE '%$sw%' OR description LIKE '%$sw%' OR amenities LIKE '%$sw%')";
        }
        $subLikes[] = "(" . implode(" AND ", $wordAnds) . ")";
    }

    $conditions[] = "(" . implode(" OR ", $subLikes) . ")";
}

// Truy vấn LẤY TẤT CẢ CÁC KẾT QUẢ KHỚP (Không giới hạn 4 bài nữa)
$whereSql = implode(" AND ", $conditions);
$sql = "SELECT id, title, price, area, address, type, is_vip, is_rented FROM listings WHERE $whereSql ORDER BY $orderBy";
$res = $conn->query($sql);

$rooms = [];
if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $rooms[] = [
            'id' => (int)$row['id'],
            'title' => $row['title'],
            'price' => number_format($row['price'], 0, ',', '.') . 'đ/tháng',
            'area' => $row['area'] . 'm²',
            'address' => $row['address'],
            'is_vip' => (int)$row['is_vip'],
            'is_rented' => (int)($row['is_rented'] ?? 0)
        ];
    }
}

// Tổng hợp câu trả lời cuối cùng
if (!empty($rooms)) {
    $count = count($rooms);
    $headerText = "🔍 Tìm thấy <strong>tất cả {$count} kết quả</strong> liên quan trên RentMap:";
    if (!empty($replyParts)) {
        $finalReply = implode("<br><br>", $replyParts) . "<br><br>" . $headerText;
    } else {
        $finalReply = $headerText;
    }
    echo json_encode(['reply' => $finalReply, 'rooms' => $rooms]);
} elseif (!empty($replyParts)) {
    // Chỉ hỏi chức năng web mà không trùng tên phòng nào
    echo json_encode(['reply' => implode("<br><br>", $replyParts), 'rooms' => []]);
} else {
    // Nếu không khớp từ khóa nào, vẫn gợi ý toàn bộ danh sách đang có trên web
    $allRes = $conn->query("SELECT id, title, price, area, address, is_vip, is_rented FROM listings WHERE status='APPROVED' ORDER BY is_vip DESC, id DESC");
    $allRooms = [];
    if ($allRes) {
        while ($row = $allRes->fetch_assoc()) {
            $allRooms[] = [
                'id' => (int)$row['id'],
                'title' => $row['title'],
                'price' => number_format($row['price'], 0, ',', '.') . 'đ/tháng',
                'area' => $row['area'] . 'm²',
                'address' => $row['address'],
                'is_vip' => (int)$row['is_vip'],
                'is_rented' => (int)($row['is_rented'] ?? 0)
            ];
        }
    }
    echo json_encode([
        'reply' => "😅 Không có mục nào trùng khớp từ khóa <strong>\"" . htmlspecialchars($msg) . "\"</strong>. Dưới đây là <strong>tất cả " . count($allRooms) . " phòng/căn hộ</strong> hiện có trên website để bạn tham khảo:",
        'rooms' => $allRooms
    ]);
}