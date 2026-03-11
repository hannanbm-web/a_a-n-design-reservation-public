<?php
/**
 * 予約詳細・編集画面（管理者用）
 */

$pageTitle = '予約詳細';
$pageEnTitle = 'Reservation Detail';
$bodyClass = 'admin-reservation-detail';

// ヘルパー関数（テンプレート内で使用するため先に定義）
if (!function_exists('getStatusLabel')) {
    function getStatusLabel($status) {
        $labels = [
            'pending' => '申請未（検査申込未）',
            'arranged' => '役所手配済（時間未定）',
            'confirmed' => '日時確定（検査未）',
            'completed' => '検査済（指摘有・未完了）',
            'done' => '完了',
        ];
        return $labels[$status] ?? $status;
    }
}

// ステータス順序定義
$statusOrder = ['pending', 'arranged', 'confirmed', 'completed', 'done'];
$statusLabels = [
    'pending' => '申請未（検査申込未）',
    'arranged' => '役所手配済（時間未定）',
    'confirmed' => '日時確定（検査未）',
    'completed' => '検査済（指摘有・未完了）',
    'done' => '完了',
];

// タイムラインデータを作成（全ての添付ファイルとコメントを含む、batch_idでグループ化）
$rawTimeline = [];

// コメントを追加
foreach ($comments as $c) {
    $batchId = $c['batch_id'] ?? null;
    $key = $batchId ?: 'comment_' . $c['id'];
    $statusAtPost = $c['status_at_post'] ?? null;
    if ($batchId && isset($rawTimeline[$batchId])) {
        $rawTimeline[$batchId]['comment'] = $c['comment'];
    } else {
        $rawTimeline[$key] = [
            'batch_id' => $batchId,
            'context' => $c['context'] ?? 'general',
            'status_at_post' => $statusAtPost,
            'created_at' => $c['created_at'],
            'user_name' => $c['user_name'],
            'user_role' => $c['user_role'],
            'comment' => $c['comment'],
            'files' => [],
        ];
    }
}

// ファイルを追加
foreach ($attachments as $f) {
    $batchId = $f['batch_id'] ?? null;
    $key = $batchId ?: 'file_' . $f['id'];
    $statusAtPost = $f['status_at_post'] ?? null;
    if ($batchId && isset($rawTimeline[$batchId])) {
        $rawTimeline[$batchId]['files'][] = $f;
    } else {
        $rawTimeline[$key] = [
            'batch_id' => $batchId,
            'context' => $f['upload_context'] ?? 'general',
            'status_at_post' => $statusAtPost,
            'created_at' => $f['created_at'],
            'user_name' => $f['uploader_name'] ?? '-',
            'user_role' => $f['uploader_role'] ?? 'client',
            'comment' => null,
            'files' => [$f],
        ];
    }
}

// 配列に変換してソート
$timeline = array_values($rawTimeline);
usort($timeline, function($a, $b) {
    return strtotime($a['created_at']) - strtotime($b['created_at']);
});

// ステータスごとにグループ化
$timelineByStatus = [];
foreach ($timeline as $item) {
    $status = $item['status_at_post'] ?? 'unknown';
    if (!isset($timelineByStatus[$status])) {
        $timelineByStatus[$status] = [];
    }
    $timelineByStatus[$status][] = $item;
}

$notifyEmails = array_filter([
    $reservation['notification_email'] ?? null,
    $reservation['notification_email_2'] ?? null,
    $reservation['notification_email_3'] ?? null
]);

ob_start();
?>

<?php if (isset($errors) && !empty($errors)): ?>
<div class="rsv-alert rsv-alert-error">
    <ul style="margin: 0; padding-left: 1.5rem;">
        <?php foreach ($errors as $error): ?>
        <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<!-- ステータス更新フォーム -->
<div class="rsv-card">
    <div class="rsv-card-header">
        <h3 class="rsv-card-title">
            <span class="en">Update Status</span>
            ステータス更新
        </h3>
        <div class="rsv-card-actions">
            <span class="rsv-badge rsv-badge-lg rsv-badge-<?= $reservation['status'] ?>">
                <?= getStatusLabel($reservation['status']) ?>
            </span>
        </div>
    </div>

    <form method="POST" action="<?= $reservationUrl ?>/admin/reservations/<?= $reservation['id'] ?>/update">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">

        <div class="rsv-status-flow <?= $reservation['status'] === 'done' ? 'rsv-status-all-done' : '' ?>">
            <div class="rsv-status-step <?= $reservation['status'] === 'pending' ? 'active' : ($reservation['status'] !== 'pending' ? 'done' : '') ?>">
                <div class="rsv-status-icon pending">1</div>
                <div class="rsv-status-label" style="color: #a01f24;">申請未<br><small>（検査申込未）</small></div>
            </div>
            <div class="rsv-status-arrow">→</div>
            <div class="rsv-status-step <?= $reservation['status'] === 'arranged' ? 'active' : (in_array($reservation['status'], ['confirmed', 'completed', 'done']) ? 'done' : '') ?>">
                <div class="rsv-status-icon arranged">2</div>
                <div class="rsv-status-label" style="color: #d4a017;">役所手配済<br><small>（時間未定）</small></div>
            </div>
            <div class="rsv-status-arrow">→</div>
            <div class="rsv-status-step <?= $reservation['status'] === 'confirmed' ? 'active' : (in_array($reservation['status'], ['completed', 'done']) ? 'done' : '') ?>">
                <div class="rsv-status-icon confirmed">3</div>
                <div class="rsv-status-label" style="color: #2c5282;">日時確定<br><small>（検査未）</small></div>
            </div>
            <div class="rsv-status-arrow">→</div>
            <div class="rsv-status-step <?= $reservation['status'] === 'completed' ? 'active' : ($reservation['status'] === 'done' ? 'done' : '') ?>">
                <div class="rsv-status-icon completed">4</div>
                <div class="rsv-status-label" style="color: #a01f24;">検査済<br><small>（指摘有・未完了）</small></div>
            </div>
        </div>

        <div class="rsv-form-row rsv-mt-3">
            <div class="rsv-form-group">
                <label class="rsv-form-label" for="status">新しいステータス</label>
                <select id="status" name="status" class="rsv-form-select">
                    <option value="pending" <?= $reservation['status'] === 'pending' ? 'selected' : '' ?>>申請未（検査申込未）</option>
                    <option value="arranged" <?= $reservation['status'] === 'arranged' ? 'selected' : '' ?>>役所手配済（時間未定）</option>
                    <option value="confirmed" <?= $reservation['status'] === 'confirmed' ? 'selected' : '' ?>>日時確定（検査未）</option>
                    <option value="completed" <?= $reservation['status'] === 'completed' ? 'selected' : '' ?>>検査済（指摘有・未完了）</option>
                    <option value="done" <?= $reservation['status'] === 'done' ? 'selected' : '' ?>>完了</option>
                </select>
            </div>
        </div>

        <!-- 日時確定フィールド（confirmedステータス用） -->
        <div id="confirmed-fields" class="rsv-form-row" style="<?= $reservation['status'] === 'confirmed' ? '' : 'display: none;' ?>">
            <div class="rsv-form-group">
                <label class="rsv-form-label" for="confirmed_date">確定日</label>
                <input
                    type="date"
                    id="confirmed_date"
                    name="confirmed_date"
                    class="rsv-form-input"
                    value="<?= htmlspecialchars($reservation['confirmed_date'] ?? '') ?>"
                >
            </div>
            <div class="rsv-form-group">
                <label class="rsv-form-label" for="confirmed_time">確定時間</label>
                <select id="confirmed_time" name="confirmed_time" class="rsv-form-select">
                    <option value="">選択してください</option>
                    <?php
                    for ($h = 9; $h <= 17; $h++):
                        for ($m = 0; $m < 60; $m += 5):
                            if ($h == 17 && $m > 0) break;
                            $time = sprintf('%02d:%02d', $h, $m);
                    ?>
                    <option value="<?= $time ?>" <?= ($reservation['confirmed_time'] ?? '') === $time ? 'selected' : '' ?>><?= $time ?></option>
                    <?php endfor; endfor; ?>
                </select>
            </div>
        </div>

        <div class="rsv-btn-group">
            <button type="submit" class="rsv-btn rsv-btn-primary rsv-btn-arrow">
                Update
            </button>
        </div>
    </form>
</div>

<!-- 予約詳細 -->
<div class="rsv-card rsv-mt-3">
    <div class="rsv-card-header">
        <h3 class="rsv-card-title">
            <span class="en">Reservation #<?= $reservation['id'] ?></span>
            予約詳細
        </h3>
    </div>

    <!-- 申請者情報・通知先 -->
    <div class="rsv-detail-section">
        <h4 class="rsv-detail-section-title">
            <span class="en">Client Info</span>
            申請者情報
        </h4>
        <div class="rsv-detail-grid">
            <div class="rsv-detail-item">
                <div class="rsv-detail-label">工務店名</div>
                <div class="rsv-detail-value"><?= htmlspecialchars($reservation['company_name'] ?? '-') ?></div>
            </div>
            <div class="rsv-detail-item">
                <div class="rsv-detail-label">担当者名</div>
                <div class="rsv-detail-value"><?= htmlspecialchars($reservation['user_name'] ?? '-') ?></div>
            </div>
            <div class="rsv-detail-item">
                <div class="rsv-detail-label">申請日時</div>
                <div class="rsv-detail-value"><?= date('Y/m/d H:i', strtotime($reservation['created_at'])) ?></div>
            </div>
            <div class="rsv-detail-item">
                <div class="rsv-detail-label">登録者メール</div>
                <div class="rsv-detail-value"><?= htmlspecialchars($reservation['user_email'] ?? '-') ?></div>
            </div>
            <?php if (!empty($notifyEmails)): ?>
            <?php $i = 1; foreach ($notifyEmails as $email): ?>
            <div class="rsv-detail-item">
                <div class="rsv-detail-label">通知先<?= $i++ ?></div>
                <div class="rsv-detail-value"><?= htmlspecialchars($email) ?></div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- 物件情報 -->
    <div class="rsv-detail-section">
        <h4 class="rsv-detail-section-title">
            <span class="en">Property Info</span>
            物件情報
        </h4>
        <div class="rsv-detail-grid">
            <div class="rsv-detail-item">
                <div class="rsv-detail-label">検査種類</div>
                <div class="rsv-detail-value"><?= htmlspecialchars($reservation['inspection_type_name'] ?? '完了検査') ?></div>
            </div>
            <div class="rsv-detail-item rsv-detail-full">
                <div class="rsv-detail-label">物件名称</div>
                <div class="rsv-detail-value"><?= htmlspecialchars($reservation['property_name']) ?></div>
            </div>
            <div class="rsv-detail-item rsv-detail-full">
                <div class="rsv-detail-label">物件住所</div>
                <div class="rsv-detail-value"><?= htmlspecialchars($reservation['property_address']) ?></div>
            </div>
        </div>
    </div>

    <!-- 日程情報 -->
    <div class="rsv-detail-section">
        <h4 class="rsv-detail-section-title">
            <span class="en">Schedule</span>
            日程情報
        </h4>
        <div class="rsv-detail-grid">
            <div class="rsv-detail-item">
                <div class="rsv-detail-label">第1希望日</div>
                <div class="rsv-detail-value"><?= date('Y/m/d', strtotime($reservation['preferred_date_1'])) ?></div>
            </div>
            <div class="rsv-detail-item">
                <div class="rsv-detail-label">第2希望日</div>
                <div class="rsv-detail-value">
                    <?= $reservation['preferred_date_2'] ? date('Y/m/d', strtotime($reservation['preferred_date_2'])) : '-' ?>
                </div>
            </div>
            <div class="rsv-detail-item">
                <div class="rsv-detail-label">確定日</div>
                <div class="rsv-detail-value rsv-text-primary">
                    <?= $reservation['confirmed_date'] ? date('Y/m/d', strtotime($reservation['confirmed_date'])) : '未確定' ?>
                </div>
            </div>
            <div class="rsv-detail-item">
                <div class="rsv-detail-label">確定時間</div>
                <div class="rsv-detail-value rsv-text-primary">
                    <?= $reservation['confirmed_time'] ?? '未確定' ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($reservation['notes']): ?>
    <!-- 備考 -->
    <div class="rsv-detail-section">
        <h4 class="rsv-detail-section-title">
            <span class="en">Notes</span>
            備考
        </h4>
        <div class="rsv-detail-notes">
            <?= nl2br(htmlspecialchars($reservation['notes'])) ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- コミュニケーション履歴（タイムライン） -->
<div class="rsv-card rsv-mt-3">
    <div class="rsv-card-header">
        <h3 class="rsv-card-title">
            <span class="en">Activity</span>
            コミュニケーション履歴
        </h3>
    </div>

    <?php if (!empty($timeline)): ?>
    <div class="rsv-timeline-grouped">
        <?php foreach ($statusOrder as $status): ?>
        <?php if (isset($timelineByStatus[$status]) && !empty($timelineByStatus[$status])): ?>
        <div class="rsv-timeline-section">
            <div class="rsv-timeline-section-header rsv-timeline-section-<?= $status ?>">
                <span class="rsv-timeline-section-number"><?= array_search($status, $statusOrder) + 1 ?></span>
                <?= $statusLabels[$status] ?? $status ?>
            </div>
            <div class="rsv-timeline">
                <?php foreach ($timelineByStatus[$status] as $item): ?>
                <div class="rsv-timeline-item">
                    <div class="rsv-timeline-content">
                        <div class="rsv-timeline-header">
                            <span class="rsv-timeline-author">
                                <?= htmlspecialchars($item['user_name']) ?>
                                <?php if ($item['user_role'] === 'admin'): ?>
                                <span class="rsv-badge rsv-badge-pending">システム管理者</span>
                                <?php elseif ($item['user_role'] === 'company_admin'): ?>
                                <span class="rsv-badge rsv-badge-arranged">工務店管理者</span>
                                <?php else: ?>
                                <span class="rsv-badge rsv-badge-confirmed">工務店</span>
                                <?php endif; ?>
                            </span>
                            <span class="rsv-timeline-date"><?= date('Y/m/d H:i', strtotime($item['created_at'])) ?></span>
                        </div>
                        <div class="rsv-timeline-body">
                            <?php if (!empty($item['comment'])): ?>
                            <div class="rsv-timeline-comment"><?= nl2br(htmlspecialchars($item['comment'])) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($item['files'])): ?>
                            <?php foreach ($item['files'] as $file): ?>
                            <div class="rsv-timeline-file">
                                <span class="rsv-file-name"><?= htmlspecialchars($file['original_name']) ?></span>
                                <small>(<?= number_format($file['file_size'] / 1024, 1) ?> KB)</small>
                                <a href="<?= $reservationUrl ?>/uploads/<?= htmlspecialchars($file['stored_name']) ?>" target="_blank" class="rsv-btn rsv-btn-xs rsv-btn-outline">表示</a>
                                <a href="<?= $reservationUrl ?>/uploads/<?= htmlspecialchars($file['stored_name']) ?>" download="<?= htmlspecialchars($file['original_name']) ?>" class="rsv-btn rsv-btn-xs rsv-btn-primary">DL</a>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        <?php endforeach; ?>
        <?php // ステータス不明の項目があれば表示 ?>
        <?php if (isset($timelineByStatus['unknown']) && !empty($timelineByStatus['unknown'])): ?>
        <div class="rsv-timeline-section">
            <div class="rsv-timeline-section-header">その他</div>
            <div class="rsv-timeline">
                <?php foreach ($timelineByStatus['unknown'] as $item): ?>
                <div class="rsv-timeline-item">
                    <div class="rsv-timeline-content">
                        <div class="rsv-timeline-header">
                            <span class="rsv-timeline-author">
                                <?= htmlspecialchars($item['user_name']) ?>
                                <?php if ($item['user_role'] === 'admin'): ?>
                                <span class="rsv-badge rsv-badge-pending">システム管理者</span>
                                <?php elseif ($item['user_role'] === 'company_admin'): ?>
                                <span class="rsv-badge rsv-badge-arranged">工務店管理者</span>
                                <?php else: ?>
                                <span class="rsv-badge rsv-badge-confirmed">工務店</span>
                                <?php endif; ?>
                            </span>
                            <span class="rsv-timeline-date"><?= date('Y/m/d H:i', strtotime($item['created_at'])) ?></span>
                        </div>
                        <div class="rsv-timeline-body">
                            <?php if (!empty($item['comment'])): ?>
                            <div class="rsv-timeline-comment"><?= nl2br(htmlspecialchars($item['comment'])) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($item['files'])): ?>
                            <?php foreach ($item['files'] as $file): ?>
                            <div class="rsv-timeline-file">
                                <span class="rsv-file-name"><?= htmlspecialchars($file['original_name']) ?></span>
                                <small>(<?= number_format($file['file_size'] / 1024, 1) ?> KB)</small>
                                <a href="<?= $reservationUrl ?>/uploads/<?= htmlspecialchars($file['stored_name']) ?>" target="_blank" class="rsv-btn rsv-btn-xs rsv-btn-outline">表示</a>
                                <a href="<?= $reservationUrl ?>/uploads/<?= htmlspecialchars($file['stored_name']) ?>" download="<?= htmlspecialchars($file['original_name']) ?>" class="rsv-btn rsv-btn-xs rsv-btn-primary">DL</a>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <p style="color: #999; padding: 1rem;">まだやり取りはありません</p>
    <?php endif; ?>

    <!-- コメント・ファイル追加フォーム -->
    <div class="rsv-add-activity">
        <form id="activityForm" method="POST" action="<?= $reservationUrl ?>/admin/reservations/<?= $reservation['id'] ?>/activity" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
            <div class="rsv-form-group">
                <textarea name="comment" class="rsv-form-textarea" placeholder="コメントを入力..." rows="3"></textarea>
            </div>
            <div class="rsv-form-group">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                    <label class="rsv-btn rsv-btn-secondary" style="cursor: pointer; margin: 0;">
                        ファイルを追加
                        <input type="file" id="fileInput" accept=".pdf,.jpg,.jpeg,.png,.gif,.doc,.docx,.xls,.xlsx" style="display: none;">
                    </label>
                    <span class="rsv-form-hint" style="margin: 0;">PDF, 画像, Office文書（最大10MB/ファイル）</span>
                </div>
                <!-- ファイルリスト表示エリア -->
                <div id="fileList" style="margin-bottom: 10px;"></div>
                <!-- 実際に送信されるファイル入力（非表示） -->
                <input type="file" name="attachments[]" id="actualFileInput" multiple style="display: none;">
            </div>
            <div style="text-align: right;">
                <button type="submit" class="rsv-btn rsv-btn-primary">送信</button>
            </div>
        </form>
    </div>
</div>

<style>
.file-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 12px;
    background: #f5f5f5;
    border-radius: 4px;
    margin-bottom: 5px;
}
.file-item-name {
    flex: 1;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    margin-right: 10px;
}
.file-item-size {
    color: #888;
    font-size: 12px;
    margin-right: 10px;
}
.file-item-remove {
    background: #dc3545;
    color: white;
    border: none;
    border-radius: 4px;
    padding: 4px 8px;
    cursor: pointer;
    font-size: 12px;
}
.file-item-remove:hover {
    background: #c82333;
}
</style>

<script>
(function() {
    const fileInput = document.getElementById('fileInput');
    const fileList = document.getElementById('fileList');
    const actualFileInput = document.getElementById('actualFileInput');
    const form = document.getElementById('activityForm');

    let files = []; // 追加されたファイルを保持

    // ファイルサイズをフォーマット
    function formatFileSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    // ファイルリストを更新
    function updateFileList() {
        fileList.innerHTML = '';
        files.forEach((file, index) => {
            const item = document.createElement('div');
            item.className = 'file-item';
            item.innerHTML = `
                <span class="file-item-name">${file.name}</span>
                <span class="file-item-size">${formatFileSize(file.size)}</span>
                <button type="button" class="file-item-remove" data-index="${index}">削除</button>
            `;
            fileList.appendChild(item);
        });
    }

    // ファイル追加
    fileInput.addEventListener('change', function() {
        const newFile = this.files[0];
        if (!newFile) return;

        // サイズチェック
        if (newFile.size > 10 * 1024 * 1024) {
            alert('ファイルサイズは10MB以下にしてください');
            this.value = '';
            return;
        }

        // 同名ファイルチェック
        if (files.some(f => f.name === newFile.name)) {
            alert('同じ名前のファイルが既に追加されています');
            this.value = '';
            return;
        }

        files.push(newFile);
        updateFileList();
        this.value = ''; // 入力をリセット
    });

    // ファイル削除
    fileList.addEventListener('click', function(e) {
        if (e.target.classList.contains('file-item-remove')) {
            const index = parseInt(e.target.dataset.index);
            files.splice(index, 1);
            updateFileList();
        }
    });

    // フォーム送信時にファイルをセット
    form.addEventListener('submit', function(e) {
        if (files.length > 0) {
            const dataTransfer = new DataTransfer();
            files.forEach(file => dataTransfer.items.add(file));
            actualFileInput.files = dataTransfer.files;
        }
    });
})();
</script>

<!-- 削除 -->
<div class="rsv-card rsv-mt-3">
    <div class="rsv-card-header">
        <h3 class="rsv-card-title">
            <span class="en">Delete</span>
            予約削除
        </h3>
    </div>
    <div class="rsv-form-group">
        <p class="rsv-form-hint">この予約を完全に削除します。添付ファイルも削除されます。</p>
        <form method="POST" action="<?= $reservationUrl ?>/admin/reservations/<?= $reservation['id'] ?>/delete" onsubmit="return confirm('本当にこの予約を削除しますか？');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
            <button type="submit" class="rsv-btn rsv-btn-outline">
                Delete
            </button>
        </form>
    </div>
</div>

<!-- 戻るボタン -->
<div class="rsv-btn-group rsv-mt-3">
    <a href="<?= $reservationUrl ?>/admin/dashboard" class="rsv-btn rsv-btn-secondary">
        戻る
    </a>
</div>

<?php
$content = ob_get_clean();

$extraJs = '<script>
document.addEventListener("DOMContentLoaded", function() {
    var statusSelect = document.getElementById("status");
    var confirmedFields = document.getElementById("confirmed-fields");

    statusSelect.addEventListener("change", function() {
        if (this.value === "confirmed") {
            confirmedFields.style.display = "flex";
        } else {
            confirmedFields.style.display = "none";
        }
    });
});
</script>';

include __DIR__ . '/../layouts/main.php';
