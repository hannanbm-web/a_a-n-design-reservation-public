<?php
/**
 * ユーザー管理画面（管理者用）
 */

$pageTitle = 'ユーザー管理';
$pageEnTitle = 'User Management';
$bodyClass = 'admin-users';

ob_start();
?>

<div class="rsv-card">
    <div class="rsv-card-header">
        <h3 class="rsv-card-title">
            <span class="en">Users</span>
            ユーザー一覧
        </h3>
        <div class="rsv-card-actions">
            <a href="<?= $reservationUrl ?>/admin/users/create" class="rsv-btn rsv-btn-primary">
                新規追加
            </a>
        </div>
    </div>

    <?php if (empty($users)): ?>
    <div class="rsv-text-center" style="padding: 3rem;">
        <p style="color: #999;">ユーザーはまだ登録されていません</p>
    </div>
    <?php else: ?>
    <div class="rsv-table-responsive">
        <table class="rsv-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>権限</th>
                    <th>名前</th>
                    <th>会社グループ</th>
                    <th>メールアドレス</th>
                    <th>状態</th>
                    <th>最終ログイン</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td>
                        <?php if ($u['role'] === 'admin'): ?>
                        <span class="rsv-badge rsv-badge-pending">システム管理者</span>
                        <?php elseif ($u['role'] === 'company_admin'): ?>
                        <span class="rsv-badge rsv-badge-arranged">会社管理者</span>
                        <?php else: ?>
                        <span class="rsv-badge rsv-badge-confirmed">工務店</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($u['name']) ?></td>
                    <td>
                        <?php
                        $companyNames = array_filter([
                            $u['company_name_1'] ?? null,
                            $u['company_name_2'] ?? null,
                            $u['company_name_3'] ?? null
                        ]);
                        echo !empty($companyNames) ? htmlspecialchars(implode(', ', $companyNames)) : '-';
                        ?>
                    </td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td>
                        <?php if ($u['is_active']): ?>
                        <span style="color: #22c55e;">有効</span>
                        <?php else: ?>
                        <span style="color: #999;">無効</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= $u['last_login_at'] ? date('Y/m/d H:i', strtotime($u['last_login_at'])) : '-' ?>
                    </td>
                    <td>
                        <a href="<?= $reservationUrl ?>/admin/users/<?= $u['id'] ?>/edit" class="rsv-btn rsv-btn-sm rsv-btn-outline">
                            編集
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

include __DIR__ . '/../layouts/main.php';
