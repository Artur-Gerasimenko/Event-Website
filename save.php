<?php
// Папка для хранения Excel-файла
$dataDir = __DIR__ . '/data';
$excelFile = $dataDir . '/users.xls';

// Создаём папку, если её нет
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0777, true);
}

// Получаем данные из формы
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$age   = trim($_POST['age']   ?? '');

// Простая валидация
if ($phone === '' || $email === '' || $age === '') {
    die('Ошибка: заполните все поля.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die('Ошибка: некорректный email.');
}
if (!ctype_digit($age) || (int)$age < 1 || (int)$age > 120) {
    die('Ошибка: возраст должен быть числом от 1 до 120.');
}

// Экранируем спецсимволы XML
function xmlEscape($str) {
    return htmlspecialchars($str, ENT_XML1, 'UTF-8');
}

// Формируем строку таблицы
$date = date('Y-m-d H:i:s');
$row  = "
    <Row>
      <Cell><Data ss:Type=\"String\">" . xmlEscape($date)  . "</Data></Cell>
      <Cell><Data ss:Type=\"String\">" . xmlEscape($phone) . "</Data></Cell>
      <Cell><Data ss:Type=\"String\">" . xmlEscape($email) . "</Data></Cell>
      <Cell><Data ss:Type=\"Number\">" . (int)$age         . "</Data></Cell>
    </Row>";

// Если файла нет — создаём с заголовками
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
      <Column ss:Width="160"/>
      <Column ss:Width="220"/>
      <Column ss:Width="70"/>
      <Row ss:StyleID="header">
        <Cell><Data ss:Type="String">Дата</Data></Cell>
        <Cell><Data ss:Type="String">Телефон</Data></Cell>
        <Cell><Data ss:Type="String">Email</Data></Cell>
        <Cell><Data ss:Type="String">Возраст</Data></Cell>
      </Row>';
    $footer = "
    </Table>
  </Worksheet>
</Workbook>";

    file_put_contents($excelFile, $header . $row . $footer);
} else {
    // Файл существует — вставляем новую строку перед </Table>
    $content = file_get_contents($excelFile);
    $content = str_replace('</Table>', $row . "\n    </Table>", $content);
    file_put_contents($excelFile, $content);
}

// Возвращаем пользователя на страницу регистрации с сообщением об успехе
header('Location: register.php?success=1');
exit;