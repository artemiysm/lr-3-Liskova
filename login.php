<?php
require_once 'includes/auth.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($login)) {
        $errors['login'] = 'Введите логин';
    }
    if (empty($password)) {
        $errors['password'] = 'Введите пароль';
    }
    
    if (empty($errors)) {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT * FROM users WHERE login = ?");
            $stmt->execute([$login]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // 🔹 Сохраняем роль в сессию
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_login'] = $user['login'];
                $_SESSION['user_role'] = $user['role'];  // 🔹 ВАЖНО!
                $_SESSION['user_email'] = $user['email'];
                
                // Редирект в зависимости от роли
                if ($user['role'] === 'admin') {
                    header('Location: admin/index.php');  // Админ → в панель
                } else {
                    header('Location: applications.php');  // Пользователь → заявки
                }
                exit;
                
            } else {
                $errors['general'] = 'Неверный логин или пароль';
            }
        } catch (PDOException $e) {
            error_log("DB Error: " . $e->getMessage());
            $errors['general'] = 'Ошибка сервера. Попробуйте позже.';
        }
    }
}

require_once 'includes/header.php';
?>

<!-- ... форма входа (без изменений) ... -->

<!-- ОТЛАДОЧНАЯ ПАНЕЛЬ (удалите после настройки!) -->
<?php if (!empty($debug)): ?>
<div class="alert alert-warning mb-4">
    <h5>🔧 Отладка:</h5>
    <pre class="mb-0"><?= htmlspecialchars(print_r($debug, true)) ?></pre>
</div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0 text-center"><i class="bi bi-box-arrow-in-right me-2"></i>Вход в систему</h4>
            </div>
            <div class="card-body">
                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($errors['general']) ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="login" class="form-label">Логин</label>
                        <input type="text" class="form-control <?= isset($errors['login']) ? 'is-invalid' : '' ?>" 
                               id="login" name="login" value="<?= htmlspecialchars($login ?? '') ?>" required>
                        <?php if (isset($errors['login'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['login']) ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Пароль</label>
                        <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" 
                               id="password" name="password" required>
                        <?php if (isset($errors['password'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['password']) ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Войти
                    </button>
                </form>
                
                <hr>
                <div class="text-center">
                    <a href="register.php" class="text-decoration-none">
                        Еще не зарегистрированы? Регистрация
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>