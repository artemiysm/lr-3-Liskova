<?php
// test_session_debug.php

// Включаем ошибки
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h3>🔧 Отладка сессий</h3>";

// Проверяем, запущена ли сессия
echo "1. session_status(): " . session_status() . " (0=disabled, 1=none, 2=active)<br>";

if (session_status() === PHP_SESSION_NONE) {
    echo "2. Запускаем session_start()...<br>";
    session_start();
}

echo "3. session_id(): " . session_id() . "<br>";
echo "4. session_name(): " . session_name() . "<br>";
echo "5. session_save_path(): " . session_save_path() . "<br>";

// Проверяем, доступна ли запись в путь сессий
$savePath = session_save_path();
if ($savePath && is_writable($savePath)) {
    echo "6. ✅ Путь сессий доступен для записи: $savePath<br>";
} else {
    echo "6. ❌ Путь сессий НЕ доступен: $savePath<br>";
}

// Тестируем запись/чтение
$_SESSION['debug_test'] = 'OK_' . time();
echo "7. Записали в сессию: " . $_SESSION['debug_test'] . "<br>";

// Показываем все данные сессии
echo "8. \$_SESSION данные:<br><pre>" . htmlspecialchars(print_r($_SESSION, true)) . "</pre>";

// Куки
echo "9. Куки сессии:<br><pre>" . htmlspecialchars(print_r($_COOKIE, true)) . "</pre>";
?>

<hr>
<a href="test_session_debug.php">🔄 Обновить страницу</a> — если значение в п.8 меняется, сессии работают!