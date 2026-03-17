<?php
require_once 'includes/header.php';

$db = Database::getInstance()->getConnection();

// Получение курсов
$stmt = $db->query("SELECT * FROM courses");
$courses = $stmt->fetchAll();
?>

<div class="row">
    <div class="col-12">
        <!-- Слайдер -->
        <div id="mainSlider" class="carousel slide mb-5" data-bs-ride="carousel">
            <div class="carousel-indicators">
                <button type="button" data-bs-target="#mainSlider" data-bs-slide-to="0" class="active"></button>
                <button type="button" data-bs-target="#mainSlider" data-bs-slide-to="1"></button>
                <button type="button" data-bs-target="#mainSlider" data-bs-slide-to="2"></button>
                <button type="button" data-bs-target="#mainSlider" data-bs-slide-to="3"></button>
            </div>
            
            <div class="carousel-inner rounded shadow">
                <div class="carousel-item active">
                    <img src="assets/images/image01.webp" class="d-block w-100" alt="Обучение 1" style="height: 400px; object-fit: cover;">
                    <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded">
                        <h3>Профессиональное образование</h3>
                        <p>Получите новые навыки и знания от ведущих экспертов</p>
                    </div>
                </div>
                <div class="carousel-item">
                    <img src="assets/images/image02.jpg" class="d-block w-100" alt="Обучение 2" style="height: 400px; object-fit: cover;">
                    <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded">
                        <h3>Современные технологии</h3>
                        <p>Актуальные программы обучения по востребованным направлениям</p>
                    </div>
                </div>
                <div class="carousel-item">
                    <img src="assets/images/image03.png" class="d-block w-100" alt="Обучение 3" style="height: 400px; object-fit: cover;">
                    <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded">
                        <h3>Гибкий график</h3>
                        <p>Обучайтесь в удобное для вас время онлайн</p>
                    </div>
                </div>
                <div class="carousel-item">
                    <img src="assets/images/image04.jpg" class="d-block w-100" alt="Обучение 4" style="height: 400px; object-fit: cover;">
                    <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded">
                        <h3>Сертификаты</h3>
                        <p>Получите документ о дополнительном образовании</p>
                    </div>
                </div>
            </div>
            
            <button class="carousel-control-prev" type="button" data-bs-target="#mainSlider" data-bs-slide="prev">
                <span class="carousel-control-prev-icon"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#mainSlider" data-bs-slide="next">
                <span class="carousel-control-next-icon"></span>
            </button>
        </div>
        
        <!-- Преимущества -->
        <div class="row mb-5">
            <div class="col-md-3 mb-3">
                <div class="card h-100 text-center border-0 shadow-sm">
                    <div class="card-body">
                        <i class="bi bi-clock-history text-primary" style="font-size: 3rem;"></i>
                        <h5 class="card-title mt-3">Быстро</h5>
                        <p class="card-text">Оптимальная продолжительность курсов</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card h-100 text-center border-0 shadow-sm">
                    <div class="card-body">
                        <i class="bi bi-award text-primary" style="font-size: 3rem;"></i>
                        <h5 class="card-title mt-3">Качественно</h5>
                        <p class="card-text">Проверенные программы обучения</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card h-100 text-center border-0 shadow-sm">
                    <div class="card-body">
                        <i class="bi bi-shield-check text-primary" style="font-size: 3rem;"></i>
                        <h5 class="card-title mt-3">Надежно</h5>
                        <p class="card-text">Официальные документы об образовании</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card h-100 text-center border-0 shadow-sm">
                    <div class="card-body">
                        <i class="bi bi-wallet2 text-primary" style="font-size: 3rem;"></i>
                        <h5 class="card-title mt-3">Доступно</h5>
                        <p class="card-text">Удобные способы оплаты</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Доступные курсы -->
        <h2 class="mb-4 text-center">Доступные курсы</h2>
        <div class="row">
            <?php foreach ($courses as $course): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($course['name']) ?></h5>
                            <p class="card-text"><?= htmlspecialchars($course['description']) ?></p>
                            <p class="card-text"><small class="text-muted">
                                <i class="bi bi-calendar-event me-1"></i>Длительность: <?= $course['duration_days'] ?> дней
                            </small></p>
                        </div>
                        <div class="card-footer bg-white border-top-0">
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <a href="create-application.php?course=<?= $course['id'] ?>" class="btn btn-primary w-100">
                                    <i class="bi bi-plus-circle me-2"></i>Записаться
                                </a>
                            <?php else: ?>
                                <a href="register.php" class="btn btn-primary w-100">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>Войти для записи
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>