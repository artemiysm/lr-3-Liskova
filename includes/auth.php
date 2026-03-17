<?php
// includes/auth.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// 🔹 Справочник статусов заявок
function getStatuses() {
    return [
        'new' => ['label' => 'Новая', 'class' => 'warning', 'icon' => 'bi-clock'],
        'in_progress' => ['label' => 'Идет обучение', 'class' => 'primary', 'icon' => 'bi-play-circle'],
        'completed' => ['label' => 'Обучение завершено', 'class' => 'success', 'icon' => 'bi-check-circle'],
        'cancelled' => ['label' => 'Отменена', 'class' => 'secondary', 'icon' => 'bi-x-circle'],
        'rejected' => ['label' => 'Отклонена', 'class' => 'danger', 'icon' => 'bi-exclamation-triangle']
    ];
}

function getStatusInfo($status) {
    $statuses = getStatuses();
    return $statuses[$status] ?? ['label' => 'Неизвестно', 'class' => 'secondary', 'icon' => 'bi-question-circle'];
}

// 🔹 Проверка авторизации
function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

// 🔹 Проверка на администратора
function checkAdmin() {
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        header('Location: index.php');
        exit;
    }
}

// 🔹 Проверка: текущий пользователь - админ?
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// 🔹 Валидация данных
function validateLogin($login) {
    return preg_match('/^[a-zA-Z0-9]{6,}$/', $login);
}

function validatePassword($password) {
    return strlen($password) >= 8;
}

function validateFullName($name) {
    return preg_match('/^[а-яА-ЯёЁ\s]+$/u', $name);
}

function validatePhone($phone) {
    return preg_match('/^8\(\d{3}\)\d{5}-\d{2}$/', $phone);
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function formatDate($date) {
    if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $date, $matches)) {
        return $matches[3] . '-' . $matches[2] . '-' . $matches[1];
    }
    return false;
}

function formatDisplayDate($date) {
    if (empty($date)) return '';
    return date('d.m.Y', strtotime($date));
}
?>