<?php
/**
 * 工務店ダッシュボード
 */

$pageTitle = '予約管理';
$pageEnTitle = 'Dashboard';
$bodyClass = 'client-dashboard';

// ヘルパー関数
if (!function_exists('getStatusLabel')) {
    function getStatusLabel($status) {
        $labels = [
            'pending' => '申請済（受付確認中）',
            'arranged' => '役所手配済（時間未定）',
            'confirmed' => '日時確定（検査未）',
            'completed' => '検査済（投稿者・未完了）',
            'done' => '完了',
        ];
        return $labels[$status] ?? $status;
    }
}

// カレンダーイベント用JSON
$eventsJson = json_encode($calendarEvents ?? []);
$personalEventsJson = json_encode($personalEvents ?? []);
$companyEventsJson = json_encode($companyEvents ?? []);

// 現在のビュー
$currentView = $_GET['view'] ?? 'calendar';

// 現在のカレンダータブ
$calendarTab = $calendarTab ?? 'personal';

// 総件数
$totalCount = count($reservations ?? []);

// 会社所属しているか
$hasCompany = !empty($companyId);

ob_start();
?>

<!-- カレンダータブ（個人/全グループ/各グループ） -->
<?php if ($hasCompanyGroups): ?>
<div class="rsv-calendar-tabs">
    <a href="<?= $reservationUrl ?>/client/dashboard?tab=personal" class="rsv-calendar-tab <?= $calendarTab === 'personal' ? 'active' : '' ?>">
        <span class="en">Personal</span>
        担当者予定
    </a>
    <?php if (count($companyGroups) > 1): ?>
    <a href="<?= $reservationUrl ?>/client/dashboard?tab=all_groups" class="rsv-calendar-tab <?= $calendarTab === 'all_groups' ? 'active' : '' ?>">
        <span class="en">All Groups</span>
        全グループ
    </a>
    <?php endif; ?>
    <?php foreach ($companyGroups as $group): ?>
    <a href="<?= $reservationUrl ?>/client/dashboard?tab=group_<?= $group['id'] ?>" class="rsv-calendar-tab <?= $calendarTab === 'group_' . $group['id'] ? 'active' : '' ?>">
        <span class="en">Company</span>
        <?= htmlspecialchars($group['name']) ?>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ステータス統計 -->
<div class="rsv-dashboard-stats">
    <div class="rsv-stat-card">
        <div class="rsv-stat-number pending"><?= $stats['pending'] ?? 0 ?></div>
        <div class="rsv-stat-label" style="color: var(--rsv-status-pending);">申請済（受付確認中）</div>
    </div>
    <div class="rsv-stat-card">
        <div class="rsv-stat-number arranged"><?= $stats['arranged'] ?? 0 ?></div>
        <div class="rsv-stat-label" style="color: var(--rsv-status-arranged);">役所手配済（時間未定）</div>
    </div>
    <div class="rsv-stat-card">
        <div class="rsv-stat-number confirmed"><?= $stats['confirmed'] ?? 0 ?></div>
        <div class="rsv-stat-label" style="color: var(--rsv-status-confirmed);">日時確定（検査未）</div>
    </div>
    <div class="rsv-stat-card">
        <div class="rsv-stat-number pending"><?= $stats['completed'] ?? 0 ?></div>
        <div class="rsv-stat-label" style="color: var(--rsv-status-pending);">検査済（指摘有・未完了）</div>
    </div>
</div>

<!-- アクションボタン -->
<div class="rsv-text-center rsv-mb-3">
    <a href="<?= $reservationUrl ?>/client/reservations/create" class="rsv-btn rsv-btn-primary rsv-btn-lg rsv-btn-arrow">
        New Reservation
    </a>
</div>

<!-- ビュー切り替えタブ -->
<div class="rsv-view-tabs">
    <button type="button" class="rsv-view-tab <?= $currentView === 'calendar' ? 'active' : '' ?>" data-view="calendar">
        <span class="en">Calendar</span>
        カレンダー
    </button>
    <button type="button" class="rsv-view-tab <?= $currentView === 'list' ? 'active' : '' ?>" data-view="list">
        <span class="en">List</span>
        一覧
    </button>
</div>

<!-- カレンダービュー -->
<div class="rsv-card rsv-view-content" id="calendar-view" style="<?= $currentView === 'list' ? 'display: none;' : '' ?>">
    <div class="rsv-card-header">
        <h3 class="rsv-card-title">
            <span class="en">Inspection Calendar</span>
            検査予定カレンダー
        </h3>
    </div>
    <div id="calendar" class="rsv-calendar"></div>
</div>

<!-- リストビュー -->
<div class="rsv-card rsv-view-content" id="list-view" style="<?= $currentView === 'calendar' ? 'display: none;' : '' ?>">
    <div class="rsv-card-header">
        <h3 class="rsv-card-title">
            <span class="en">Reservations</span>
            予約一覧
        </h3>
    </div>

    <!-- フィルター -->
    <div class="rsv-list-filters">
        <div class="rsv-filter-group">
            <label class="rsv-filter-label">ステータス</label>
            <select id="filter-status" class="rsv-form-select rsv-form-select-sm">
                <option value="">すべて</option>
                <option value="pending">申請済（受付確認中）</option>
                <option value="arranged">役所手配済（時間未定）</option>
                <option value="confirmed">日時確定（検査未）</option>
                <option value="completed">検査済（投稿者・未完了）</option>
            </select>
        </div>
        <div class="rsv-filter-info">
            全<?= $totalCount ?>件
        </div>
    </div>

    <?php if (empty($reservations)): ?>
    <div class="rsv-text-center" style="padding: 3rem;">
        <p style="color: #999;">予約はまだありません</p>
        <a href="<?= $reservationUrl ?>/client/reservations/create" class="rsv-btn rsv-btn-outline rsv-mt-2">
            新規予約を作成
        </a>
    </div>
    <?php else: ?>
    <?php foreach ($reservations as $reservation): ?>
    <a href="<?= $reservationUrl ?>/client/reservations/<?= $reservation['id'] ?>" class="rsv-list-item rsv-list-item-link" data-status="<?= $reservation['status'] ?>">
        <div class="rsv-list-item-main">
            <div class="rsv-list-item-title">
                <?= htmlspecialchars($reservation['property_name']) ?>
                <?php if ($calendarTab !== 'personal' && isset($reservation['user_name'])): ?>
                <span class="rsv-list-item-user">(<?= htmlspecialchars($reservation['user_name']) ?>)</span>
                <?php endif; ?>
            </div>
            <div class="rsv-list-item-meta">
                <span><?= htmlspecialchars($reservation['inspection_type_name'] ?? '完了検査') ?></span>
                <span>申請日: <?= date('Y/m/d', strtotime($reservation['created_at'])) ?></span>
                <?php if ($reservation['confirmed_date']): ?>
                <span>検査日: <?= date('Y/m/d', strtotime($reservation['confirmed_date'])) ?> <?= $reservation['confirmed_time'] ?></span>
                <?php else: ?>
                <span>希望日: <?= date('Y/m/d', strtotime($reservation['preferred_date_1'])) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="rsv-list-item-action">
            <span class="rsv-badge rsv-badge-<?= $reservation['status'] ?>">
                <?= getStatusLabel($reservation['status']) ?>
            </span>
        </div>
    </a>
    <?php endforeach; ?>

    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();

// FullCalendar.js CDN追加
$extraCss = '<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css" rel="stylesheet">';

// JavaScript
ob_start();
?>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    // 現在のビュー
    var currentView = "<?= $currentView ?>";

    // ビュー切り替え
    var viewTabs = document.querySelectorAll(".rsv-view-tab");
    var viewContents = document.querySelectorAll(".rsv-view-content");

    viewTabs.forEach(function(tab) {
        tab.addEventListener("click", function() {
            var view = this.dataset.view;
            currentView = view;

            viewTabs.forEach(function(t) { t.classList.remove("active"); });
            tab.classList.add("active");

            viewContents.forEach(function(content) {
                content.style.display = content.id === view + "-view" ? "block" : "none";
            });
        });
    });

    // フィルター変更（ページ更新なし）
    var filterStatus = document.getElementById("filter-status");
    var listItems = document.querySelectorAll(".rsv-list-item-link");
    var filterInfo = document.querySelector(".rsv-filter-info");
    var totalCount = listItems.length;

    function applyFilters() {
        var selectedStatus = filterStatus.value;
        var visibleCount = 0;

        listItems.forEach(function(item) {
            var itemStatus = item.getAttribute("data-status");
            if (!selectedStatus || itemStatus === selectedStatus) {
                item.style.display = "";
                visibleCount++;
            } else {
                item.style.display = "none";
            }
        });

        // 件数表示を更新
        if (filterInfo) {
            if (selectedStatus) {
                filterInfo.textContent = visibleCount + "/" + totalCount + "件";
            } else {
                filterInfo.textContent = "全" + totalCount + "件";
            }
        }
    }

    if (filterStatus) filterStatus.addEventListener("change", applyFilters);

    // FullCalendar初期化
    var calendarEl = document.getElementById("calendar");
    if (calendarEl) {
        var events = <?= $eventsJson ?>;
        var baseUrl = "<?= $reservationUrl ?>";
        var isAdmin = <?= ($user['role'] === 'admin') ? 'true' : 'false' ?>;

        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: "dayGridMonth",
            locale: "ja",
            headerToolbar: {
                left: "prev,next today",
                center: "title",
                right: "dayGridMonth,timeGridWeek"
            },
            buttonText: {
                today: "今日",
                month: "月",
                week: "週"
            },
            events: events,
            selectable: true,
            dateClick: function(info) {
                window.location.href = baseUrl + "/client/reservations/create?date=" + info.dateStr;
            },
            eventClick: function(info) {
                window.location.href = baseUrl + "/client/reservations/" + info.event.id;
            },
            eventClassNames: function(arg) {
                return ["rsv-calendar-event", "rsv-calendar-event-" + arg.event.extendedProps.status];
            },
            dayCellClassNames: function(arg) {
                return ["rsv-calendar-clickable"];
            },
            dayMaxEvents: 3,
            moreLinkText: function(num) {
                return "+" + num + "件";
            }
        });

        calendar.render();
    }
});
</script>
<?php
$extraJs = ob_get_clean();

include __DIR__ . '/../layouts/main.php';
