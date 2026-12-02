<?php
if (!isset($conn)) {
    @include_once "config.php";
}
$aiRoomsData = [];
if (isset($conn) && $conn) {
    $aiQuery = @$conn->query("SELECT * FROM listings WHERE status='APPROVED' ORDER BY is_vip DESC, id DESC");
    if ($aiQuery) {
        while ($row = $aiQuery->fetch_assoc()) {
            $aiRoomsData[] = [
                'id' => (int)($row['id'] ?? 0),
                'title' => $row['title'] ?? '',
                'price' => (int)($row['price'] ?? 0),
                'area' => $row['area'] ?? '',
                'address' => $row['address'] ?? ($row['location'] ?? ''),
                'description' => $row['description'] ?? '',
                'amenities' => $row['amenities'] ?? '',
                'type' => $row['type'] ?? 'room',
                'is_vip' => (int)($row['is_vip'] ?? 0),
                'is_rented' => (int)($row['is_rented'] ?? 0)
            ];
        }
    }
}
?>
<footer class="footer">
    <div class="footer-content">
        <div class="footer-brand">
            <h2>🏠 <span>Rent</span>Map</h2>
            <p>Nền tảng tìm kiếm và cho thuê phòng trọ, Vinhome trực quan trên bản đồ.</p>
        </div>
        <div class="footer-links">
            <h3>Liên kết</h3>
            <a href="index.php">Trang chủ</a>
            <a href="index.php#propertySection">Tìm phòng</a>
            <a href="<?= isset($_SESSION['user']) ? 'post.php' : 'login.php' ?>">Đăng tin</a>
        </div>
        <div class="footer-links">
            <h3>Hỗ trợ</h3>
            <a href="#">Trợ giúp</a>
            <a href="#">Điều khoản</a>
            <a href="#">Chính sách bảo mật</a>
        </div>
    </div>
    <div class="copyright">© 2026 RentMap - Website tìm phòng trọ và Vinhome</div>
</footer>

<!-- CHATBOT AI TỰ ĐỘNG NHẢY TRANG -->
<style>
    .ai-quick-chips {
        display: flex;
        gap: 6px;
        overflow-x: auto;
        padding: 8px 10px;
        border-top: 1px solid rgba(148, 163, 184, 0.25);
    }
    .ai-chip-btn {
        white-space: nowrap;
        font-size: 11px;
        padding: 4px 9px;
        border-radius: 14px;
        border: 1px solid #0d9488;
        background: rgba(13, 148, 136, 0.08);
        color: #0d9488;
        cursor: pointer;
        font-weight: 600;
    }
    .ai-chip-btn:hover {
        background: #0d9488;
        color: #ffffff;
    }
    .ai-rooms-list {
        max-height: 220px;
        overflow-y: auto;
        margin-top: 8px;
        padding-right: 4px;
    }
    .ai-room-card {
        display: block;
        text-decoration: none;
        background: rgba(13, 148, 136, 0.12);
        border: 1px solid rgba(13, 148, 136, 0.35);
        border-radius: 8px;
        padding: 7px 9px;
        margin-bottom: 6px;
        color: inherit;
    }
</style>

<div id="aiChatWidget" class="ai-chat-widget">
    <button id="aiChatToggle" class="ai-chat-toggle" onclick="toggleAiChat()">🤖 Trợ lý AI</button>
    <div id="aiChatBox" class="ai-chat-box">
        <div class="ai-chat-header">
            <span>🤖 RentMap AI Assistant</span>
            <button onclick="toggleAiChat()">✕</button>
        </div>
        <div id="aiChatMessages" class="ai-chat-messages">
            <div class="ai-msg bot">Xin chào! Hãy nhập nhu cầu (VD: <em>"gác lửng"</em>, <em>"giá rẻ nhất"</em>, <em>"bản đồ"</em>, <em>"đăng tin"</em>...) tôi sẽ <strong>nhảy trực tiếp vào trang kết quả</strong> cho bạn!</div>
        </div>
        <div class="ai-quick-chips">
            <button type="button" class="ai-chip-btn" onclick="sendQuickAi('Phòng giá rẻ nhất')">Giá rẻ nhất</button>
            <button type="button" class="ai-chip-btn" onclick="sendQuickAi('Mở bản đồ')">Bản đồ</button>
            <button type="button" class="ai-chip-btn" onclick="sendQuickAi('Danh sách Vinhome')">Vinhome</button>
            <button type="button" class="ai-chip-btn" onclick="sendQuickAi('Đăng tin mới')">Đăng tin</button>
        </div>
        <div class="ai-chat-input">
            <input type="text" id="aiInput" placeholder="Hỏi để nhảy thẳng vào trang..." onkeypress="if(event.key==='Enter') sendAiMessage()">
            <button onclick="sendAiMessage()">Gửi</button>
        </div>
    </div>
</div>

<!-- MOBILE BOTTOM NAV -->
<nav class="bottom-nav">
    <a href="index.php" class="<?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">
        <span>🏠</span><small>Trang chủ</small>
    </a>
    <a href="index.php#propertySection">
        <span>🔎</span><small>Tìm kiếm</small>
    </a>
    <a href="index.php#mapSection">
        <span>🗺️</span><small>Bản đồ</small>
    </a>
    <a href="my_listings.php">
        <span>📋</span><small>Tin đăng</small>
    </a>
    <a href="<?= isset($_SESSION['user']) ? 'profile.php' : 'login.php' ?>">
        <span>👤</span><small>Cá nhân</small>
    </a>
</nav>

<script>
    const RENTMAP_DB = <?= json_encode($aiRoomsData, JSON_UNESCAPED_UNICODE) ?>;

    if (localStorage.getItem("rentmapDarkMode") === "true") {
        document.body.classList.add("dark-mode");
    }
    function toggleDarkMode() {
        document.body.classList.toggle("dark-mode");
        localStorage.setItem("rentmapDarkMode", document.body.classList.contains("dark-mode") ? "true" : "false");
    }
    function toggleAccountMenu() {
        document.getElementById("accountDropdown")?.classList.toggle("show");
    }
    function toggleAiChat() {
        document.getElementById("aiChatBox")?.classList.toggle("show");
    }
    function sendQuickAi(text) {
        document.getElementById("aiInput").value = text;
        sendAiMessage();
    }

    function jumpToUrl(box, message, url) {
        box.innerHTML += `<div class="ai-msg bot">${message}</div>`;
        box.scrollTop = box.scrollHeight;
        setTimeout(() => {
            window.location.href = url;
        }, 800);
    }

    function renderRoomCards(list) {
        if (!list || list.length === 0) return "";
        return `<div class="ai-rooms-list">` + list.map(r => `
            <a href="detail.php?id=${r.id}" class="ai-room-card">
                <div style="font-weight:700; color:#0d9488;">${r.is_vip ? '⭐ ' : '🏠 '}${r.title}</div>
                <div style="font-size:12px; color:#dc2626; font-weight:700;">💰 ${Number(r.price).toLocaleString('vi-VN')}đ/tháng • 📐 ${r.area}m²</div>
                <div style="font-size:11px; opacity:0.85;">📍 ${r.address}</div>
            </a>
        `).join("") + `</div>`;
    }

    function sendAiMessage() {
        const input = document.getElementById("aiInput");
        const box = document.getElementById("aiChatMessages");
        const rawText = input.value.trim();
        if (!rawText) return;

        const safeQ = rawText.replace(/</g, "&lt;").replace(/>/g, "&gt;");
        box.innerHTML += `<div class="ai-msg user">${safeQ}</div>`;
        input.value = "";

        const q = rawText.toLowerCase();

        // 1. Điều hướng trực tiếp tới các trang chức năng của website
        if (q.includes("bản đồ") || q.includes("map")) {
            return jumpToUrl(box, "🗺️ Đang mở thẳng <strong>Bản đồ tìm phòng</strong>...", "map.php");
        }
        if (q.includes("đăng tin") || q.includes("up bài") || q.includes("cho thuê")) {
            return jumpToUrl(box, "📝 Đang chuyển thẳng tới trang <strong>Đăng tin mới</strong>...", "post.php");
        }
        if (q.includes("đăng nhập") || q.includes("login")) {
            return jumpToUrl(box, "🔑 Đang mở trang <strong>Đăng nhập</strong>...", "login.php");
        }
        if (q.includes("đăng ký") || q.includes("tạo tài khoản")) {
            return jumpToUrl(box, "✍️ Đang mở trang <strong>Đăng ký tài khoản</strong>...", "register.php");
        }
        if (q.includes("tin đã đăng") || q.includes("quản lý tin") || q.includes("đặt cọc của tôi") || q.includes("lịch hẹn")) {
            return jumpToUrl(box, "📋 Đang mở không gian <strong>Quản lý cá nhân</strong>...", "my_listings.php");
        }
        if (q.includes("hồ sơ") || q.includes("profile") || q.includes("đổi mật khẩu")) {
            return jumpToUrl(box, "👤 Đang mở trang <strong>Hồ sơ cá nhân</strong>...", "profile.php");
        }
        if (q.includes("admin") || q.includes("quản trị") || q.includes("duyệt tin")) {
            return jumpToUrl(box, "🛡️ Đang chuyển tới <strong>Trang Quản Trị (Admin)</strong>...", "admin.php");
        }
        if (q === "trang chủ" || q === "home") {
            return jumpToUrl(box, "🏠 Đang quay về <strong>Trang chủ</strong>...", "index.php");
        }

        // 2. Lọc phòng theo yêu cầu trong cơ sở dữ liệu
        let results = [...RENTMAP_DB];
        let cleanQ = q;
        let hasSpecificFilter = false;

        if (q.includes("vinhome") || q.includes("căn hộ") || q.includes("chung cư")) {
            results = results.filter(r => r.type === 'vinhome');
            cleanQ = cleanQ.replace(/vinhome|căn hộ|chung cư/g, '');
            hasSpecificFilter = true;
        } else if (q.includes("phòng trọ") || q.includes("nhà trọ")) {
            results = results.filter(r => r.type === 'room');
            cleanQ = cleanQ.replace(/phòng trọ|nhà trọ/g, '');
            hasSpecificFilter = true;
        }

        const underMatch = q.match(/dưới\s*(\d+(?:[\.,]\d+)?)\s*(tr|triệu)?/);
        const overMatch = q.match(/trên\s*(\d+(?:[\.,]\d+)?)\s*(tr|triệu)?/);
        const rangeMatch = q.match(/(\d+(?:[\.,]\d+)?)\s*(?:-|đến|tới)\s*(\d+(?:[\.,]\d+)?)\s*(tr|triệu)?/);

        if (underMatch) {
            const maxP = parseFloat(underMatch[1].replace(',', '.')) * 1000000;
            results = results.filter(r => r.price <= maxP);
            cleanQ = cleanQ.replace(underMatch[0], '');
            hasSpecificFilter = true;
        } else if (overMatch) {
            const minP = parseFloat(overMatch[1].replace(',', '.')) * 1000000;
            results = results.filter(r => r.price >= minP);
            cleanQ = cleanQ.replace(overMatch[0], '');
            hasSpecificFilter = true;
        } else if (rangeMatch) {
            const p1 = parseFloat(rangeMatch[1].replace(',', '.')) * 1000000;
            const p2 = parseFloat(rangeMatch[2].replace(',', '.')) * 1000000;
            results = results.filter(r => r.price >= p1 && r.price <= p2);
            cleanQ = cleanQ.replace(rangeMatch[0], '');
            hasSpecificFilter = true;
        }

        if (q.includes("rẻ")) {
            results.sort((a, b) => a.price - b.price);
            cleanQ = cleanQ.replace(/giá rẻ nhất|giá rẻ|rẻ nhất|rẻ/g, '');
            hasSpecificFilter = true;
        } else if (q.includes("đắt") || q.includes("cao nhất")) {
            results.sort((a, b) => b.price - a.price);
            cleanQ = cleanQ.replace(/giá cao nhất|cao nhất|đắt nhất|đắt/g, '');
            hasSpecificFilter = true;
        } else if (q.includes("vip")) {
            results = results.filter(r => r.is_vip === 1);
            cleanQ = cleanQ.replace(/vip/g, '');
            hasSpecificFilter = true;
        }

        const stopWords = ['có thể', 'giúp tôi', 'cho tôi', 'tìm kiếm', 'tìm', 'kiếm', 'muốn', 'thuê', 'phòng', 'ở', 'tại', 'khu vực', 'khu', 'giá', 'nào', 'không', 'ko', 'với', 'và', 'là', 'của', 'các', 'những', 'tất cả', 'toàn bộ', 'danh sách', 'liên quan', 'đến', 'wed', 'web', 'giúp', 'tôi', 'mình', 'bạn', 'gợi ý', 'xem', 'mở'];
        stopWords.forEach(w => { cleanQ = cleanQ.split(w).join(' '); });
        const keyword = cleanQ.replace(/\s+/g, ' ').trim();

        if (keyword.length > 0) {
            const words = keyword.split(' ').filter(w => w.length >= 2);
            results = results.filter(r => {
                const fullText = `${r.title} ${r.address} ${r.description} ${r.amenities}`.toLowerCase();
                return fullText.includes(keyword) || (words.length > 0 && words.every(w => fullText.includes(w)));
            });
            hasSpecificFilter = true;
        }

        // 3. Nhảy trực tiếp vào kết quả phù hợp nhất
        if (results.length > 0) {
            // Nếu chỉ hỏi chung "danh sách vinhome" hoặc "danh sách phòng trọ" không kèm từ khóa riêng -> nhảy sang trang danh mục
            if (keyword === '' && !underMatch && !overMatch && !rangeMatch && !q.includes("rẻ") && !q.includes("đắt") && (q.includes("danh sách") || q.includes("tất cả"))) {
                if (q.includes("vinhome")) {
                    return jumpToUrl(box, "🏢 Đang mở danh mục <strong>Căn hộ Vinhome</strong>...", "vinhome.php");
                }
                if (q.includes("phòng trọ")) {
                    return jumpToUrl(box, "🏠 Đang mở danh mục <strong>Phòng trọ</strong>...", "rooms.php");
                }
            }

            const topRoom = results[0];
            const msgHtml = `🚀 Tìm thấy <strong>${results.length} kết quả</strong>! Đang nhảy thẳng vào: <strong>${topRoom.title}</strong>...` + renderRoomCards(results);
            return jumpToUrl(box, msgHtml, `detail.php?id=${topRoom.id}`);
        }

        // 4. Nếu không khớp phòng nào -> nhảy về khu vực danh sách phòng ngoài trang chủ
        if (RENTMAP_DB.length > 0 && hasSpecificFilter) {
            return jumpToUrl(box, `😅 Không có phòng khớp "${safeQ}". Đang chuyển tới <strong>Danh sách toàn bộ phòng</strong>...`, "index.php#propertySection");
        }

        box.innerHTML += `<div class="ai-msg bot">Hãy thử gõ: <strong>"gác lửng"</strong>, <strong>"giá rẻ nhất"</strong>, <strong>"Quận 10"</strong>, <strong>"bản đồ"</strong> hoặc <strong>"đăng tin"</strong> để AI nhảy thẳng tới trang đó!</div>`;
        box.scrollTop = box.scrollHeight;
    }
</script>   