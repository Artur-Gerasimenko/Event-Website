// Дополнительная клиентская валидация
document.getElementById('registerForm').addEventListener('submit', function(e) {
  const phone = document.getElementById('phone').value.trim();
  const email = document.getElementById('email').value.trim();
  const age   = document.getElementById('age').value.trim();

  if (!phone || !email || !age) {
    e.preventDefault();
    alert('Пожалуйста, заполните все поля.');
    return;
  }

  const ageNum = parseInt(age, 10);
  if (isNaN(ageNum) || ageNum < 1 || ageNum > 120) {
    e.preventDefault();
    alert('Возраст должен быть числом от 1 до 120.');
    return;
  }
});