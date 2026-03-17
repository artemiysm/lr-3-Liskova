// Инициализация при загрузке документа
document.addEventListener('DOMContentLoaded', function() {
    
    // Автоматическое скрытие уведомлений через 5 секунд
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
    
    // Валидация формы регистрации
    const registerForm = document.querySelector('form[action*="register.php"]');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            const login = document.querySelector('#login');
            const password = document.querySelector('#password');
            const fullName = document.querySelector('#full_name');
            const phone = document.querySelector('#phone');
            const email = document.querySelector('#email');
            
            let isValid = true;
            
            // Валидация логина
            if (login && !/^[a-zA-Z0-9]{6,}$/.test(login.value.trim())) {
                showError(login, 'Логин должен содержать не менее 6 символов (латиница и цифры)');
                isValid = false;
            } else if (login) {
                clearError(login);
            }
            
            // Валидация пароля
            if (password && password.value.length < 8) {
                showError(password, 'Пароль должен содержать не менее 8 символов');
                isValid = false;
            } else if (password) {
                clearError(password);
            }
            
            // Валидация ФИО
            if (fullName && !/^[а-яА-ЯёЁ\s]+$/u.test(fullName.value.trim())) {
                showError(fullName, 'ФИО должно содержать только кириллицу и пробелы');
                isValid = false;
            } else if (fullName) {
                clearError(fullName);
            }
            
            // Валидация телефона
            if (phone && !/^8\(\d{3}\)\d{5}-\d{2}$/.test(phone.value.trim())) {
                showError(phone, 'Телефон должен быть в формате: 8(XXX)XXXXX-XX');
                isValid = false;
            } else if (phone) {
                clearError(phone);
            }
            
            // Валидация email
            if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
                showError(email, 'Введите корректный email адрес');
                isValid = false;
            } else if (email) {
                clearError(email);
            }
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    }
    
    // Маска для телефона
    const phoneInput = document.querySelector('#phone');
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            
            if (value.length > 0) {
                if (value[0] === '7' || value[0] === '8') {
                    value = value.substring(1);
                }
                
                let formattedValue = '8(';
                
                if (value.length > 0) {
                    formattedValue += value.substring(0, 3);
                }
                if (value.length >= 3) {
                    formattedValue += ')' + value.substring(3, 8);
                }
                if (value.length >= 8) {
                    formattedValue += '-' + value.substring(8, 10);
                }
                
                e.target.value = formattedValue;
            }
        });
    }
    
    // Валидация даты в формате ДД.ММ.ГГГГ
    const dateInput = document.querySelector('#start_date');
    if (dateInput) {
        dateInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            
            if (value.length >= 2) {
                value = value.substring(0, 2) + '.' + value.substring(2);
            }
            if (value.length >= 5) {
                value = value.substring(0, 5) + '.' + value.substring(5, 9);
            }
            
            e.target.value = value.substring(0, 10);
        });
        
        dateInput.addEventListener('blur', function(e) {
            const dateRegex = /^(\d{2})\.(\d{2})\.(\d{4})$/;
            if (dateRegex.test(e.target.value)) {
                const match = e.target.value.match(dateRegex);
                const day = parseInt(match[1]);
                const month = parseInt(match[2]);
                const year = parseInt(match[3]);
                
                const date = new Date(year, month - 1, day);
                if (date.getFullYear() !== year || 
                    date.getMonth() !== month - 1 || 
                    date.getDate() !== day) {
                    showError(e.target, 'Введена некорректная дата');
                }
            }
        });
    }
    
    // Подтверждение удаления
    const deleteButtons = document.querySelectorAll('[data-confirm]');
    deleteButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            const message = this.getAttribute('data-confirm') || 'Вы уверены?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
    
    // Автообновление страницы через определенное время (для админки)
    const autoRefresh = document.querySelector('[data-auto-refresh]');
    if (autoRefresh) {
        const interval = parseInt(autoRefresh.getAttribute('data-auto-refresh')) || 30000;
        setTimeout(function() {
            location.reload();
        }, interval);
    }
    
    // Плавная прокрутка
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const href = this.getAttribute('href');
            if (href !== '#') {
                e.preventDefault();
                const target = document.querySelector(href);
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            }
        });
    });
    
    // Инициализация tooltip
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Инициализация popover
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
});

// Вспомогательные функции
function showError(input, message) {
    input.classList.add('is-invalid');
    let feedback = input.nextElementSibling;
    if (!feedback || !feedback.classList.contains('invalid-feedback')) {
        feedback = document.createElement('div');
        feedback.className = 'invalid-feedback';
        input.parentNode.appendChild(feedback);
    }
    feedback.textContent = message;
}

function clearError(input) {
    input.classList.remove('is-invalid');
    const feedback = input.nextElementSibling;
    if (feedback && feedback.classList.contains('invalid-feedback')) {
        feedback.remove();
    }
}

// Функция для копирования в буфер обмена
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        showToast('Скопировано в буфер обмена');
    }, function(err) {
        console.error('Не удалось скопировать:', err);
    });
}

// Показ toast уведомлений
function showToast(message, type = 'info') {
    const toastContainer = document.querySelector('.toast-container');
    if (!toastContainer) {
        const container = document.createElement('div');
        container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
        document.body.appendChild(container);
    }
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type} border-0`;
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-atomic', 'true');
    
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    document.querySelector('.toast-container').appendChild(toast);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    toast.addEventListener('hidden.bs.toast', function() {
        toast.remove();
    });
}

// Экспорт функций для использования в других скриптах
window.AppUtils = {
    showError: showError,
    clearError: clearError,
    copyToClipboard: copyToClipboard,
    showToast: showToast
};