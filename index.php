<?php
require_once "config.php";

$where = ["status = 'APPROVED'", "is_rented = 0"];
$location = trim($_GET['location'] ?? '');
$type = $_GET['type'] ?? 'all';
$priceFrom = isset($_GET['priceFrom']) && $_GET['priceFrom'] !== '' ? (int)$_GET['priceFrom'] : 0;
$priceTo = isset($_GET['priceTo']) && $_GET['priceTo'] !== '' ? (int)$_GET['priceTo'] : 0;

if ($location !== '') {
    $safeLoc = $conn->real_escape_string($location);
    $where[] = "(location LIKE '%$safeLoc%' OR address LIKE '%$safeLoc%' OR title LIKE '%$safeLoc%')";
}
if ($type !== 'all' && $type !== '') {
    $safeType = $conn->real_escape_string($type);
    $where[] = "type = '$safeType'";
}
if ($priceFrom > 0) $where[] = "price >= $priceFrom";
if ($priceTo > 0) $where[] = "price <= $priceTo";

$sql = "SELECT * FROM listings WHERE " . implode(" AND ", $where) . " ORDER BY is_vip DESC, id DESC";
$result = $conn->query($sql);

$listings = [];
while ($row = $result->fetch_assoc()) {
    $listings[] = $row;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RentMap - Tìm phòng trọ & Vinhome</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="thang.css">
</head>
<body>

    <?php include "header.php"; ?>

    <!-- HERO SLIDER 5S -->
    <section class="hero" id="homeSection">
        <div class="hero-slider">
            <div class="hero-slide active" style="background-image: url('https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=2000&q=85');"></div>
            <div class="hero-slide" style="background-image: url('https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=2000&q=85');"></div>
            <div class="hero-slide" style="background-image: url('https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=2000&q=85');"></div>
        </div>
        <div class="hero-overlay"></div>

        <div class="hero-content">
            <span class="hero-small-title">🏢 RENTMAP</span>
            <h1>TÌM KIẾM CHỖ Ở<br><span>PHÙ HỢP VỚI BẠN</span></h1>
            <p>Chạm điểm đến, đón chốn an cư.</p>

            <div class="hero-badges">
                <span onclick="window.location.href='index.php?type=room#propertySection'" style="cursor:pointer;">🏠 Phòng trọ</span>
                <span onclick="window.location.href='index.php?type=vinhome#propertySection'" style="cursor:pointer;">🏢 Vinhome</span>
                <span onclick="locateUser()" style="cursor:pointer;">📍 Gần bạn</span>
                <span onclick="window.location.href='index.php?priceTo=3000000#propertySection'" style="cursor:pointer;">💰 Giá tốt</span>
            </div>

            <form class="search-box" method="GET" action="index.php#propertySection">
                <div class="search-item">
                    <label>📍 Địa điểm</label>
                    <input type="text" name="location" value="<?= htmlspecialchars($location) ?>" placeholder="Nhập khu vực, quận/huyện...">
                </div>
                <div class="search-item">
                    <label>🏠 Loại hình</label>
                    <select name="type">
                        <option value="all" <?= $type === 'all' ? 'selected' : '' ?>>Tất cả loại hình</option>
                        <option value="room" <?= $type === 'room' ? 'selected' : '' ?>>Phòng trọ</option>
                        <option value="vinhome" <?= $type === 'vinhome' ? 'selected' : '' ?>>Vinhome</option>
                    </select>
                </div>
                <div class="search-item">
                    <label>💰 Giá từ (From)</label>
                    <input type="number" name="priceFrom" value="<?= $priceFrom > 0 ? $priceFrom : '' ?>" placeholder="VD: 2000000">
                </div>
                <div class="search-item">
                    <label>💰 Đến giá (To)</label>
                    <input type="number" name="priceTo" value="<?= $priceTo > 0 ? $priceTo : '' ?>" placeholder="VD: 10000000">
                </div>
                <button type="submit" class="btn-search">🔍 Tìm kiếm ngay</button>
            </form>
        </div>
    </section>

    <!-- CATEGORY -->
    <section class="category-section">
        <div class="section-title">
            <span class="section-mini-title">KHÁM PHÁ RENTMAP</span>
            <h2>Bạn đang tìm gì?</h2>
            <p>Lựa chọn loại hình bất động sản phù hợp với nhu cầu của bạn.</p>
        </div>
        <div class="category-container">
            <div class="category-card room-card" onclick="window.location.href='index.php?type=room#propertySection'">
                <div class="category-icon">🏠</div>
                <div>
                    <h3>Phòng trọ</h3>
                    <p>Tìm phòng trọ giá phù hợp với sinh viên và người đi làm.</p>
                    <button>Xem phòng trọ →</button>
                </div>
            </div>
            <div class="category-card vinhome-card" onclick="window.location.href='index.php?type=vinhome#propertySection'">
                <div class="category-icon">🏢</div>
                <div>
                    <h3>Vinhome</h3>
                    <p>Tìm căn hộ Vinhome theo khu vực và mức giá.</p>
                    <button>Xem Vinhome →</button>
                </div>
            </div>
        </div>
    </section>

    <!-- MAP SECTION -->
    <section class="map-section" id="mapSection">
        <div class="section-title">
            <span class="section-mini-title">RENTMAP MAP</span>
            <h2>Khám phá trên bản đồ</h2>
            <p>Xem vị trí các phòng trọ và Vinhome đã được kiểm duyệt trên hệ thống.</p>
        </div>

        <div style="max-width: 650px; margin: 0 0 16px 0; display: flex; gap: 8px;">
            <input type="text" id="homeMapSearchInput" placeholder="🔍 Nhập khu vực, quận, đường tại Hà Nội (VD: Cầu Giấy, Đống Đa)..." 
                   onkeypress="if(event.key==='Enter') searchHomeMapLocation()"
                   style="flex: 1; padding: 10px 15px; border-radius: 10px; border: 1px solid #cbd5e1; font-size: 14px; outline: none;">
            <button type="button" onclick="searchHomeMapLocation()" class="btn-search" style="padding: 10px 18px; border-radius: 10px;">Tìm trên bản đồ</button>
        </div>

        <div class="map-filter">
            <button class="filter-btn active" onclick="renderMarkers(PHP_LISTINGS)">🗺️ Tất cả</button>
            <button class="filter-btn room-filter" onclick="renderMarkers(PHP_LISTINGS.filter(p => p.type === 'room'))">🔵 Phòng trọ</button>
            <button class="filter-btn vinhome-filter" onclick="renderMarkers(PHP_LISTINGS.filter(p => p.type === 'vinhome'))">🔴 Vinhome</button>
            <button class="filter-btn" onclick="focusHanoi()">🏛️ Hà Nội</button>
            <button class="location-btn" onclick="locateUser()">📍 Vị trí của tôi</button>
        </div>

        <div class="map-wrapper">
            <div id="map"></div>
        </div>
    </section>

    <!-- PROPERTY LIST -->
    <section class="property-section" id="propertySection">
        <div class="section-title property-heading">
            <div>
                <span class="section-mini-title">TIN ĐĂNG MỚI</span>
                <h2>Tin đăng nổi bật (<?= count($listings) ?> kết quả)</h2>
                <p>Những chỗ ở đã kiểm duyệt đang được quan tâm trên RentMap.</p>
            </div>
        </div>

        <div class="property-container">
            <?php if (empty($listings)): ?>
                <p style="grid-column: 1/-1; text-align:center; color:#64748b; padding:40px;">Không tìm thấy phòng phù hợp.</p>
            <?php else: ?>
                <?php foreach ($listings as $item): ?>
                    <div class="property-card <?= $item['is_vip'] ? 'is-vip' : '' ?>" onclick="window.location.href='detail.php?id=<?= $item['id'] ?>'">
                        <?php if ($item['is_vip']): ?>
                            <span class="vip-badge">⭐ VIP</span>
                        <?php endif; ?>
                        <div class="property-image <?= $item['type'] === 'room' ? 'room-image' : 'vinhome-image' ?>"
                             style="<?= !empty($item['image_url']) ? "background-image:url('" . htmlspecialchars($item['image_url']) . "')" : '' ?>">
                            <?php if (empty($item['image_url'])): ?>
                                <span class="image-icon"><?= $item['type'] === 'room' ? '🏠' : '🏢' ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="property-info">
                            <span class="property-type <?= $item['type'] === 'room' ? 'room-label' : 'vinhome-label' ?>">
                                <?= $item['type'] === 'room' ? 'PHÒNG TRỌ' : 'VINHOME' ?>
                            </span>
                            <h3><?= htmlspecialchars($item['title']) ?></h3>
                            <p class="location">📍 <?= htmlspecialchars($item['location']) ?></p>
                            <div style="display:flex; justify-content:space-between; margin-top:10px;">
                                <p class="price"><?= number_format($item['price'], 0, ',', '.') ?>đ</p>
                                <span style="font-size:12px; color:#64748b;">👁 <?= (int)$item['views'] ?> lượt xem</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <?php include "footer.php"; ?>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const PHP_LISTINGS = <?= json_encode($listings) ?>;
        // Mở mặc định tại trung tâm Hà Nội
        let map = L.map("map").setView([21.0285, 105.8542], 12);
        let markers = [];
        let homeSearchPin = null;

        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            keepBuffer: 4,
            updateWhenIdle: false,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        // Căn lại kích thước bản đồ để không bị khoảng trắng khi kéo
        setTimeout(() => { map.invalidateSize(); }, 300);
        window.addEventListener("resize", () => map.invalidateSize());

        function focusHanoi() {
            map.flyTo([21.0285, 105.8542], 12, { duration: 1 });
        }

        async function searchHomeMapLocation() {
            const query = document.getElementById("homeMapSearchInput").value.trim();
            if (!query) return;
            try {
                const url = `https://nominatim.openstreetmap.org/search?format=json&countrycodes=vn&limit=1&q=${encodeURIComponent(query + ", Việt Nam")}`;
                const res = await fetch(url, { headers: { "Accept-Language": "vi" } });
                const data = await res.json();
                if (data && data.length > 0) {
                    const lat = parseFloat(data[0].lat);
                    const lng = parseFloat(data[0].lon);
                    map.flyTo([lat, lng], 15, { duration: 1.2 });
                    if (homeSearchPin) map.removeLayer(homeSearchPin);
                    homeSearchPin = L.marker([lat, lng]).addTo(map)
                        .bindPopup(`🔍 <strong>${data[0].display_name}</strong>`).openPopup();
                } else {
                    alert("Không tìm thấy địa chỉ này. Hãy nhập rõ tên phường/quận!");
                }
            } catch (e) {
                alert("Lỗi kết nối bản đồ.");
            }
        }

        function renderMarkers(list) {
            markers.forEach(m => map.removeLayer(m));
            markers = [];
            list.forEach(p => {
                const color = p.is_vip == 1 ? "#f59e0b" : (p.type === "room" ? "#2563eb" : "#dc2626");
                const marker = L.circleMarker([parseFloat(p.lat), parseFloat(p.lng)], {
                    radius: p.is_vip == 1 ? 12 : 9,
                    color: color, fillColor: color, fillOpacity: 0.9, weight: 3
                });
                marker.bindPopup(`
                    <strong>${p.title}</strong><br>
                    📍 ${p.location}<br>
                    <strong style="color:#dc2626">${Number(p.price).toLocaleString('vi-VN')}đ</strong>/tháng<br><br>
                    <a href="detail.php?id=${p.id}" style="padding:5px 10px; background:#2563eb; color:white; border-radius:6px; display:inline-block;">Xem chi tiết</a>
                `);
                marker.addTo(map);
                markers.push(marker);
            });
        }
        renderMarkers(PHP_LISTINGS);

        const slides = document.querySelectorAll('.hero-slide');
        let currentSlide = 0;
        setInterval(() => {
            slides[currentSlide].classList.remove('active');
            currentSlide = (currentSlide + 1) % slides.length;
            slides[currentSlide].classList.add('active');
        }, 5000);

        function locateUser() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(pos => {
                    map.flyTo([pos.coords.latitude, pos.coords.longitude], 15);
                    L.marker([pos.coords.latitude, pos.coords.longitude]).addTo(map).bindPopup("📍 Vị trí của bạn").openPopup();
                });
            }
        }
    </script>
</body>
</html>