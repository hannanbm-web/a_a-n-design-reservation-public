<?php
/**
 * 管理者ダッシュボード（カレンダービュー）
 */

$pageTitle = '予約管理';
$pageEnTitle = 'Admin Dashboard';
$bodyClass = 'admin-dashboard';

// ヘルパー関数
if (!function_exists('getStatusLabel')) {
    function getStatusLabel($status) {
        $labels = [
            'pending' => '申請中',
            'arranged' => '役所手配済',
            'confirmed' => '日時確定',
            'completed' => '検査済',
            'done' => '完了',
        ];
        return $labels[$status] ?? $status;
    }
}

// カレンダーイベント用JSON
$eventsJson = json_encode($calendarEvents ?? []);

ob_start();
?>

<!-- ステータス統計 -->
<div class="rsv-dashboard-stats">
    <div class="rsv-stat-card">
        <div class="rsv-stat-number pending"><?php echo $stats['pending'] ?? 0; ?></div>
        <div class="rsv-stat-label" style="color: var(--rsv-status-pending);">申請済（受付確認中）</div>
    </div>
    <div class="rsv-stat-card">
        <div class="rsv-stat-number arranged"><?php echo $stats['arranged'] ?? 0; ?></div>
        <div class="rsv-stat-label" style="color: var(--rsv-status-arranged);">役所手配済（時間未定）</div>
    </div>
    <div class="rsv-stat-card">
        <div class="rsv-stat-number confirmed"><?php echo $stats['confirmed'] ?? 0; ?></div>
        <div class="rsv-stat-label" style="color: var(--rsv-status-confirmed);">日時確定（検査未）</div>
    </div>
    <div class="rsv-stat-card">
        <div class="rsv-stat-number pending"><?php echo $stats['completed'] ?? 0; ?></div>
        <div class="rsv-stat-label" style="color: var(--rsv-status-pending);">検査済（指摘有・未完了）</div>
    </div>
</div>

<!-- ビュー切り替えタブ -->
<div class="rsv-view-tabs">
    <button type="button" class="rsv-view-tab active" data-view="calendar">
        <span class="en">Calendar</span>
        カレンダー
    </button>
    <button type="button" class="rsv-view-tab" data-view="list">
        <span class="en">List</span>
        一覧
    </button>
</div>

<!-- カレンダービュー -->
<div class="rsv-card rsv-view-content" id="calendar-view">
    <div class="rsv-card-header">
        <h3 class="rsv-card-title">
            <span class="en">Inspection Calendar</span>
            検査予定カレンダー
        </h3>
    </div>
    <div id="calendar" class="rsv-calendar"></div>
</div>

<!-- リストビュー -->
<div class="rsv-card rsv-view-content" id="list-view" style="display: none;">
    <div class="rsv-card-header">
        <h3 class="rsv-card-title">
            <span class="en">All Reservations</span>
            予約一覧
        </h3>
        <div class="rsv-card-actions">
            <select id="status-filter" class="rsv-form-select rsv-form-select-sm">
                <option value="">すべてのステータス</option>
                <option value="pending">申請中</option>
                <option value="arranged">役所手配済</option>
                <option value="confirmed">日時確定</option>
                <option value="completed">完了</option>
            </select>
        </div>
    </div>

    <?php if (empty($reservations)): ?>
    <div class="rsv-text-center" style="padding: 3rem;">
        <p style="color: #999;">予約はまだありません</p>
    </div>
    <?php else: ?>
    <div class="rsv-table-responsive">
        <table class="rsv-table">
            <thead>
                <tr>
                    <th>ステータス</th>
                    <th>工務店</th>
                    <th>物件名</th>
                    <th>検査種類</th>
                    <th>希望日</th>
                    <th>確定日時</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $reservation): ?>
                <tr data-status="<?php echo $reservation['status']; ?>">
                    <td>
                        <span class="rsv-badge rsv-badge-<?php echo $reservation['status']; ?>">
                            <?php echo getStatusLabel($reservation['status']); ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars($reservation['company_name'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($reservation['property_name']); ?></td>
                    <td><?php echo htmlspecialchars($reservation['inspection_type_name'] ?? '完了検査'); ?></td>
                    <td><?php echo date('Y/m/d', strtotime($reservation['preferred_date_1'])); ?></td>
                    <td>
                        <?php if ($reservation['confirmed_date']): ?>
                            <?php echo date('Y/m/d', strtotime($reservation['confirmed_date'])); ?>
                            <?php echo $reservation['confirmed_time']; ?>
                        <?php else: ?>
                            <span style="color: #999;">未確定</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="<?php echo $reservationUrl; ?>/admin/reservations/<?php echo $reservation['id']; ?>" class="rsv-btn rsv-btn-sm rsv-btn-outline">
                            詳細
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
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
    // ビュー切り替え
    var viewTabs = document.querySelectorAll(".rsv-view-tab");
    var viewContents = document.querySelectorAll(".rsv-view-content");

    viewTabs.forEach(function(tab) {
        tab.addEventListener("click", function() {
            var view = this.dataset.view;

            viewTabs.forEach(function(t) { t.classList.remove("active"); });
            tab.classList.add("active");

            viewContents.forEach(function(content) {
                content.style.display = content.id === view + "-view" ? "block" : "none";
            });
        });
    });

    // ステータスフィルター
    var statusFilter = document.getElementById("status-filter");
    if (statusFilter) {
        statusFilter.addEventListener("change", function() {
            var status = this.value;
            var rows = document.querySelectorAll(".rsv-table tbody tr");

            rows.forEach(function(row) {
                if (!status || row.dataset.status === status) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            });
        });
    }

    // FullCalendar初期化
    var calendarEl = document.getElementById("calendar");
    if (calendarEl) {
        var events = <?php echo $eventsJson; ?>;
        var baseUrl = "<?php echo $reservationUrl; ?>";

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
                window.location.href = baseUrl + "/admin/reservations/" + info.event.id;
            },
            eventClassNames: function(arg) {
                return ["rsv-calendar-event", "rsv-calendar-event-" + arg.event.extendedProps.status];
            },
            dayCellClassNames: function(arg) {
                return ["rsv-calendar-clickable"];
            },
            dayMaxEvents: false
        });

        calendar.render();
    }
});
</script>
<?php
$extraJs = ob_get_clean();

include __DIR__ . '/../layouts/main.php';
