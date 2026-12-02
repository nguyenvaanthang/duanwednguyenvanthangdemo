<?php
require_once "config.php";
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$msg = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $ownerEmail = $_SESSION['user']['email'];
    $type = $conn->real_escape_string($_POST['type']);
    $title = $conn->real_escape_string(trim($_POST['title']));
    $price = (int)$_POST['price'];
    $area = (int)$_POST['area'];
    $province = $conn->real_escape_string($_POST['province']);
    $address = $conn->real_escape_string(trim($_POST['address'])) . ", " . $province;
    $description = $conn->real_escape_string(trim($_POST['description']));
    $lat = (float)($_POST['lat'] ?: 21.0285);
    $lng = (float)($_POST['lng'] ?: 105.8542);
    $amenities = isset($_POST['amenities']) ? $conn->real_escape_string(implode(", ", $_POST['amenities'])) : "";
    
    // Nhận danh sách nhiều ảnh dưới dạng JSON từ trình duyệt
    $galleryJsonRaw = $_POST['galleryJson'] ?? '[]';
    $galleryArray = json_decode($galleryJsonRaw, true);
    if (!is_array($galleryArray)) {
        $galleryArray = [];
    }

    // Ảnh đầu tiên làm ảnh đại diện chính, toàn bộ mảng lưu vào gallery_images
    $firstImage = !empty($galleryArray[0]) ? $galleryArray[0] : '';
    $imageUrl = $conn->real_escape_string($firstImage);
    $galleryImages = $conn->real_escape_string(json_encode($galleryArray, JSON_UNESCAPED_UNICODE));

    $sql = "INSERT INTO listings (owner_email, type, title, price, area, location, address, description, lat, lng, image_url, gallery_images, amenities, status) 
            VALUES ('$ownerEmail', '$type', '$title', $price, $area, '$address', '$address', '$description', $lat, $lng, '$imageUrl', '$galleryImages', '$amenities', 'PENDING')";

    if ($conn->query($sql)) {
        header("Location: my_listings.php?posted=1");
        exit();
    } else {
        $msg = "Lỗi đăng tin: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng tin mới - RentMap</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="thang.css">
    <style>
        .multi-preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(85px, 1fr));
            gap: 8px;
            width: 100%;
            margin-top: 8px;
        }
        .preview-thumb-item {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            height: 75px;
            border: 2px solid #cbd5e1;
        }
        .preview-thumb-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .preview-thumb-badge {
            position: absolute;
            bottom: 2px;
            left: 2px;
            background: rgba(13, 148, 136, 0.9);
            color: #fff;
            font-size: 10px;
            padding: 1px 5px;
            border-radius: 4px;
            font-weight: bold;
        }
        .preview-remove-btn {
            position: absolute;
            top: 2px;
            right: 2px;
            background: rgba(239, 68, 68, 0.9);
            color: #fff;
            border: none;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            font-size: 11px;
            line-height: 1;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body>
    <?php include "header.php"; ?>

    <section class="account-page active-page">
        <div class="account-page-header">
            <div class="account-page-title">
                <h1>✨ Đăng Tin Cho Thuê Mới</h1>
                <p>Điền đầy đủ thông tin chi tiết, tải nhiều ảnh căn hộ và chọn vị trí ghim trên bản đồ.</p>
            </div>
            <a href="index.php" class="back-arrow-btn" title="Quay lại">←</a>
        </div>

        <div class="account-shell post-shell">
            <?php if ($msg): ?><p style="color:red; margin-bottom:15px;"><?= $msg ?></p><?php endif; ?>

            <form method="POST" action="post.php" id="postListingForm">
                <input type="hidden" name="lat" id="latInput" value="21.0285">
                <input type="hidden" name="lng" id="lngInput" value="105.8542">
                <input type="hidden" name="galleryJson" id="galleryJsonInput" value="[]">

                <div class="post-form-grid">
                    <div class="post-column">
                        <div class="post-form-group">
                            <label>🏠 Loại hình bất động sản *</label>
                            <select name="type" id="postType" required>
                                <option value="room">🏠 Phòng trọ sinh viên / Người đi làm</option>
                                <option value="vinhome">🏢 Căn hộ Vinhome cao cấp</option>
                            </select>
                        </div>

                        <div class="post-form-group">
                            <label>📝 Tiêu đề tin đăng *</label>
                            <input name="title" id="postTitle" type="text" placeholder="Ví dụ: Phòng trọ Full nội thất Cầu Giấy" required>
                        </div>

                        <div class="post-form-row">
                            <div class="post-form-group">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                    <label style="margin-bottom:0;">💰 Giá thuê / tháng *</label>
                                    <button type="button" onclick="aiSuggestPricing()" style="background:#f59e0b; color:white; border:none; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:bold;">💡 AI Gợi ý giá</button>
                                </div>
                                <input name="price" id="postPrice" type="number" min="0" placeholder="3000000" required>
                            </div>

                            <div class="post-form-group">
                                <label>📐 Diện tích (m²) *</label>
                                <input name="area" id="postArea" type="number" min="1" placeholder="25" required>
                            </div>
                        </div>

                        <div class="post-form-group">
                            <label>📍 Tỉnh / Thành phố *</label>
                            <select name="province" id="postProvince" required>
                                <option>Hà Nội</option>
                                <option>Hồ Chí Minh</option>
                                <option>Đà Nẵng</option>
                                <option>Hải Phòng</option>
                            </select>
                        </div>

                        <div class="post-form-group">
                            <label>🏙️ Địa chỉ chi tiết *</label>
                            <input name="address" id="postAddress" type="text" placeholder="Số nhà, ngõ, đường, quận..." required>
                        </div>
                    </div>

                    <div class="post-column">
                        <div class="post-form-group">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                <label style="margin-bottom:0;">🖼️ Tải nhiều ảnh thực tế (Tối đa 8 ảnh)</label>
                                <span id="imageCountBadge" style="font-size:12px; color:#0d9488; font-weight:bold;">0 / 8 ảnh</span>
                            </div>
                            <input type="file" id="multiImageInput" accept="image/*" multiple onchange="handleMultipleImages(event)">
                            <div id="imagePreviewBox" class="image-preview-box" style="min-height: 110px; padding: 10px;">
                                <span id="emptyPreviewText">📷 Chọn nhiều ảnh cùng lúc hoặc thêm từng ảnh (Ảnh đầu tiên là ảnh bìa)</span>
                                <div id="multiPreviewGrid" class="multi-preview-grid"></div>
                            </div>
                        </div>

                        <div class="post-form-group">
                            <label>⚡ Tiện ích đi kèm</label>
                            <div class="amenity-badge-group">
                                <label class="amenity-badge"><input type="checkbox" class="postAmenity" name="amenities[]" value="Wi-Fi"> 📶 Wi-Fi</label>
                                <label class="amenity-badge"><input type="checkbox" class="postAmenity" name="amenities[]" value="Chỗ để xe"> 🛵 Chỗ để xe</label>
                                <label class="amenity-badge"><input type="checkbox" class="postAmenity" name="amenities[]" value="Điều hòa"> ❄️ Điều hòa</label>
                                <label class="amenity-badge"><input type="checkbox" class="postAmenity" name="amenities[]" value="Thang máy"> 🛗 Thang máy</label>
                            </div>
                        </div>

                        <div class="post-form-group">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                <label style="margin-bottom:0;">📄 Mô tả chi tiết *</label>
                                <button type="button" onclick="aiGenerateDescription()" style="background:linear-gradient(135deg, #6366f1, #a855f7); color:white; border:none; padding:4px 10px; border-radius:6px; font-size:11px; font-weight:bold;">✨ Tạo mô tả bằng AI</button>
                            </div>
                            <textarea name="description" id="postDescription" rows="4" required></textarea>
                        </div>
                    </div>

                    <div class="post-form-group full">
                        <div class="post-map-block">
                            <div class="post-map-head">
                                <div>
                                    <label style="font-weight: 800; font-size: 15px;">🗺️ Ghim vị trí trên bản đồ *</label>
                                    <p style="font-size: 13px; color: #64748b;">Tự động nhảy khi nhập địa chỉ, hoặc click / kéo ghim để chỉnh chính xác.</p>
                                </div>
                                <div id="postCoordinates">📍 Mặc định: Hà Nội</div>
                            </div>
                            <div id="postMap"></div>
                        </div>
                    </div>
                </div>

                <div class="post-actions">
                    <a href="index.php" class="post-cancel-btn">Hủy bỏ</a>
                    <button type="submit" class="post-submit-btn">📤 Đăng tin cho Admin duyệt ngay</button>
                </div>
            </form>
        </div>
    </section>

    <?php include "footer.php"; ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const postMap = L.map("postMap").setView([21.0285, 105.8542], 13);
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(postMap);

        let pin = L.marker([21.0285, 105.8542], { draggable: true }).addTo(postMap);

        function setMapPinPosition(lat, lng, zoomLevel = null, labelText = null) {
            const numLat = parseFloat(lat);
            const numLng = parseFloat(lng);
            pin.setLatLng([numLat, numLng]);
            if (zoomLevel) {
                postMap.flyTo([numLat, numLng], zoomLevel, { duration: 1 });
            }
            document.getElementById("latInput").value = numLat.toFixed(6);
            document.getElementById("lngInput").value = numLng.toFixed(6);
            document.getElementById("postCoordinates").textContent = labelText || `📍 ${numLat.toFixed(4)}, ${numLng.toFixed(4)}`;
        }

        // Click trên bản đồ để chọn vị trí
        postMap.on("click", function (e) {
            setMapPinPosition(e.latlng.lat, e.latlng.lng);
        });

        // Kéo thả ghim để chỉnh vị trí chính xác
        pin.on("dragend", function () {
            const pos = pin.getLatLng();
            setMapPinPosition(pos.lat, pos.lng);
        });

        // Tự động tìm tọa độ khi nhập địa chỉ hoặc đổi Tỉnh / Thành phố
        const addressInput = document.getElementById("postAddress");
        const provinceSelect = document.getElementById("postProvince");
        const coordStatus = document.getElementById("postCoordinates");

        async function geocodePostAddress() {
            const rawAddress = addressInput.value.trim();
            const province = provinceSelect.value.trim();
            if (!rawAddress && !province) return;

            const fullQuery = rawAddress ? `${rawAddress}, ${province}, Việt Nam` : `${province}, Việt Nam`;
            coordStatus.textContent = "⏳ Đang tìm vị trí trên bản đồ...";

            try {
                const url = `https://nominatim.openstreetmap.org/search?format=json&countrycodes=vn&limit=1&q=${encodeURIComponent(fullQuery)}`;
                const res = await fetch(url, { headers: { "Accept-Language": "vi" } });
                const data = await res.json();

                if (data && data.length > 0) {
                    const zoom = rawAddress.length >= 5 ? 16 : 12;
                    setMapPinPosition(data[0].lat, data[0].lon, zoom, `📍 Đã định vị: ${parseFloat(data[0].lat).toFixed(4)}, ${parseFloat(data[0].lon).toFixed(4)}`);
                } else {
                    coordStatus.textContent = "⚠️ Không tìm thấy chính xác, hãy click hoặc kéo ghim trên bản đồ.";
                }
            } catch (err) {
                coordStatus.textContent = "⚠️ Lỗi kết nối bản đồ, hãy click chọn vị trí thủ công.";
            }
        }

        let addressDebounceTimer;
        addressInput.addEventListener("input", function () {
            clearTimeout(addressDebounceTimer);
            addressDebounceTimer = setTimeout(geocodePostAddress, 900);
        });

        addressInput.addEventListener("blur", function () {
            clearTimeout(addressDebounceTimer);
            geocodePostAddress();
        });

        provinceSelect.addEventListener("change", function () {
            geocodePostAddress();
        });

        let selectedImages = [];
        const MAX_IMAGES = 8;

        // Tự động nén ảnh trước khi lưu để đăng nhiều ảnh vẫn cực nhẹ và nhanh
        function compressImage(file, maxWidth = 900, quality = 0.72) {
            return new Promise((resolve) => {
                const reader = new FileReader();
                reader.onload = function (e) {
                    const img = new Image();
                    img.onload = function () {
                        const canvas = document.createElement("canvas");
                        let width = img.width;
                        let height = img.height;
                        if (width > maxWidth) {
                            height = Math.round((height * maxWidth) / width);
                            width = maxWidth;
                        }
                        canvas.width = width;
                        canvas.height = height;
                        const ctx = canvas.getContext("2d");
                        ctx.drawImage(img, 0, 0, width, height);
                        resolve(canvas.toDataURL("image/jpeg", quality));
                    };
                    img.src = e.target.result;
                };
                reader.readAsDataURL(file);
            });
        }

        async function handleMultipleImages(event) {
            const files = Array.from(event.target.files);
            if (!files.length) return;

            const remaining = MAX_IMAGES - selectedImages.length;
            if (remaining <= 0) {
                alert(`Bạn chỉ có thể tải lên tối đa ${MAX_IMAGES} ảnh.`);
                return;
            }

            const filesToProcess = files.slice(0, remaining);
            for (const file of filesToProcess) {
                const compressedBase64 = await compressImage(file);
                selectedImages.push(compressedBase64);
            }

            event.target.value = ""; // Reset input để có thể chọn thêm đợt ảnh khác
            renderImagePreviews();
        }

        function removeImage(index) {
            selectedImages.splice(index, 1);
            renderImagePreviews();
        }

        function renderImagePreviews() {
            const grid = document.getElementById("multiPreviewGrid");
            const emptyText = document.getElementById("emptyPreviewText");
            const badge = document.getElementById("imageCountBadge");
            const hiddenInput = document.getElementById("galleryJsonInput");

            badge.textContent = `${selectedImages.length} / ${MAX_IMAGES} ảnh`;
            hiddenInput.value = JSON.stringify(selectedImages);

            if (selectedImages.length === 0) {
                emptyText.style.display = "block";
                grid.innerHTML = "";
                return;
            }

            emptyText.style.display = "none";
            grid.innerHTML = selectedImages.map((src, idx) => `
                <div class="preview-thumb-item">
                    <img src="${src}" alt="Ảnh ${idx + 1}">
                    ${idx === 0 ? '<span class="preview-thumb-badge">Ảnh bìa</span>' : ''}
                    <button type="button" class="preview-remove-btn" onclick="removeImage(${idx})" title="Xóa ảnh">×</button>
                </div>
            `).join("");
        }

        // AI Gợi ý giá thông minh theo loại hình, tỉnh thành, khu vực & số tiện ích
        function aiSuggestPricing() {
            const type = document.getElementById("postType").value;
            const province = document.getElementById("postProvince").value;
            const address = document.getElementById("postAddress").value.toLowerCase();
            const area = Number(document.getElementById("postArea").value) || 25;
            const checkedAmenities = document.querySelectorAll(".postAmenity:checked").length;

            let baseRate = (type === "vinhome") ? 160000 : 110000;
            if (province === "Hà Nội" || province === "Hồ Chí Minh") {
                baseRate += 20000;
            }

            let bonus = checkedAmenities * 150000;
            if (address.includes("cầu giấy") || address.includes("quận 1") || address.includes("đống đa") || address.includes("ocean park") || address.includes("smart city")) {
                bonus += 400000;
            }

            const rawPrice = (area * baseRate) + bonus;
            const finalPrice = Math.round(rawPrice / 100000) * 100000;

            document.getElementById("postPrice").value = finalPrice;
            alert(`💡 AI Phân tích thị trường (${province} - ${area}m² - ${checkedAmenities} tiện ích):\n👉 Mức giá đề xuất tối ưu: ${finalPrice.toLocaleString('vi-VN')}đ/tháng`);
        }

        // AI Tạo mô tả chi tiết dựa trên toàn bộ thông tin form
        function aiGenerateDescription() {
            const typeText = document.getElementById("postType").value === "vinhome" ? "CĂN HỘ VINHOME CAO CẤP" : "PHÒNG TRỌ CHÍNH CHỦ";
            const title = document.getElementById("postTitle").value.trim() || "Cho thuê không gian sống tiện nghi";
            const area = document.getElementById("postArea").value || "25";
            const price = Number(document.getElementById("postPrice").value || 3000000).toLocaleString('vi-VN');
            const province = document.getElementById("postProvince").value;
            const address = document.getElementById("postAddress").value.trim();
            const fullLoc = address ? `${address}, ${province}` : province;

            const amenities = Array.from(document.querySelectorAll(".postAmenity:checked")).map(el => el.value);
            const amenityLine = amenities.length > 0 ? `✅ Trang bị đầy đủ: ${amenities.join(", ")}.` : "✅ Không gian thoáng đãng, sạch sẽ, dọn vào ở ngay.";

            document.getElementById("postDescription").value =
`🔥 [${typeText}] ${title.toUpperCase()}
📍 Vị trí đắc địa: ${fullLoc} – thuận tiện di chuyển đi học, đi làm.
📐 Diện tích sử dụng: ${area}m², thiết kế tối ưu ánh sáng tự nhiên.
💰 Giá thuê ưu đãi: ${price}đ/tháng (cọc linh hoạt, hợp đồng rõ ràng).
${amenityLine}
🔒 An ninh đảm bảo 24/7, giờ giấc tự do, không chung chủ. Liên hệ ngay để xem phòng trực tiếp!`;
        }
    </script>
</body>
</html>