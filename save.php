<?php
session_start();

$dataDir   = __DIR__ . '/data';
$excelFile = $dataDir . '/users.xls';

if (!is_dir($dataDir)) {
    mkdir($dataDir, 0777, true);
}

$step   = (int)($_POST['step']   ?? 1);
$action = $_POST['action']       ?? 'next';

// ===== Обработка кнопки "Назад" =====
if ($action === 'back') {
    if ($step > 1) {
        $_SESSION['reg_step'] = $step - 1;
    }
    header('Location: register.php');
    exit;
}

// ===== Инициализация сессии регистрации =====
if (!isset($_SESSION['reg_data'])) {
    $_SESSION['reg_data'] = [];
}
if (!isset($_SESSION['reg_step'])) {
    $_SESSION['reg_step'] = 1;
}

// ===== ШАГ 1: Сохраняем личные данные =====
if ($step === 1) {
    $name       = trim($_POST['name']       ?? '');
    $surname    = trim($_POST['surname']    ?? '');
    $age        = trim($_POST['age']        ?? '');
    $gender     = trim($_POST['gender']     ?? '');
    $faculty    = trim($_POST['faculty']    ?? '');
    $department = trim($_POST['department'] ?? '');

    if ($name === '' || $surname === '' || $age === '' ||
        $gender === '' || $faculty === '' || $department === '') {
        $_SESSION['reg_error'] = 'Заполните все поля.';
        header('Location: register.php');
        exit;
    }
    if (!ctype_digit($age) || (int)$age < 1 || (int)$age > 120) {
        $_SESSION['reg_error'] = 'Возраст должен быть числом от 1 до 120.';
        header('Location: register.php');
        exit;
    }

    $_SESSION['reg_data'] = compact('name','surname','age','gender','faculty','department');
    $_SESSION['reg_step'] = 2;
    header('Location: register.php');
    exit;
}

// ===== ШАГ 2: Email + генерация кода =====
// ===== ШАГ 2: Email + генерация кода =====
if ($step === 2) {
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['reg_error'] = 'Некорректный email.';
        header('Location: register.php');
        exit;
    }

    if (emailExists($excelFile, $email)) {
        $_SESSION['reg_error'] = 'Пользователь с такой почтой уже зарегистрирован.';
        header('Location: register.php');
        exit;
    }

    $_SESSION['reg_data']['email'] = $email;
    $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $_SESSION['reg_code'] = $code;

    $subject = 'Код подтверждения регистрации';
    $body    = "Здравствуйте!\n\nВаш код подтверждения: $code\n\n"
             . "Если вы не регистрировались — просто проигнорируйте это письмо.";
    
    // Важно: заголовок From должен совпадать с доменом сайта, иначе письмо попадет в спам
    // Замените your-domain.ru на ваш реальный домен
    $headers = "From: noreply@your-domain.ru\r\n"
             . "Reply-To: noreply@your-domain.ru\r\n"
             . "Content-Type: text/plain; charset=UTF-8\r\n"
             . "MIME-Version: 1.0\r\n";

    // Отправляем без символа @
    mail($email, '=?UTF-8?B?'.base64_encode($subject).'?=', $body, $headers);

    // В любом случае сохраняем в файл для отладки
    file_put_contents(
        $dataDir . '/last_code.txt',
        "Email: $email\nCode: $code\nTime: " . date('Y-m-d H:i:s') . "\n"
    );

    $_SESSION['reg_step'] = 3;
    header('Location: register.php');
    exit;
}

// ===== ШАГ 3: Проверка кода =====
if ($step === 3) {
    $inputCode = trim($_POST['code'] ?? '');
    if ($inputCode === '' || !isset($_SESSION['reg_code'])) {
        $_SESSION['reg_error'] = 'Введите код.';
        header('Location: register.php');
        exit;
    }
    if ($inputCode !== $_SESSION['reg_code']) {
        $_SESSION['reg_error'] = 'Неверный код. Попробуйте ещё раз.';
        // шаг остаётся 3
        header('Location: register.php');
        exit;
    }
    // Код верный — переходим к паролю
    $_SESSION['reg_step'] = 4;
    header('Location: register.php');
    exit;
}

// ===== ШАГ 4: Пароль + сохранение в Excel =====
if ($step === 4) {
    $password  = $_POST['password']  ?? '';
    $password2 = $_POST['password2'] ?? '';

    if (strlen($password) < 6) {
        $_SESSION['reg_error'] = 'Пароль должен быть не менее 6 символов.';
        header('Location: register.php');
        exit;
    }
    if ($password !== $password2) {
        $_SESSION['reg_error'] = 'Пароли не совпадают.';
        header('Location: register.php');
        exit;
    }

    $data = $_SESSION['reg_data'];
    $data['password'] = password_hash($password, PASSWORD_DEFAULT);
    $data['date']     = date('Y-m-d H:i:s');

    // Сохраняем в Excel
    saveToExcel($excelFile, $data);

    // Очищаем сессию регистрации
    unset($_SESSION['reg_step'], $_SESSION['reg_data'], $_SESSION['reg_code']);

    header('Location: register.php?success=1');
    exit;
}

// ============================================================
//                    Вспомогательные функции
// ============================================================

function xmlEscape($str) {
    return htmlspecialchars((string)$str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function saveToExcel($excelFile, $data) {
    // Порядок колонок:
    // 0=Дата, 1=Имя, 2=Фамилия, 3=Возраст, 4=Пол,
    // 5=Факультет, 6=Кафедра, 7=Email, 8=Пароль
    $row = "
<Row>
<Cell><Data ss:Type=\"String\">" . xmlEscape($data['date'])       . "</Data></Cell>
<Cell><Data ss:Type=\"String\">" . xmlEscape($data['name'])       . "</Data></Cell>
<Cell><Data ss:Type=\"String\">" . xmlEscape($data['surname'])    . "</Data></Cell>
<Cell><Data ss:Type=\"Number\">" . (int)$data['age']              . "</Data></Cell>
<Cell><Data ss:Type=\"String\">" . xmlEscape($data['gender'])     . "</Data></Cell>
<Cell><Data ss:Type=\"String\">" . xmlEscape($data['faculty'])    . "</Data></Cell>
<Cell><Data ss:Type=\"String\">" . xmlEscape($data['department']) . "</Data></Cell>
<Cell><Data ss:Type=\"String\">" . xmlEscape($data['email'])      . "</Data></Cell>
<Cell><Data ss:Type=\"String\">" . xmlEscape($data['password'])   . "</Data></Cell>
</Row>";

    if (!file_exists($excelFile)) {
        $header = '<?xml version="1.0" encoding="UTF-8"?>
<?mso-application progid="Excel.Sheet"?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
<Styles>
<Style ss:ID="header">
<Font ss:Bold="1"/>
<Interior ss:Color="#D9E1F2" ss:Pattern="Solid"/>
</Style>
</Styles>
<Worksheet ss:Name="Пользователи">
<Table>
<Column ss:Width="140"/>
<Column ss:Width="120"/>
<Column ss:Width="140"/>
<Column ss:Width="70"/>
<Column ss:Width="90"/>
<Column ss:Width="180"/>
<Column ss:Width="200"/>
<Column ss:Width="220"/>
<Column ss:Width="260"/>
<Row ss:StyleID="header">
<Cell><Data ss:Type="String">Дата</Data></Cell>
<Cell><Data ss:Type="String">Имя</Data></Cell>
<Cell><Data ss:Type="String">Фамилия</Data></Cell>
<Cell><Data ss:Type="String">Возраст</Data></Cell>
<Cell><Data ss:Type="String">Пол</Data></Cell>
<Cell><Data ss:Type="String">Факультет</Data></Cell>
<Cell><Data ss:Type="String">Кафедра</Data></Cell>
<Cell><Data ss:Type="String">Email</Data></Cell>
<Cell><Data ss:Type="String">Пароль</Data></Cell>
</Row>';
        $footer = "
</Table>
</Worksheet>
</Workbook>";
        file_put_contents($excelFile, $header . $row . $footer);
    } else {
        $content = file_get_contents($excelFile);
        $content = str_replace('</Table>', $row . "\n</Table>", $content);
        file_put_contents($excelFile, $content);
    }
}

function emailExists($excelFile, $email) {
    if (!file_exists($excelFile)) return false;
    $users = readUsers($excelFile);
    foreach ($users as $i => $u) {
        if ($i === 0) continue; // заголовок
        if (isset($u[7]) && mb_strtolower($u[7]) === mb_strtolower($email)) {
            return true;
        }
    }
    return false;
}

function readUsers($excelFile) {
    $content = file_get_contents($excelFile);
    // Уберём обработку инструкций, чтобы SimpleXML не ругался
    $content = preg_replace('/<\?mso-application[^>]*\?>/', '', $content);
    $xml = @simplexml_load_string($content);
    if (!$xml) return [];

    $users = [];
    foreach ($xml->Worksheet->Table->Row as $row) {
        $cells = [];
        foreach ($row->Cell as $cell) {
            $cells[] = (string)$cell->Data;
        }
        $users[] = $cells;
    }
    return $users;
}