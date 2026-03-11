<?php
/**
 * 予約一覧（工務店用）
 */

$pageTitle = '予約一覧';
$pageEnTitle = 'Reservations';
$bodyClass = 'client-reservations';

// ヘルパー関数
if (!function_exists('getStatusLabel')) {
    function getStatusLabel($status) {
        $labels = [
            'pending' => '申請中',
            'arranged' => '役所手配済',
            'confirmed' => '日時確定',
            'completed' => '完了',
        ];
        return $labels[$status] ?? $status;
    }
}

ob_start();
?>

<div class="rsv-card">
    <div class="rsv-card-header">
        <h3 class="rsv-card-title">
            <span class="en">All Reservations</span>
            予約一覧
        </h3>
        <div class="rsv-card-actions">
            <a href="<?= $reservationUrl ?>/client/reservations/create" class="rsv-btn rsv-btn-primary">
                新規予約
            </a>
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
    <div class="rsv-table-responsive">
        <table class="rsv-table">
            <thead>
                <tr>
                    <th>ステータス</th>
                    <th>物件名</th>
                    <th>検査種類</th>
                    <th>希望日</th>
                    <th>確定日時</th>
                    <th>申請日</th>
                    <?php if ($user['role'] === 'admin'): ?>
                    <th>操作</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $reservation): ?>
                <tr>
                    <td>
                        <span class="rsv-badge rsv-badge-<?= $reservation['status'] ?>">
                            <?= getStatusLabel($reservation['status']) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($reservation['property_name']) ?></td>
                    <td><?= htmlspecialchars($reservation['inspection_type_name'] ?? '完了検査') ?></td>
                    <td><?= date('Y/m/d', strtotime($reservation['preferred_date_1'])) ?></td>
                    <td>
                        <?php if ($reservation['confirmed_date']): ?>
                            <?= date('Y/m/d', strtotime($reservation['confirmed_date'])) ?>
                            <?= $reservation['confirmed_time'] ?>
                        <?php else: ?>
                            <span style="color: #999;">未確定</span>
                        <?php endif; ?>
                    </td>
                    <td><?= date('Y/m/d', strtotime($reservation['created_at'])) ?></td>
                    <?php if ($user['role'] === 'admin'): ?>
                    <td>
                        <a href="<?= $reservationUrl ?>/admin/reservations/<?= $reservation['id'] ?>" class="rsv-btn rsv-btn-sm rsv-btn-outline">
                            詳細
                        </a>
                    </td>
                    <?php endif; ?>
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
