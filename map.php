<?php
require_once "config.php";
$res = $conn->query("SELECT * FROM listings WHERE status = 'APPROVED' AND is_rented = 0");
$listings = [];
while ($row = $res->fetch_assoc()) $listings[] = $row;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Bản đồ phòng trọ - RentMap</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="thang.css">
</head>
<body>
    <?php include "header.php"; ?>

    <section class="map-section" style="padding-top: 40px; min-height: 85vh;">
        <div class="section-title">
            <span class="section-mini-title">RENTMAP INTERACTIVE MAP</span>
            <h2>Bản đồ vị trí bất động sản</h2>
            <p>Nhập khu vực để di chuyển nhanh hoặc bấm vào từng điểm ghim để xem chi tiết.</p>
        </div>

        <div style="max-width: 650px; margin: 0 0 18px 0; display: flex; gap: 8px;">
            <input type="text" id="mapSearchInput" placeholder="🔍 Nhập khu vực, quận, đường tại Hà Nội (VD: Cầu Giấy, Đống Đa)..." 
                   onkeypress="if(event.key==='Enter') searchMapLocation()"
                   style="flex: 1; padding: 10px 15px; border-radius: 10px; border: 1px solid #cbd5e1; font-size: 14px; outline: none;">
            <button type="button" onclick="searchMapLocation()" class="btn-search" style="padding: 10px 18px; border-radius: 10px; font-weight: bold;">Tìm trên bản đồ</button>
        </div>

        <div class="map-filter">
            <button class="filter-btn active" onclick="setActiveFilter(this); renderMarkers(PHP_LISTINGS)">🗺️ Tất cả</button>
            <button class="filter-btn room-filter" onclick="setActiveFilter(this); renderMarkers(PHP_LISTINGS.filter(p => p.type === 'room'))">🔵 Phòng trọ</button>
            <button class="filter-btn vinhome-filter" onclick="setActiveFilter(this); renderMarkers(PHP_LISTINGS.filter(p => p.type === 'vinhome'))">🔴 Vinhome</button>
            <button class="filter-btn" onclick="focusHanoi()">🏛️ Hà Nội</button>
            <button class="location-btn" onclick="locateUser()">📍 Vị trí của tôi</button>
        </div>

        <div class="map-wrapper">
            <div id="map" style="height: 600px;"></div>
        </div>
    </section>

    <?php include "footer.php"; ?>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const PHP_LISTINGS = <?= json_encode($listings) ?>;
        // Mở mặc định tại trung tâm Hà Nội giống trang chủ
        let map = L.map("map").setView([21.0285, 105.8542], 12);
        let markers = [];
        let searchPin = null;

        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            keepBuffer: 4,
            updateWhenIdle: false,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        // Căn lại kích thước bản đồ để kéo mượt không bị mảng trắng
        setTimeout(() => { map.invalidateSize(); }, 300);
        window.addEventListener("resize", () => map.invalidateSize());

        function focusHanoi() {
            map.flyTo([21.0285, 105.8542], 12, { duration: 1 });
        }

        function setActiveFilter(btn) {
            document.querySelectorAll(".map-filter .filter-btn").forEach(b => b.classList.remove("active"));
            btn.classList.add("active");
        }

        function renderMarkers(list) {
            markers.forEach(m => map.removeLayer(m));
            markers = [];

            list.forEach(p => {
                const lat = parseFloat(p.lat);
                const lng = parseFloat(p.lng);
                if (isNaN(lat) || isNaN(lng)) return;

                const color = p.is_vip == 1 ? "#f59e0b" : (p.type === "room" ? "#2563eb" : "#dc2626");
                const marker = L.circleMarker([lat, lng], {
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

        async function searchMapLocation() {
            const query = document.getElementById("mapSearchInput").value.trim();
            if (!query) return;

            try {
                const url = `https://nominatim.openstreetmap.org/search?format=json&countrycodes=vn&limit=1&q=${encodeURIComponent(query + ", Việt Nam")}`;
                const res = await fetch(url, { headers: { "Accept-Language": "vi" } });
                const data = await res.json();

                if (data && data.length > 0) {
                    const lat = parseFloat(data[0].lat);
                    const lng = parseFloat(data[0].lon);
                    map.flyTo([lat, lng], 15, { duration: 1.2 });

                    if (searchPin) map.removeLayer(searchPin);
                    searchPin = L.marker([lat, lng]).addTo(map)
                        .bindPopup(`🔍 <strong>${data[0].display_name}</strong>`).openPopup();
                } else {
                    alert("Không tìm thấy địa điểm này trên bản đồ. Bạn hãy thử nhập rõ tên quận/huyện hoặc thành phố!");
                }
            } catch (e) {
                alert("Lỗi kết nối dịch vụ tìm kiếm bản đồ.");
            }
        }

        function locateUser() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(pos => {
                    map.flyTo([pos.coords.latitude, pos.coords.longitude], 15);
                    L.marker([pos.coords.latitude, pos.coords.longitude]).addTo(map).bindPopup("📍 Bạn đang ở đây").openPopup();
                });
            }
        }
    </script>
</body>
</html>