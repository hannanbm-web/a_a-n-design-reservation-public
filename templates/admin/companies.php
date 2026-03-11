<?php
/**
 * 管理者 会社一覧
 */

$pageTitle = '会社管理';
$pageEnTitle = 'Companies';
$bodyClass = 'admin-companies';

ob_start();
?>

<div class="rsv-card">
    <div class="rsv-card-header">
        <h3 class="rsv-card-title">
            <span class="en">Company Management</span>
            会社一覧
        </h3>
        <a href="<?= $reservationUrl ?>/admin/companies/create" class="rsv-btn rsv-btn-primary rsv-btn-sm">
            新規作成
        </a>
    </div>

    <div class="rsv-table-wrapper">
        <table class="rsv-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>会社名</th>
                    <th>作成日</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($companies)): ?>
                <tr>
                    <td colspan="4" class="rsv-table-empty">会社が登録されていません</td>
                </tr>
                <?php else: ?>
                <?php foreach ($companies as $company): ?>
                <tr>
                    <td><?= $company['id'] ?></td>
                    <td><?= htmlspecialchars($company['name']) ?></td>
                    <td><?= date('Y/m/d', strtotime($company['created_at'])) ?></td>
                    <td>
                        <div class="rsv-btn-group-inline">
                            <a href="<?= $reservationUrl ?>/admin/companies/<?= $company['id'] ?>/edit" class="rsv-btn rsv-btn-outline rsv-btn-xs">編集</a>
                            <form method="POST" action="<?= $reservationUrl ?>/admin/companies/<?= $company['id'] ?>/delete" style="display:inline;" onsubmit="return confirm('この会社を削除しますか？\n※ 所属ユーザーは会社未所属になります');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <button type="submit" class="rsv-btn rsv-btn-danger rsv-btn-xs">削除</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/main.php';
