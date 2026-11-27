// Валидация формы регистрации (шаг 1)
const regForm1 = document.getElementById('regForm1');
if (regForm1) {
    regForm1.addEventListener('submit', function(e) {
        const age = document.querySelector('input[name="age"]').value.trim();
        const ageNum = parseInt(age, 10);
        if (isNaN(ageNum) || ageNum < 1 || ageNum > 120) {
            e.preventDefault();
            alert('Возраст должен быть числом от 1 до 120.');
            return;
        }
    });
}

// Валидация шага 4 (совпадение паролей)
const regForm4 = document.getElementById('regForm4');
if (regForm4) {
    regForm4.addEventListener('submit', function(e) {
        const p1 = document.querySelector('input[name="password"]').value;
        const p2 = document.querySelector('input[name="password2"]').value;
        if (p1.length < 6) {
            e.preventDefault();
            alert('Пароль должен быть не менее 6 символов.');
            return;
        }
        if (p1 !== p2) {
            e.preventDefault();
            alert('Пароли не совпадают.');
            return;
        }
    });
}

// Только цифры в поле кода
const codeInput = document.querySelector('input[name="code"]');
if (codeInput) {
    codeInput.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '').slice(0, 6);
    });
}