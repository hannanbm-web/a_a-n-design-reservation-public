<?php
/**
 * 新規予約フォーム
 */

$pageTitle = '新規予約';
$pageEnTitle = 'New Reservation';
$bodyClass = 'reservation-create';

// URLパラメータから日付を取得
$prefilledDate = $_GET['date'] ?? $old['preferred_date_1'] ?? '';
// 日付のバリデーション（YYYY-MM-DD形式）
if ($prefilledDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $prefilledDate)) {
    $prefilledDate = '';
}

ob_start();
?>

<div class="rsv-card">
    <div class="rsv-card-header">
        <h3 class="rsv-card-title">
            <span class="en">Reservation Form</span>
            検査予約申請
        </h3>
    </div>

    <?php if (isset($errors) && !empty($errors)): ?>
    <div class="rsv-alert rsv-alert-error">
        <ul style="margin: 0; padding-left: 1.5rem;">
            <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <form method="POST" action="<?= $reservationUrl ?>/client/reservations" enctype="multipart/form-data" id="reservation-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">

        <!-- 担当者 -->
        <div class="rsv-form-group">
            <label class="rsv-form-label" for="contact_person">
                担当者
            </label>
            <input
                type="text"
                id="contact_person"
                name="contact_person"
                class="rsv-form-input"
                placeholder="<?= htmlspecialchars($user['name'] ?? '') ?>（空欄の場合はログインユーザー名）"
                value="<?= htmlspecialchars($old['contact_person'] ?? '') ?>"
            >
            <div class="rsv-form-hint">※ 空欄の場合はログインユーザー名（<?= htmlspecialchars($user['name'] ?? '') ?>）が設定されます</div>
        </div>

        <!-- 検査種類 -->
        <div class="rsv-form-group">
            <label class="rsv-form-label" for="inspection_type_id">
                検査種類
                <span class="required">必須</span>
            </label>
            <select id="inspection_type_id" name="inspection_type_id" class="rsv-form-select" required>
                <option value="">選択してください</option>
                <?php foreach ($inspectionTypes ?? [] as $type): ?>
                <option value="<?= $type['id'] ?>" <?= ($old['inspection_type_id'] ?? '') == $type['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($type['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- 瑕疵保険申込 -->
        <div class="rsv-form-group">
            <label class="rsv-form-label">
                瑕疵保険申込
            </label>
            <div class="rsv-radio-group">
                <label class="rsv-radio-label">
                    <input type="radio" name="warranty_insurance" value="yes" <?= ($old['warranty_insurance'] ?? '') === 'yes' ? 'checked' : '' ?> onchange="toggleWarrantyOptions()">
                    <span>有</span>
                </label>
                <label class="rsv-radio-label">
                    <input type="radio" name="warranty_insurance" value="no" <?= ($old['warranty_insurance'] ?? '') === 'no' ? 'checked' : '' ?> onchange="toggleWarrantyOptions()">
                    <span>無</span>
                </label>
            </div>

            <!-- 瑕疵保険詳細オプション（有を選択時に表示） -->
            <div id="warranty-options" class="rsv-warranty-options" style="display: none;">
                <div class="rsv-warranty-item">
                    <label class="rsv-radio-label">
                        <input type="radio" name="warranty_type" value="mamorisumahi" <?= ($old['warranty_type'] ?? '') === 'mamorisumahi' ? 'checked' : '' ?> onchange="toggleWarrantyDetail()">
                        <span>まもりすまい</span>
                    </label>
                    <span class="rsv-input-label">保険番号</span>
                    <input type="text" name="warranty_detail_mamorisumahi" class="rsv-form-input rsv-form-input-inline warranty-detail-input" value="<?= htmlspecialchars($old['warranty_detail_mamorisumahi'] ?? 'I') ?>">
                </div>
                <div class="rsv-warranty-item">
                    <label class="rsv-radio-label">
                        <input type="radio" name="warranty_type" value="jio" <?= ($old['warranty_type'] ?? '') === 'jio' ? 'checked' : '' ?> onchange="toggleWarrantyDetail()">
                        <span>JIO</span>
                    </label>
                    <span class="rsv-input-label">保険番号</span>
                    <input type="text" name="warranty_detail_jio" class="rsv-form-input rsv-form-input-inline warranty-detail-input" value="<?= htmlspecialchars($old['warranty_detail_jio'] ?? 'I') ?>">
                </div>
                <div class="rsv-warranty-item">
                    <label class="rsv-radio-label">
                        <input type="radio" name="warranty_type" value="other" <?= ($old['warranty_type'] ?? '') === 'other' ? 'checked' : '' ?> onchange="toggleWarrantyDetail()">
                        <span>その他</span>
                    </label>
                    <span class="rsv-input-label">保険者</span>
                    <input type="text" name="warranty_detail_1" class="rsv-form-input rsv-form-input-inline warranty-detail-input" value="<?= htmlspecialchars($old['warranty_detail_1'] ?? 'I') ?>">
                    <span class="rsv-input-label">保険番号</span>
                    <input type="text" name="warranty_detail_2" class="rsv-form-input rsv-form-input-inline warranty-detail-input" value="<?= htmlspecialchars($old['warranty_detail_2'] ?? 'I') ?>">
                </div>
                <div class="rsv-form-hint rsv-mt-1">※内容によってはお受けできない場合がございます。</div>
            </div>
        </div>

        <!-- 物件名 -->
        <div class="rsv-form-group">
            <label class="rsv-form-label" for="property_name">
                物件名称
                <span class="required">必須</span>
            </label>
            <input
                type="text"
                id="property_name"
                name="property_name"
                class="rsv-form-input"
                placeholder="例：〇〇市〇〇町〇〇様邸新築工事"
                value="<?= htmlspecialchars($old['property_name'] ?? '') ?>"
                required
            >
        </div>

        <!-- 希望日 -->
        <div class="rsv-form-row" style="margin-bottom: 0;">
            <div class="rsv-form-group" style="margin-bottom: 0;">
                <label class="rsv-form-label" for="preferred_date_1">
                    第1希望日
                    <span class="required">必須</span>
                </label>
                <input
                    type="date"
                    id="preferred_date_1"
                    name="preferred_date_1"
                    class="rsv-form-input"
                    value="<?= htmlspecialchars($prefilledDate) ?>"
                    min="<?= date('Y-m-d', strtotime('+7 days')) ?>"
                    required
                >
            </div>
            <div class="rsv-form-group" style="margin-bottom: 0;">
                <label class="rsv-form-label" for="preferred_date_2">
                    第2希望日
                </label>
                <input
                    type="date"
                    id="preferred_date_2"
                    name="preferred_date_2"
                    class="rsv-form-input"
                    value="<?= htmlspecialchars($old['preferred_date_2'] ?? '') ?>"
                    min="<?= date('Y-m-d', strtotime('+7 days')) ?>"
                >
            </div>
        </div>
        <div class="rsv-form-hint" style="margin-top: 0.5rem; margin-bottom: 3rem;">※希望に添えない場合があります。</div>

        <!-- 備考 -->
        <div class="rsv-form-group">
            <label class="rsv-form-label" for="notes">
                備考・連絡事項
            </label>
            <textarea
                id="notes"
                name="notes"
                class="rsv-form-textarea"
                placeholder="午前希望"
            ><?= htmlspecialchars($old['notes'] ?? '') ?></textarea>
        </div>

        <!-- 通知メール（3件まで） -->
        <div class="rsv-form-group">
            <label class="rsv-form-label">
                ステータス変更通知先メール
            </label>
            <div class="rsv-form-hint rsv-mb-2">※ ステータスが変更された際に通知が届きます（最大3件）</div>

            <!-- 通知先1 -->
            <div class="rsv-notify-row rsv-mb-2">
                <span class="rsv-notify-label">①</span>
                <select class="rsv-form-select rsv-notify-select" name="notify_select_1" onchange="handleNotifySelect(this, 1)">
                    <option value="">選択してください</option>
                    <?php if (!empty($companyMembers)): ?>
                    <optgroup label="組織メンバー">
                        <?php foreach ($companyMembers as $member): ?>
                        <option value="<?= htmlspecialchars($member['email']) ?>" <?= ($old['notification_email'] ?? $user['email'] ?? '') === $member['email'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($member['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endif; ?>
                    <option value="__custom__">自由入力</option>
                </select>
                <input
                    type="email"
                    id="notification_email"
                    name="notification_email"
                    class="rsv-form-input rsv-notify-input"
                    placeholder="メールアドレス"
                    value="<?= htmlspecialchars($old['notification_email'] ?? $user['email'] ?? '') ?>"
                >
            </div>

            <!-- 通知先2 -->
            <div class="rsv-notify-row rsv-mb-2">
                <span class="rsv-notify-label">②</span>
                <select class="rsv-form-select rsv-notify-select" name="notify_select_2" onchange="handleNotifySelect(this, 2)">
                    <option value="">選択してください</option>
                    <?php if (!empty($companyMembers)): ?>
                    <optgroup label="組織メンバー">
                        <?php foreach ($companyMembers as $member): ?>
                        <option value="<?= htmlspecialchars($member['email']) ?>" <?= ($old['notification_email_2'] ?? '') === $member['email'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($member['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endif; ?>
                    <option value="__custom__">自由入力</option>
                </select>
                <input
                    type="email"
                    id="notification_email_2"
                    name="notification_email_2"
                    class="rsv-form-input rsv-notify-input"
                    placeholder="メールアドレス"
                    value="<?= htmlspecialchars($old['notification_email_2'] ?? '') ?>"
                >
            </div>

            <!-- 通知先3 -->
            <div class="rsv-notify-row">
                <span class="rsv-notify-label">③</span>
                <select class="rsv-form-select rsv-notify-select" name="notify_select_3" onchange="handleNotifySelect(this, 3)">
                    <option value="">選択してください</option>
                    <?php if (!empty($companyMembers)): ?>
                    <optgroup label="組織メンバー">
                        <?php foreach ($companyMembers as $member): ?>
                        <option value="<?= htmlspecialchars($member['email']) ?>" <?= ($old['notification_email_3'] ?? '') === $member['email'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($member['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endif; ?>
                    <option value="__custom__">自由入力</option>
                </select>
                <input
                    type="email"
                    id="notification_email_3"
                    name="notification_email_3"
                    class="rsv-form-input rsv-notify-input"
                    placeholder="メールアドレス"
                    value="<?= htmlspecialchars($old['notification_email_3'] ?? '') ?>"
                >
            </div>
        </div>

        <!-- ファイルアップロード -->
        <div class="rsv-form-group">
            <label class="rsv-form-label">
                添付ファイル（検査資料等）
            </label>
            <div class="rsv-file-upload" id="file-drop-zone">
                <div class="rsv-file-upload-icon">📎</div>
                <div class="rsv-file-upload-text">
                    クリックしてファイルを選択<br>
                    <small>またはドラッグ＆ドロップ（PDF, 画像, Office文書）</small>
                </div>
                <input type="file" name="attachments[]" id="file-input" multiple accept=".pdf,.jpg,.jpeg,.png,.gif,.doc,.docx,.xls,.xlsx" style="display: none;">
            </div>
            <div class="rsv-file-list" id="file-list"></div>
            <div class="rsv-form-hint">
                ※ 最大10MBまで、複数ファイル添付可能
            </div>
        </div>

        <!-- 送信ボタン -->
        <div class="rsv-btn-group">
            <a href="<?= $reservationUrl ?>/client/dashboard" class="rsv-btn rsv-btn-outline">
                キャンセル
            </a>
            <button type="submit" id="submit-btn" class="rsv-btn rsv-btn-primary rsv-btn-lg rsv-btn-arrow">
                Submit
            </button>
        </div>
    </form>
</div>

<?php
$content = ob_get_clean();

$extraJs = <<<'JS'
<script>
// 瑕疵保険オプション表示切り替え
function toggleWarrantyOptions() {
    var warrantyYes = document.querySelector('input[name="warranty_insurance"][value="yes"]');
    var optionsDiv = document.getElementById('warranty-options');

    if (warrantyYes && warrantyYes.checked) {
        optionsDiv.style.display = 'block';
    } else {
        optionsDiv.style.display = 'none';
    }
}

// 通知先メール選択処理
function handleNotifySelect(selectEl, num) {
    var inputEl = document.getElementById(num === 1 ? 'notification_email' : 'notification_email_' + num);
    var value = selectEl.value;

    if (value === '__custom__') {
        // 自由入力: 入力欄を有効化してクリア
        inputEl.readOnly = false;
        inputEl.value = '';
        inputEl.focus();
    } else if (value === '') {
        // 未選択: 入力欄をクリア
        inputEl.readOnly = false;
        inputEl.value = '';
    } else {
        // メンバー選択: メールアドレスをセットして読み取り専用に
        inputEl.value = value;
        inputEl.readOnly = true;
    }
}

// 通知先メール初期化
function initNotifySelects() {
    for (var i = 1; i <= 3; i++) {
        var selectEl = document.querySelector('select[name="notify_select_' + i + '"]');
        var inputEl = document.getElementById(i === 1 ? 'notification_email' : 'notification_email_' + i);
        if (!selectEl || !inputEl) continue;

        var inputValue = inputEl.value;
        if (!inputValue) {
            selectEl.value = '';
            inputEl.readOnly = false;
        } else {
            // 入力値がドロップダウンにあるかチェック
            var found = false;
            for (var j = 0; j < selectEl.options.length; j++) {
                if (selectEl.options[j].value === inputValue) {
                    selectEl.value = inputValue;
                    inputEl.readOnly = true;
                    found = true;
                    break;
                }
            }
            if (!found) {
                // ドロップダウンにない = 自由入力
                selectEl.value = '__custom__';
                inputEl.readOnly = false;
            }
        }
    }
}

// ページ読み込み時にも実行
document.addEventListener('DOMContentLoaded', function() {
    toggleWarrantyOptions();
    initNotifySelects();

    // 二重送信防止
    var form = document.getElementById('reservation-form');
    var submitBtn = document.getElementById('submit-btn');
    var isSubmitting = false;

    if (form && submitBtn) {
        form.addEventListener('submit', function(e) {
            if (isSubmitting) {
                e.preventDefault();
                return false;
            }
            isSubmitting = true;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '送信中...';
            submitBtn.style.opacity = '0.6';
        });
    }

    // ファイルアップロード処理
    const dropZone = document.getElementById('file-drop-zone');
    const fileInput = document.getElementById('file-input');
    const fileList = document.getElementById('file-list');
    let selectedFiles = [];

    dropZone.addEventListener('click', function() { fileInput.click(); });

    dropZone.addEventListener('dragover', function(e) {
        e.preventDefault();
        dropZone.style.borderColor = '#a01f24';
    });

    dropZone.addEventListener('dragleave', function() {
        dropZone.style.borderColor = '#ccc';
    });

    dropZone.addEventListener('drop', function(e) {
        e.preventDefault();
        dropZone.style.borderColor = '#ccc';
        handleFiles(e.dataTransfer.files);
    });

    fileInput.addEventListener('change', function() {
        handleFiles(fileInput.files);
    });

    function handleFiles(files) {
        for (var i = 0; i < files.length; i++) {
            var file = files[i];
            if (file.size > 10 * 1024 * 1024) {
                alert(file.name + ' は10MBを超えています');
                continue;
            }
            selectedFiles.push(file);
        }
        updateFileInput();
        renderFileList();
    }

    function updateFileInput() {
        var dt = new DataTransfer();
        for (var i = 0; i < selectedFiles.length; i++) {
            dt.items.add(selectedFiles[i]);
        }
        fileInput.files = dt.files;
    }

    function renderFileList() {
        fileList.innerHTML = '';
        for (var i = 0; i < selectedFiles.length; i++) {
            (function(index) {
                var file = selectedFiles[index];
                var div = document.createElement('div');
                div.className = 'rsv-file-item';
                div.innerHTML = '<span class="rsv-file-item-name">' + file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)</span><span class="rsv-file-item-remove" data-index="' + index + '">✕</span>';
                fileList.appendChild(div);

                div.querySelector('.rsv-file-item-remove').addEventListener('click', function() {
                    selectedFiles.splice(index, 1);
                    updateFileInput();
                    renderFileList();
                });
            })(i);
        }
    }
});
</script>
JS;

include __DIR__ . '/../layouts/main.php';
