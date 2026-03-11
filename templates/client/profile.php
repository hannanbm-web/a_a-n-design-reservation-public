<?php
/**
 * クライアント プロフィール編集
 */

$pageTitle = 'プロフィール編集';
$pageEnTitle = 'Profile';
$bodyClass = 'client-profile';

ob_start();
?>

<div class="rsv-card">
    <div class="rsv-card-header">
        <h3 class="rsv-card-title">
            <span class="en">Profile Settings</span>
            アカウント情報編集
        </h3>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="rsv-alert rsv-alert-error">
        <ul style="margin: 0; padding-left: 1.5rem;">
            <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <form method="POST" action="<?= $reservationUrl ?>/client/profile/update">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">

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
                value="<?= htmlspecialchars($old['name'] ?? $profileUser['name'] ?? '') ?>"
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
                placeholder="例：090-1234-5678"
                value="<?= htmlspecialchars($old['phone'] ?? $profileUser['phone'] ?? '') ?>"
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
                value="<?= htmlspecialchars($old['email'] ?? $profileUser['email'] ?? '') ?>"
                required
            >
        </div>

        <hr style="margin: 3rem 0; border: none; border-top: 1px solid #e2e8f0;">

        <h4 style="font-family: var(--rsv-font-mincho); font-size: 1.6rem; margin-bottom: 2rem;">
            <span style="font-family: var(--rsv-font-garamond); color: var(--rsv-brand-red); font-size: 1.2rem; margin-right: 1rem;">Password</span>
            パスワード変更
        </h4>
        <p class="rsv-form-hint" style="margin-bottom: 2rem;">※ 変更する場合のみ入力してください</p>

        <!-- 新しいパスワード -->
        <div class="rsv-form-group">
            <label class="rsv-form-label" for="password">
                新しいパスワード
            </label>
            <input
                type="password"
                id="password"
                name="password"
                class="rsv-form-input"
                placeholder="8文字以上"
            >
        </div>

        <!-- パスワード確認 -->
        <div class="rsv-form-group">
            <label class="rsv-form-label" for="password_confirm">
                新しいパスワード（確認）
            </label>
            <input
                type="password"
                id="password_confirm"
                name="password_confirm"
                class="rsv-form-input"
            >
        </div>

        <!-- 送信ボタン -->
        <div class="rsv-btn-group">
            <a href="<?= $reservationUrl ?>/client/dashboard" class="rsv-btn rsv-btn-outline">
                キャンセル
            </a>
            <button type="submit" class="rsv-btn rsv-btn-primary rsv-btn-lg">
                保存する
            </button>
        </div>
    </form>
</div>

<?php
$content = ob_get_clean();

include __DIR__ . '/../layouts/main.php';
