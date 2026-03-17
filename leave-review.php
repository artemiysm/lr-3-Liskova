<?php
require_once 'includes/auth.php';
checkAuth();

$db = Database::getInstance()->getConnection();
$errors = [];
$success = '';

$application_id = $_GET['id'] ?? 0;

// Проверка принадлежности заявки пользователю и статуса
$stmt = $db->prepare("
    SELECT a.*, c.name as course_name 
    FROM applications a 
    LEFT JOIN courses c ON a.course_id = c.id 
    WHERE a.id = ? AND a.user_id = ?
");
$stmt->execute([$application_id, $_SESSION['user_id']]);
$application = $stmt->fetch();

if (!$application) {
    header('Location: applications.php');
    exit;
}

if ($application['status'] !== 'completed') {
    $_SESSION['error'] = 'Отзыв можно оставить только после завершения обучения';
    header('Location: applications.php');
    exit;
}

// Проверка, не оставлял ли пользователь уже отзыв
$stmt = $db->prepare("SELECT id FROM reviews WHERE application_id = ? AND user_id = ?");
$stmt->execute([$application_id, $_SESSION['user_id']]);
if ($stmt->fetch()) {
    $_SESSION['error'] = 'Вы уже оставляли отзыв на этот курс';
    header('Location: applications.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = $_POST['rating'] ?? 0;
    $comment = trim($_POST['comment'] ?? '');
    
    if ($rating < 1 || $rating > 5) {
        $errors['rating'] = 'Выберите оценку от 1 до 5';
    }
    if (empty($comment)) {
        $errors['comment'] = 'Введите текст отзыва';
    }
    
    if (empty($errors)) {
        $stmt = $db->prepare("
            INSERT INTO reviews (user_id, application_id, rating, comment) 
            VALUES (?, ?, ?, ?)
        ");
        
        try {
            $stmt->execute([$_SESSION['user_id'], $application_id, $rating, $comment]);
            $success = 'Спасибо за ваш отзыв!';
        } catch (PDOException $e) {
            $errors['general'] = 'Ошибка при сохранении отзыва';
        }
    }
}

require_once 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-success text-white">
                <h4 class="mb-0"><i class="bi bi-star me-2"></i>Оставить отзыв о курсе</h4>
            </div>
            <div class="card-body">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success) ?>
                    </div>
                    <a href="applications.php" class="btn btn-primary">
                        <i class="bi bi-list me-2"></i>Вернуться к заявкам
                    </a>
                <?php else: ?>
                    <div class="alert alert-info mb-4">
                        <strong>Курс:</strong> <?= htmlspecialchars($application['course_name']) ?><br>
                        <strong>Дата начала:</strong> <?= date('d.m.Y', strtotime($application['start_date'])) ?>
                    </div>
                    
                    <?php if (isset($errors['general'])): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($errors['general']) ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-4">
                            <label class="form-label">Ваша оценка <span class="text-danger">*</span></label>
                            <div class="rating-input">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>" 
                                           class="form-check-input" <?= (($_POST['rating'] ?? 0) == $i) ? 'checked' : '' ?>>
                                    <label for="star<?= $i ?>" class="star-label">
                                        <i class="bi bi-star-fill"></i>
                                    </label>
                                <?php endfor; ?>
                            </div>
                            <?php if (isset($errors['rating'])): ?>
                                <div class="text-danger mt-2"><?= htmlspecialchars($errors['rating']) ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label for="comment" class="form-label">Текст отзыва <span class="text-danger">*</span></label>
                            <textarea class="form-control <?= isset($errors['comment']) ? 'is-invalid' : '' ?>" 
                                      id="comment" name="comment" rows="5" 
                                      placeholder="Расскажите о вашем опыте обучения..." required><?= htmlspecialchars($_POST['comment'] ?? '') ?></textarea>
                            <?php if (isset($errors['comment'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['comment']) ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="bi bi-send me-2"></i>Отправить отзыв
                            </button>
                            <a href="applications.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Отмена
                            </a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.rating-input {
    display: flex;
    flex-direction: row-reverse;
    justify-content: flex-end;
    gap: 10px;
}

.rating-input input {
    display: none;
}

.rating-input .star-label {
    font-size: 2rem;
    color: #ddd;
    cursor: pointer;
    transition: color 0.2s;
}

.rating-input .star-label:hover,
.rating-input .star-label:hover ~ .star-label,
.rating-input input:checked ~ .star-label {
    color: #ffc107;
}
</style>

<?php require_once 'includes/footer.php'; ?>