<?php
/**
 * 管理者 会社作成/編集フォーム
 */

$isEdit = isset($editCompany) && $editCompany;
$pageTitle = $isEdit ? '会社編集' : '会社作成';
$pageEnTitle = $isEdit ? 'Edit Company' : 'New Company';
$bodyClass = 'admin-company-form';

ob_start();
?>

<div class="rsv-card">
    <div class="rsv-card-header">
        <h3 class="rsv-card-title">
            <span class="en"><?= $pageEnTitle ?></span>
            <?= $pageTitle ?>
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

    <form method="POST" action="<?= $isEdit ? "{$reservationUrl}/admin/companies/{$editCompany['id']}/update" : "{$reservationUrl}/admin/companies" ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">

        <div class="rsv-form-group">
            <label class="rsv-form-label" for="name">
                会社名
                <span class="required">必須</span>
            </label>
            <input
                type="text"
                id="name"
                name="name"
                class="rsv-form-input"
                value="<?= htmlspecialchars($old['name'] ?? $editCompany['name'] ?? '') ?>"
                placeholder="例：株式会社サンプル工務店"
                required
            >
        </div>

        <?php if ($isEdit && !empty($companyUsers)): ?>
        <div class="rsv-form-group">
            <label class="rsv-form-label">所属ユーザー</label>
            <div class="rsv-user-list">
                <?php foreach ($companyUsers as $u): ?>
                <div class="rsv-user-item">
                    <span class="rsv-user-name"><?= htmlspecialchars($u['name']) ?></span>
                    <span class="rsv-user-email"><?= htmlspecialchars($u['email']) ?></span>
                    <span class="rsv-badge <?= $u['role'] === 'company_admin' ? 'rsv-badge-warning' : 'rsv-badge-default' ?>">
                        <?= $u['role'] === 'company_admin' ? '会社管理者' : 'クライアント' ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="rsv-btn-group">
            <a href="<?= $reservationUrl ?>/admin/companies" class="rsv-btn rsv-btn-outline">キャンセル</a>
            <button type="submit" class="rsv-btn rsv-btn-primary rsv-btn-lg">
                <?= $isEdit ? '更新する' : '作成する' ?>
            </button>
        </div>
    </form>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/main.php';
