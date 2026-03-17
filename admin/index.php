<?php
require_once '../includes/auth.php';
checkAdmin();

$db = Database::getInstance()->getConnection();

// 🔹 Обработка выхода из системы
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ../login.php');
    exit;
}

// 🔹 Обработка добавления новой заявки (ручное создание админом)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_application') {
    $user_id = $_POST['user_id'] ?? 0;
    $course_id = $_POST['course_id'] ?? '';
    $course_name = $_POST['course_name'] ?? '';
    $start_date = trim($_POST['start_date'] ?? '');
    $payment_method = $_POST['payment_method'] ?? '';
    $status = $_POST['status'] ?? 'new';
    
    if ($user_id && $course_id && $start_date && $payment_method) {
        $formatted_date = formatDate($start_date);
        if ($formatted_date) {
            try {
                $stmt = $db->prepare("
                    INSERT INTO applications (user_id, course_id, course_name, start_date, payment_method, status, admin_comment) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$user_id, $course_id, $course_name, $formatted_date, $payment_method, $status, 'Создано администратором']);
                $_SESSION['success'] = 'Заявка успешно создана!';
            } catch (Exception $e) {
                $_SESSION['error'] = 'Ошибка: ' . $e->getMessage();
            }
        } else {
            $_SESSION['error'] = 'Неверный формат даты';
        }
    } else {
        $_SESSION['error'] = 'Заполните все обязательные поля';
    }
    header('Location: index.php');
    exit;
}

// 🔹 Обработка удаления заявки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_application') {
    $app_id = $_POST['application_id'] ?? 0;
    if ($app_id) {
        try {
            $stmt = $db->prepare("DELETE FROM applications WHERE id = ?");
            $stmt->execute([$app_id]);
            $_SESSION['success'] = 'Заявка #' . $app_id . ' удалена';
        } catch (Exception $e) {
            $_SESSION['error'] = 'Ошибка при удалении: ' . $e->getMessage();
        }
    }
    header('Location: index.php');
    exit;
}

// Параметры пагинации и фильтрации
$page = $_GET['page'] ?? 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

$filter_status = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

// Построение WHERE clause
$where = [];
$params = [];

if ($filter_status) {
    $where[] = "a.status = ?";
    $params[] = $filter_status;
}

if ($search) {
    $where[] = "(a.course_name LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Обработка изменения статуса (POST запрос)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_status') {
    $app_id = $_POST['application_id'] ?? 0;
    $new_status = $_POST['status'] ?? '';
    $admin_comment = trim($_POST['admin_comment'] ?? '');
    
    if (in_array($new_status, ['new', 'in_progress', 'completed', 'cancelled', 'rejected'])) {
        try {
            $db->beginTransaction();
            
            // Получаем старый статус
            $stmt = $db->prepare("SELECT status FROM applications WHERE id = ?");
            $stmt->execute([$app_id]);
            $old_status = $stmt->fetchColumn();
            
            // Обновляем статус и комментарий
            $update_stmt = $db->prepare("
                UPDATE applications 
                SET status = ?, admin_comment = ?, status_changed_at = NOW() 
                WHERE id = ?
            ");
            $update_stmt->execute([$new_status, $admin_comment, $app_id]);
            
            // Записываем в историю изменений
            try {
                $history_stmt = $db->prepare("
                    INSERT INTO application_status_history 
                    (application_id, old_status, new_status, changed_by, comment) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $history_stmt->execute([$app_id, $old_status, $new_status, $_SESSION['user_id'] ?? null, $admin_comment]);
            } catch (Exception $e) {
                error_log("History table error: " . $e->getMessage());
            }
            
            $db->commit();
            $_SESSION['success'] = 'Статус заявки #' . $app_id . ' изменён на "' . getStatusInfo($new_status)['label'] . '"';
        } catch (Exception $e) {
            $db->rollBack();
            $_SESSION['error'] = 'Ошибка: ' . $e->getMessage();
        }
        
        header('Location: index.php' . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : ''));
        exit;
    }
}

// Получение общего количества заявок
$count_stmt = $db->prepare("
    SELECT COUNT(*) as total 
    FROM applications a 
    JOIN users u ON a.user_id = u.id 
    $where_sql
");
$count_stmt->execute($params);
$total = $count_stmt->fetch()['total'];
$total_pages = ceil($total / $per_page);

// Получение заявок
$stmt = $db->prepare("
    SELECT a.*, u.full_name as user_name, u.email as user_email, u.phone as user_phone,
           c.name as course_full_name
    FROM applications a 
    JOIN users u ON a.user_id = u.id 
    LEFT JOIN courses c ON a.course_id = c.id 
    $where_sql
    ORDER BY a.created_at DESC
    LIMIT " . (int)$per_page . " OFFSET " . (int)$offset
);
$stmt->execute($params);
$applications = $stmt->fetchAll();

// 🔹 Получение списков для формы добавления
$users = $db->query("SELECT id, full_name, email FROM users WHERE role = 'user' ORDER BY full_name")->fetchAll();
$courses = $db->query("SELECT id, name FROM courses ORDER BY name")->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <h2><i class="bi bi-gear me-2"></i>Панель администратора</h2>
        <div class="d-flex gap-2">
            <!-- 🔹 Кнопка добавления заявки -->
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addApplicationModal">
                <i class="bi bi-plus-circle me-2"></i>Добавить заявку
            </button>
            <!-- 🔹 Кнопка выхода -->
            <a href="?logout=1" class="btn btn-outline-danger" onclick="return confirm('Вы действительно хотите выйти?')">
                <i class="bi bi-box-arrow-right me-2"></i>Выйти
            </a>
        </div>
    </div>
</div>

<!-- Уведомления -->
<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($_SESSION['success']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($_SESSION['error']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<!-- Фильтры и поиск -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Фильтр по статусу</label>
                <select name="status" class="form-select">
                    <option value="">Все статусы</option>
                    <option value="new" <?= $filter_status === 'new' ? 'selected' : '' ?>>Новая</option>
                    <option value="in_progress" <?= $filter_status === 'in_progress' ? 'selected' : '' ?>>Идет обучение</option>
                    <option value="completed" <?= $filter_status === 'completed' ? 'selected' : '' ?>>Обучение завершено</option>
                    <option value="cancelled" <?= $filter_status === 'cancelled' ? 'selected' : '' ?>>Отменена</option>
                    <option value="rejected" <?= $filter_status === 'rejected' ? 'selected' : '' ?>>Отклонена</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Поиск</label>
                <input type="text" name="search" class="form-control" 
                       placeholder="Поиск по курсу, имени или email" 
                       value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search me-2"></i>Применить
                </button>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle me-2"></i>Сбросить
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Статистика -->
<div class="row mb-4">
    <div class="col-md-2">
        <div class="card bg-warning text-white h-100">
            <div class="card-body text-center">
                <i class="bi bi-clock" style="font-size: 2rem;"></i>
                <?php $stmt = $db->query("SELECT COUNT(*) as count FROM applications WHERE status = 'new'"); ?>
                <h5 class="card-title mt-2">Новые</h5>
                <h2><?= $stmt->fetch()['count'] ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card bg-primary text-white h-100">
            <div class="card-body text-center">
                <i class="bi bi-play-circle" style="font-size: 2rem;"></i>
                <?php $stmt = $db->query("SELECT COUNT(*) as count FROM applications WHERE status = 'in_progress'"); ?>
                <h5 class="card-title mt-2">В обучении</h5>
                <h2><?= $stmt->fetch()['count'] ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card bg-success text-white h-100">
            <div class="card-body text-center">
                <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                <?php $stmt = $db->query("SELECT COUNT(*) as count FROM applications WHERE status = 'completed'"); ?>
                <h5 class="card-title mt-2">Завершено</h5>
                <h2><?= $stmt->fetch()['count'] ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card bg-secondary text-white h-100">
            <div class="card-body text-center">
                <i class="bi bi-x-circle" style="font-size: 2rem;"></i>
                <?php $stmt = $db->query("SELECT COUNT(*) as count FROM applications WHERE status = 'cancelled'"); ?>
                <h5 class="card-title mt-2">Отменено</h5>
                <h2><?= $stmt->fetch()['count'] ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card bg-danger text-white h-100">
            <div class="card-body text-center">
                <i class="bi bi-exclamation-triangle" style="font-size: 2rem;"></i>
                <?php $stmt = $db->query("SELECT COUNT(*) as count FROM applications WHERE status = 'rejected'"); ?>
                <h5 class="card-title mt-2">Отклонено</h5>
                <h2><?= $stmt->fetch()['count'] ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card bg-info text-white h-100">
            <div class="card-body text-center">
                <i class="bi bi-folder" style="font-size: 2rem;"></i>
                <?php $stmt = $db->query("SELECT COUNT(*) as count FROM applications"); ?>
                <h5 class="card-title mt-2">Всего</h5>
                <h2><?= $stmt->fetch()['count'] ?></h2>
            </div>
        </div>
    </div>
</div>

<!-- Таблица заявок -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-list-task me-2"></i>Заявки на обучение</h5>
        <span class="badge bg-light text-dark">Показано <?= count($applications) ?> из <?= $total ?></span>
    </div>
    <div class="card-body">
        <?php if (empty($applications)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>Заявки не найдены
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Пользователь</th>
                            <th>Курс</th>
                            <th>Дата начала</th>
                            <th>Оплата</th>
                            <th>Статус</th>
                            <th>Комментарий</th>
                            <th>Дата создания</th>
                            <th class="text-center">Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): 
                            $statusInfo = getStatusInfo($app['status']);
                        ?>
                            <tr>
                                <td><strong>#<?= $app['id'] ?></strong></td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <strong><?= htmlspecialchars($app['user_name']) ?></strong>
                                        <small class="text-muted"><?= htmlspecialchars($app['user_email']) ?></small>
                                    </div>
                                </td>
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
                                    <span class="badge bg-<?= $statusInfo['class'] ?>">
                                        <i class="bi <?= $statusInfo['icon'] ?> me-1"></i>
                                        <?= $statusInfo['label'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($app['admin_comment'])): ?>
                                        <small class="text-muted" data-bs-toggle="tooltip" title="<?= htmlspecialchars($app['admin_comment']) ?>">
                                            <?= htmlspecialchars(mb_strimwidth($app['admin_comment'], 0, 30, '...')) ?>
                                        </small>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small><?= date('d.m.Y', strtotime($app['created_at'])) ?></small><br>
                                    <small class="text-muted"><?= date('H:i', strtotime($app['created_at'])) ?></small>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-primary" 
                                                data-bs-toggle="modal" data-bs-target="#statusModal<?= $app['id'] ?>">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger" 
                                                data-bs-toggle="modal" data-bs-target="#deleteModal<?= $app['id'] ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            
                            <!-- Модальное окно изменения статуса -->
                            <div class="modal fade" id="statusModal<?= $app['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST" action="">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Изменение статуса #<?= $app['id'] ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="application_id" value="<?= $app['id'] ?>">
                                                <input type="hidden" name="action" value="change_status">
                                                
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Новый статус</label>
                                                    <select name="status" class="form-select" required>
                                                        <option value="new" <?= $app['status'] === 'new' ? 'selected' : '' ?>>🟡 Новая</option>
                                                        <option value="in_progress" <?= $app['status'] === 'in_progress' ? 'selected' : '' ?>>🔵 Идет обучение</option>
                                                        <option value="completed" <?= $app['status'] === 'completed' ? 'selected' : '' ?>>🟢 Завершено</option>
                                                        <option value="cancelled" <?= $app['status'] === 'cancelled' ? 'selected' : '' ?>>⚫ Отменена</option>
                                                        <option value="rejected" <?= $app['status'] === 'rejected' ? 'selected' : '' ?>>🔴 Отклонена</option>
                                                    </select>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label class="form-label">Комментарий администратора</label>
                                                    <textarea name="admin_comment" class="form-control" rows="3" 
                                                              placeholder="Необязательно"><?= htmlspecialchars($app['admin_comment'] ?? '') ?></textarea>
                                                </div>
                                                
                                                <div class="card bg-light">
                                                    <div class="card-body">
                                                        <p class="mb-1"><strong>Курс:</strong> <?= htmlspecialchars($app['course_name']) ?></p>
                                                        <p class="mb-1"><strong>Пользователь:</strong> <?= htmlspecialchars($app['user_name']) ?></p>
                                                        <p class="mb-0"><strong>Текущий статус:</strong> 
                                                            <span class="badge bg-<?= $statusInfo['class'] ?>"><?= $statusInfo['label'] ?></span>
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                                                <button type="submit" class="btn btn-primary">Сохранить</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Модальное окно удаления -->
                            <div class="modal fade" id="deleteModal<?= $app['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST" action="">
                                            <div class="modal-header bg-danger text-white">
                                                <h5 class="modal-title">Удаление заявки #<?= $app['id'] ?></h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="application_id" value="<?= $app['id'] ?>">
                                                <input type="hidden" name="action" value="delete_application">
                                                <p class="mb-0">Вы действительно хотите удалить эту заявку?<br>
                                                <strong class="text-danger">Это действие нельзя отменить!</strong></p>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                                                <button type="submit" class="btn btn-danger">Удалить</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Пагинация -->
            <?php if ($total_pages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => max(1, $page - 1)])) ?>">
                                <i class="bi bi-chevron-left"></i> Предыдущая
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                                </li>
                            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                Следующая <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- 🔹 Модальное окно добавления заявки -->
<div class="modal fade" id="addApplicationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Добавить новую заявку</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_application">
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Пользователь <span class="text-danger">*</span></label>
                            <select name="user_id" class="form-select" required>
                                <option value="">Выберите пользователя</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?= $user['id'] ?>"><?= htmlspecialchars($user['full_name']) ?> (<?= htmlspecialchars($user['email']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Курс <span class="text-danger">*</span></label>
                            <select name="course_id" class="form-select" required onchange="this.form.course_name.value=this.options[this.selectedIndex].text">
                                <option value="">Выберите курс</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?= $course['id'] ?>"><?= htmlspecialchars($course['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="hidden" name="course_name">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Дата начала <span class="text-danger">*</span></label>
                            <input type="text" name="start_date" class="form-control" placeholder="ДД.ММ.ГГГГ" required>
                            <div class="form-text">Формат: ДД.ММ.ГГГГ</div>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Способ оплаты <span class="text-danger">*</span></label>
                            <select name="payment_method" class="form-select" required>
                                <option value="">Выберите способ</option>
                                <option value="cash">💵 Наличными</option>
                                <option value="phone_transfer">📱 Перевод на телефон</option>
                            </select>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label fw-bold">Статус</label>
                            <select name="status" class="form-select">
                                <option value="new">🟡 Новая</option>
                                <option value="in_progress">🔵 Идет обучение</option>
                                <option value="completed">🟢 Завершено</option>
                                <option value="cancelled">⚫ Отменена</option>
                                <option value="rejected">🔴 Отклонена</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-circle me-2"></i>Создать заявку</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Инициализация tooltip -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tooltip для комментариев
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Маска для даты в форме добавления
    const dateInput = document.querySelector('#addApplicationModal input[name="start_date"]');
    if (dateInput) {
        dateInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 2) value = value.substring(0, 2) + '.' + value.substring(2);
            if (value.length >= 5) value = value.substring(0, 5) + '.' + value.substring(5, 9);
            e.target.value = value.substring(0, 10);
        });
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>