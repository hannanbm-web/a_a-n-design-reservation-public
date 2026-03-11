<?php
/**
 * ログインページテンプレート
 */

$pageTitle = 'ログイン';
$pageEnTitle = 'Login';
$bodyClass = 'login-page';

ob_start();
?>

<div class="rsv-login-container">
    <div class="rsv-login-card">
        <div class="rsv-login-title">
            <span class="en">Reservation System</span>
            <span class="jp">検査予約システム</span>
        </div>

        <?php if (isset($error) && $error): ?>
        <div class="rsv-alert rsv-alert-error">
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <?php if (isset($message) && $message): ?>
        <div class="rsv-alert rsv-alert-success">
            <?= htmlspecialchars($message) ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="<?= $reservationUrl ?>/login">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">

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
                    placeholder="example@company.co.jp"
                    value="<?= htmlspecialchars($email ?? '') ?>"
                    required
                >
            </div>

            <div class="rsv-form-group">
                <label class="rsv-form-label" for="password">
                    パスワード
                    <span class="required">必須</span>
                </label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="rsv-form-input"
                    placeholder="パスワードを入力"
                    required
                >
            </div>

            <div class="rsv-btn-group">
                <button type="submit" class="rsv-btn rsv-btn-primary rsv-btn-block rsv-btn-lg rsv-btn-arrow">
                    Login
                </button>
            </div>
        </form>

        <div class="rsv-text-center rsv-mt-3">
            <p style="font-size: 1.2rem; color: #999;">
                ※ ログイン情報はシステム管理者から発行されます<br>
                登録がお済みでない方は担当者へご連絡ください。
            </p>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();

// レイアウト読み込み
include __DIR__ . '/../layouts/main.php';
