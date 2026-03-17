<?php
require_once 'includes/auth.php';
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    // Валидация
    if (!validateLogin($login)) {
        $errors['login'] = 'Логин должен содержать не менее 6 символов (латиница и цифры)';
    }
    if (!validatePassword($password)) {
        $errors['password'] = 'Пароль должен содержать не менее 8 символов';
    }
    if (!validateFullName($full_name)) {
        $errors['full_name'] = 'ФИО должно содержать только кириллицу и пробелы';
    }
    if (!validatePhone($phone)) {
        $errors['phone'] = 'Телефон должен быть в формате: 8(XXX)XXXXX-XX';
    }
    if (!validateEmail($email)) {
        $errors['email'] = 'Некорректный формат email';
    }
    
    if (empty($errors)) {
        $db = Database::getInstance()->getConnection();
        
        // Проверка уникальности логина
        $stmt = $db->prepare("SELECT id FROM users WHERE login = ?");
        $stmt->execute([$login]);
        if ($stmt->fetch()) {
            $errors['login'] = 'Пользователь с таким логином уже существует';
        } else {
            // Регистрация
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (login, password, full_name, phone, email) VALUES (?, ?, ?, ?, ?)");
            
            try {
                $stmt->execute([$login, $hashedPassword, $full_name, $phone, $email]);
                $success = 'Регистрация успешна! Теперь вы можете войти.';
            } catch (PDOException $e) {
                $errors['general'] = 'Ошибка при регистрации. Попробуйте позже.';
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0 text-center"><i class="bi bi-person-plus me-2"></i>Регистрация</h4>
            </div>
            <div class="card-body">
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                
                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($errors['general']) ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="login" class="form-label">Логин <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= isset($errors['login']) ? 'is-invalid' : '' ?>" 
                               id="login" name="login" value="<?= htmlspecialchars($login ?? '') ?>" required>
                        <?php if (isset($errors['login'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['login']) ?></div>
                        <?php endif; ?>
                        <div class="form-text">Латиница и цифры, не менее 6 символов</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Пароль <span class="text-danger">*</span></label>
                        <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" 
                               id="password" name="password" required>
                        <?php if (isset($errors['password'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['password']) ?></div>
                        <?php endif; ?>
                        <div class="form-text">Минимум 8 символов</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="full_name" class="form-label">ФИО <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" 
                               id="full_name" name="full_name" value="<?= htmlspecialchars($full_name ?? '') ?>" required>
                        <?php if (isset($errors['full_name'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['full_name']) ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Телефон <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" 
                               id="phone" name="phone" value="<?= htmlspecialchars($phone ?? '') ?>" 
                               placeholder="8(XXX)XXXXX-XX" required>
                        <?php if (isset($errors['phone'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['phone']) ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
                               id="email" name="email" value="<?= htmlspecialchars($email ?? '') ?>" required>
                        <?php if (isset($errors['email'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-check-circle me-2"></i>Зарегистрироваться
                    </button>
                </form>
                
                <hr>
                <div class="text-center">
                    <a href="login.php" class="text-decoration-none">
                        Уже зарегистрированы? Войти
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>