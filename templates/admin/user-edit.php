<?php
/**
 * ユーザー編集フォーム（管理者用）
 */

$pageTitle = 'ユーザー編集';
$pageEnTitle = 'Edit User';
$bodyClass = 'admin-user-edit';

ob_start();
?>

<div class="rsv-card">
    <div class="rsv-card-header">
        <h3 class="rsv-card-title">
            <span class="en">Edit User #<?= $editUser['id'] ?></span>
            ユーザー編集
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

    <form method="POST" action="<?= $reservationUrl ?>/admin/users/<?= $editUser['id'] ?>/update">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">

        <!-- 権限 -->
        <div class="rsv-form-group">
            <label class="rsv-form-label" for="role">
                権限
                <span class="required">必須</span>
            </label>
            <select id="role" name="role" class="rsv-form-select" required onchange="toggleCompanyField()">
                <option value="client" <?= ($old['role'] ?? $editUser['role']) === 'client' ? 'selected' : '' ?>>工務店（一般）</option>
                <option value="company_admin" <?= ($old['role'] ?? $editUser['role']) === 'company_admin' ? 'selected' : '' ?>>工務店（会社管理者）</option>
                <option value="admin" <?= ($old['role'] ?? $editUser['role']) === 'admin' ? 'selected' : '' ?>>システム管理者</option>
            </select>
            <div class="rsv-form-hint">※ 会社管理者は同じ会社のメンバーの予約を編集できます</div>
        </div>

        <!-- 会社グループ -->
        <div id="company-field">
            <div class="rsv-form-group">
                <label class="rsv-form-label" for="company_id">
                    会社グループ①
                </label>
                <select id="company_id" name="company_id" class="rsv-form-select">
                    <option value="">未所属</option>
                    <?php foreach ($companies ?? [] as $company): ?>
                    <option value="<?= $company['id'] ?>" <?= ($old['company_id'] ?? $editUser['company_id'] ?? '') == $company['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($company['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="rsv-form-group">
                <label class="rsv-form-label" for="company_id_2">
                    会社グループ②
                </label>
                <select id="company_id_2" name="company_id_2" class="rsv-form-select">
                    <option value="">未所属</option>
                    <?php foreach ($companies ?? [] as $company): ?>
                    <option value="<?= $company['id'] ?>" <?= ($old['company_id_2'] ?? $editUser['company_id_2'] ?? '') == $company['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($company['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="rsv-form-group">
                <label class="rsv-form-label" for="company_id_3">
                    会社グループ③
                </label>
                <select id="company_id_3" name="company_id_3" class="rsv-form-select">
                    <option value="">未所属</option>
                    <?php foreach ($companies ?? [] as $company): ?>
                    <option value="<?= $company['id'] ?>" <?= ($old['company_id_3'] ?? $editUser['company_id_3'] ?? '') == $company['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($company['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <div class="rsv-form-hint">※ 会社を選択すると、同じ会社のユーザー間でカレンダーを共有できます</div>
            </div>
        </div>

        <!-- 名前 -->
        <div class="rsv-form-group">
            <label class="rsv-form-label" for="name">
                名前
                <span class="required">必須</span>
            </label>
            <input
                type="text"
                id="name"
                name="name"
                class="rsv-form-input"
                placeholder="例：田中 太郎"
                value="<?= htmlspecialchars($old['name'] ?? $editUser['name']) ?>"
                required
            >
        </div>

        <!-- 電話番号 -->
        <div class="rsv-form-group">
            <label class="rsv-form-label" for="phone">
                電話番号
            </label>
            <input
                type="tel"
                id="phone"
                name="phone"
                class="rsv-form-input"
                placeholder="例：06-1234-5678"
                value="<?= htmlspecialchars($old['phone'] ?? $editUser['phone'] ?? '') ?>"
            >
        </div>

        <!-- メールアドレス -->
        <div class="rsv-form-group">
            <label class="rsv-form-label" for="email">
                メールアドレス
                <span class="required">必須</span>
            </label>
            <input
                type="email"
                id="email"
                name="email"
                class="rsv-form-input"
                placeholder="例：info@example.com"
                value="<?= htmlspecialchars($old['email'] ?? $editUser['email']) ?>"
                required
            >
        </div>

        <!-- パスワード -->
        <div class="rsv-form-row">
            <div class="rsv-form-group">
                <label class="rsv-form-label" for="password">
                    新しいパスワード
                </label>
                <div class="rsv-password-wrapper">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="rsv-form-input"
                        placeholder="変更する場合のみ入力（8文字以上）"
                        minlength="8"
                    >
                    <button type="button" class="rsv-password-toggle" data-target="password" aria-label="パスワードを表示">
                        <svg class="rsv-eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg class="rsv-eye-off-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                    </button>
                </div>
                <div class="rsv-form-hint">※ 空欄の場合は変更しません</div>
            </div>
            <div class="rsv-form-group">
                <label class="rsv-form-label" for="password_confirm">
                    パスワード（確認）
                </label>
                <div class="rsv-password-wrapper">
                    <input
                        type="password"
                        id="password_confirm"
                        name="password_confirm"
                        class="rsv-form-input"
                        placeholder="再入力"
                    >
                    <button type="button" class="rsv-password-toggle" data-target="password_confirm" aria-label="パスワードを表示">
                        <svg class="rsv-eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg class="rsv-eye-off-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <input type="hidden" name="is_active" value="1">

        <!-- 送信ボタン -->
        <div class="rsv-btn-group">
            <a href="<?= $reservationUrl ?>/admin/users" class="rsv-btn rsv-btn-outline">
                キャンセル
            </a>
            <button type="submit" class="rsv-btn rsv-btn-primary rsv-btn-arrow">
                Update
            </button>
        </div>
    </form>
</div>

<!-- 削除 -->
<div class="rsv-card rsv-mt-3">
    <div class="rsv-card-header">
        <h3 class="rsv-card-title">
            <span class="en">Delete</span>
            ユーザー削除
        </h3>
    </div>
    <div class="rsv-form-group">
        <p class="rsv-form-hint">このユーザーを完全に削除します。予約データは保持されます。</p>
        <form method="POST" action="<?= $reservationUrl ?>/admin/users/<?= $editUser['id'] ?>/delete" onsubmit="return confirm('本当にこのユーザーを削除しますか？');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
            <button type="submit" class="rsv-btn rsv-btn-outline">
                Delete
            </button>
        </form>
    </div>
</div>

<?php
$content = ob_get_clean();

$extraJs = '<script>
function toggleCompanyField() {
    var role = document.getElementById("role").value;
    var companyField = document.getElementById("company-field");
    if (role === "admin") {
        companyField.style.display = "none";
    } else {
        companyField.style.display = "block";
    }
}

document.addEventListener("DOMContentLoaded", function() {
    toggleCompanyField();

    var toggleButtons = document.querySelectorAll(".rsv-password-toggle");
    toggleButtons.forEach(function(btn) {
        btn.addEventListener("click", function() {
            var targetId = this.getAttribute("data-target");
            var input = document.getElementById(targetId);
            var eyeIcon = this.querySelector(".rsv-eye-icon");
            var eyeOffIcon = this.querySelector(".rsv-eye-off-icon");

            if (input.type === "password") {
                input.type = "text";
                eyeIcon.style.display = "none";
                eyeOffIcon.style.display = "block";
            } else {
                input.type = "password";
                eyeIcon.style.display = "block";
                eyeOffIcon.style.display = "none";
            }
        });
    });
});
</script>';

include __DIR__ . '/../layouts/main.php';
