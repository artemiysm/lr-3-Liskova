<?php
require_once 'includes/auth.php';
checkAuth();

$db = Database::getInstance()->getConnection();
$user_id = $_SESSION['user_id'];

// Получение заявок пользователя
$stmt = $db->prepare("
    SELECT a.*, c.name as course_name 
    FROM applications a 
    LEFT JOIN courses c ON a.course_id = c.id 
    WHERE a.user_id = ? 
    ORDER BY a.created_at DESC
");
$stmt->execute([$user_id]);
$applications = $stmt->fetchAll();

// Получение отзывов
$stmt = $db->prepare("
    SELECT r.*, a.course_name 
    FROM reviews r 
    JOIN applications a ON r.application_id = a.id 
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$user_id]);
$reviews = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h2><i class="bi bi-file-earmark-text me-2"></i>Мои заявки</h2>
    </div>
</div>

<?php if (empty($applications)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-2"></i>У вас пока нет заявок. 
        <a href="create-application.php" class="alert-link">Создать первую заявку</a>
    </div>
<?php else: ?>
    <div class="row">
        <div class="col-12">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th>ID</th>
                            <th>Курс</th>
                            <th>Дата начала</th>
                            <th>Способ оплаты</th>
                            <th>Статус</th>
                            <th>Комментарий</th>
                            <th>Дата создания</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): 
                            // 🔹 Полный справочник статусов (все 5 значений)
                            $statusClass = [
                                'new' => 'warning',
                                'in_progress' => 'primary',
                                'completed' => 'success',
                                'cancelled' => 'secondary',
                                'rejected' => 'danger'
                            ];
                            $statusText = [
                                'new' => 'Новая',
                                'in_progress' => 'Идет обучение',
                                'completed' => 'Обучение завершено',
                                'cancelled' => 'Отменена',
                                'rejected' => 'Отклонена'
                            ];
                            $statusIcon = [
                                'new' => 'bi-clock',
                                'in_progress' => 'bi-play-circle',
                                'completed' => 'bi-check-circle',
                                'cancelled' => 'bi-x-circle',
                                'rejected' => 'bi-exclamation-triangle'
                            ];
                            
                            // 🔹 Безопасное получение данных о статусе
                            $status = $app['status'];
                            $class = $statusClass[$status] ?? 'secondary';
                            $text = $statusText[$status] ?? 'Неизвестно';
                            $icon = $statusIcon[$status] ?? 'bi-question-circle';
                        ?>
                            <tr>
                                <td><strong>#<?= $app['id'] ?></strong></td>
                                <td><?= htmlspecialchars($app['course_name']) ?></td>
                                <td><?= date('d.m.Y', strtotime($app['start_date'])) ?></td>
                                <td>
                                    <?php if ($app['payment_method'] === 'cash'): ?>
                                        <span class="badge bg-success"><i class="bi bi-cash me-1"></i>Наличными</span>
                                    <?php else: ?>
                                        <span class="badge bg-info"><i class="bi bi-phone me-1"></i>Перевод</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $class ?>">
                                        <i class="bi <?= $icon ?> me-1"></i>
                                        <?= $text ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($app['admin_comment'])): ?>
                                        <small class="text-muted" data-bs-toggle="tooltip" 
                                               title="<?= htmlspecialchars($app['admin_comment']) ?>">
                                            <?= htmlspecialchars(mb_strimwidth($app['admin_comment'], 0, 25, '...')) ?>
                                        </small>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small><?= date('d.m.Y', strtotime($app['created_at'])) ?></small><br>
                                    <small class="text-muted"><?= date('H:i', strtotime($app['created_at'])) ?></small>
                                </td>
                                <td>
                                    <?php if ($app['status'] === 'completed'): ?>
                                        <?php
                                        // Проверяем, есть ли уже отзыв на эту заявку
                                        $hasReview = false;
                                        foreach ($reviews as $review) {
                                            if ($review['application_id'] == $app['id']) {
                                                $hasReview = true;
                                                break;
                                            }
                                        }
                                        ?>
                                        <?php if (!$hasReview): ?>
                                            <a href="leave-review.php?id=<?= $app['id'] ?>" 
                                               class="btn btn-sm btn-success">
                                                <i class="bi bi-star me-1"></i>Отзыв
                                            </a>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">
                                                <i class="bi bi-check me-1"></i>Оставлен
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <small class="text-muted">После завершения</small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Блок отзывов -->
<?php if (!empty($reviews)): ?>
    <div class="row mt-5">
        <div class="col-12">
            <h3><i class="bi bi-chat-square-text me-2"></i>Мои отзывы</h3>
            <div class="row">
                <?php foreach ($reviews as $review): ?>
                    <div class="col-md-6 mb-3">
                        <div class="card h-100 shadow-sm">
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($review['course_name']) ?></h5>
                                <div class="mb-2">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="bi bi-star<?= $i <= $review['rating'] ? '-fill text-warning' : ' text-muted' ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <p class="card-text"><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
                                <small class="text-muted">
                                    <i class="bi bi-calendar me-1"></i>
                                    <?= date('d.m.Y', strtotime($review['created_at'])) ?>
                                </small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Инициализация tooltip для комментариев -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>