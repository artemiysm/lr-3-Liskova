<?php
require_once 'includes/auth.php';
checkAuth();

$db = Database::getInstance()->getConnection();
$errors = [];
$success = '';

// Получение курсов
$stmt = $db->query("SELECT * FROM courses ORDER BY name");
$courses = $stmt->fetchAll();

// Если передан ID курса в GET параметре
$selected_course = $_GET['course'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = $_POST['course_id'] ?? '';
    $course_name = $_POST['course_name'] ?? '';
    $start_date = trim($_POST['start_date'] ?? '');
    $payment_method = $_POST['payment_method'] ?? '';
    
    if (empty($course_id)) {
        $errors['course'] = 'Выберите курс';
    }
    if (empty($start_date)) {
        $errors['start_date'] = 'Укажите дату начала обучения';
    } else {
        $formatted_date = formatDate($start_date);
        if (!$formatted_date) {
            $errors['start_date'] = 'Дата должна быть в формате ДД.ММ.ГГГГ';
        }
    }
    if (empty($payment_method)) {
        $errors['payment_method'] = 'Выберите способ оплаты';
    }
    
    if (empty($errors)) {
        $stmt = $db->prepare("
            INSERT INTO applications (user_id, course_id, course_name, start_date, payment_method) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        try {
            $stmt->execute([
                $_SESSION['user_id'],
                $course_id,
                $course_name,
                $formatted_date,
                $payment_method
            ]);
            $success = 'Заявка успешно создана и отправлена на рассмотрение!';
        } catch (PDOException $e) {
            $errors['general'] = 'Ошибка при создании заявки. Попробуйте позже.';
        }
    }
}

require_once 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Создание заявки на обучение</h4>
            </div>
            <div class="card-body">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success) ?>
                    </div>
                    <a href="applications.php" class="btn btn-primary">
                        <i class="bi bi-list me-2"></i>Перейти к моим заявкам
                    </a>
                <?php else: ?>
                    <?php if (isset($errors['general'])): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($errors['general']) ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="course_id" class="form-label">Наименование курса <span class="text-danger">*</span></label>
                            <select class="form-select <?= isset($errors['course']) ? 'is-invalid' : '' ?>" 
                                    id="course_id" name="course_id" required>
                                <option value="">Выберите курс</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?= $course['id'] ?>" 
                                            <?= ($selected_course == $course['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($course['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['course'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['course']) ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <input type="hidden" name="course_name" id="course_name" value="">
                        
                        <div class="mb-3">
                            <label for="start_date" class="form-label">
                                Желаемая дата начала обучения <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control <?= isset($errors['start_date']) ? 'is-invalid' : '' ?>" 
                                   id="start_date" name="start_date" 
                                   placeholder="ДД.ММ.ГГГГ" 
                                   value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>" required>
                            <?php if (isset($errors['start_date'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['start_date']) ?></div>
                            <?php endif; ?>
                            <div class="form-text">Формат: ДД.ММ.ГГГГ (например, 15.01.2025)</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Способ оплаты <span class="text-danger">*</span></label>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input <?= isset($errors['payment_method']) ? 'is-invalid' : '' ?>" 
                                               type="radio" name="payment_method" id="payment_cash" value="cash"
                                               <?= ($_POST['payment_method'] ?? '') === 'cash' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="payment_cash">
                                            <i class="bi bi-cash me-2"></i>Наличными
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input <?= isset($errors['payment_method']) ? 'is-invalid' : '' ?>" 
                                               type="radio" name="payment_method" id="payment_phone" value="phone_transfer"
                                               <?= ($_POST['payment_method'] ?? '') === 'phone_transfer' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="payment_phone">
                                            <i class="bi bi-phone me-2"></i>Перевод по номеру телефона
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <?php if (isset($errors['payment_method'])): ?>
                                <div class="invalid-feedback d-block"><?= htmlspecialchars($errors['payment_method']) ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-send me-2"></i>Отправить заявку
                            </button>
                            <a href="applications.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Назад к заявкам
                            </a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('course_id').addEventListener('change', function() {
    var selectedOption = this.options[this.selectedIndex];
    document.getElementById('course_name').value = selectedOption.text;
});

// Инициализация при загрузке
if (document.getElementById('course_id').value) {
    var selectedOption = document.getElementById('course_id').options[document.getElementById('course_id').selectedIndex];
    document.getElementById('course_name').value = selectedOption.text;
}
</script>

<?php require_once 'includes/footer.php'; ?>