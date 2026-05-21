<?php
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

$db_host = 'localhost';
$db_name = 'u82465';
$db_user = 'u82465';
$db_pass = '3772684';

session_start();

function generateRandomString($length = 8) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $random_string = '';
    for ($i = 0; $i < $length; $i++) {
        $random_string .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $random_string;
}

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $method = $_SERVER['REQUEST_METHOD'];
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) $input = $_POST;
    
    // Логин через AJAX
    if ($method == 'POST' && isset($input['action']) && $input['action'] == 'login') {
        $login = trim($input['login'] ?? '');
        $password = trim($input['pass'] ?? '');
        
        if (empty($login) || empty($password)) {
            echo json_encode(['success' => false, 'error' => 'Введите логин и пароль']);
            exit();
        }
        
        $stmt = $pdo->prepare("SELECT id, login, password_hash FROM users WHERE login = ?");
        $stmt->execute([$login]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['login'] = $user['login'];
            $_SESSION['uid'] = $user['id'];
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Неверный логин или пароль']);
        }
        exit();
    }
    
    // Регистрация нового пользователя (POST без action=login)
    if ($method == 'POST' && (!isset($input['action']) || $input['action'] != 'login')) {
        $errors = [];
        
        // Валидация
        if (empty($input['fio']) || !preg_match('/^[a-zA-Zа-яА-ЯёЁ\s\-]{1,150}$/u', $input['fio'])) {
            $errors['fio'] = 'Неверный формат ФИО';
        }
        if (empty($input['phone']) || !preg_match('/^[\d\s\-\+\(\)]{5,20}$/', $input['phone'])) {
            $errors['phone'] = 'Неверный формат телефона';
        }
        if (empty($input['email']) || !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Неверный формат email';
        }
        if (empty($input['birthdate'])) {
            $errors['birthdate'] = 'Дата рождения обязательна';
        } elseif ($input['birthdate'] > date('Y-m-d')) {
            $errors['birthdate'] = 'Дата не может быть в будущем';
        }
        if (empty($input['gender']) || !in_array($input['gender'], ['male', 'female'])) {
            $errors['gender'] = 'Выберите пол';
        }
        
        $allowed_langs = ['pascal', 'c', 'c++', 'javascript', 'php', 'python', 'java', 'haskell', 'clojure', 'prolog', 'scala', 'go'];
        $langs = $input['langs'] ?? [];
        if (!is_array($langs)) $langs = [];
        $valid_langs = array_intersect($langs, $allowed_langs);
        if (empty($valid_langs)) {
            $errors['langs'] = 'Выберите хотя бы один язык';
        }
        
        if (strlen($input['bio'] ?? '') > 1000) {
            $errors['bio'] = 'Биография не более 1000 символов';
        }
        if (empty($input['contract']) || $input['contract'] !== 'on') {
            $errors['contract'] = 'Необходимо согласие с контрактом';
        }
        
        if (!empty($errors)) {
            echo json_encode(['success' => false, 'errors' => $errors]);
            exit();
        }
        
        $pdo->beginTransaction();
        
        // Генерируем уникальный логин
        do {
            $new_login = generateRandomString(8);
            $stmt_check = $pdo->prepare("SELECT id FROM users WHERE login = ?");
            $stmt_check->execute([$new_login]);
        } while ($stmt_check->fetch());
        
        $new_password = generateRandomString(10);
        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO users (login, password_hash, full_name, phone, email, birth_date, gender, bio, agreed_to_terms) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $new_login, $password_hash, $input['fio'], $input['phone'],
            $input['email'], $input['birthdate'], $input['gender'],
            $input['bio'] ?? '', $input['contract'] === 'on' ? 1 : 0
        ]);
        $user_id = $pdo->lastInsertId();
        
        $placeholders = implode(',', array_fill(0, count($valid_langs), '?'));
        $stmt_lang_ids = $pdo->prepare("SELECT id FROM languages WHERE name IN ($placeholders)");
        $stmt_lang_ids->execute($valid_langs);
        $lang_ids = $stmt_lang_ids->fetchAll(PDO::FETCH_COLUMN);
        
        $stmt_link = $pdo->prepare("INSERT INTO user_languages (user_id, language_id) VALUES (?, ?)");
        foreach ($lang_ids as $lang_id) {
            $stmt_link->execute([$user_id, $lang_id]);
        }
        
        $pdo->commit();
        
        // НЕ авторизуем пользователя автоматически - возвращаем только логин и пароль
        echo json_encode([
            'success' => true,
            'login' => $new_login,
            'password' => $new_password,
            'message' => 'Регистрация успешна! Сохраните логин и пароль для входа.'
        ]);
        exit();
    }
    
    // Обновление данных авторизованного пользователя (PUT)
    if ($method == 'PUT') {
        if (empty($_SESSION['uid'])) {
            echo json_encode(['success' => false, 'error' => 'Не авторизован']);
            exit();
        }
        
        $errors = [];
        if (empty($input['fio']) || !preg_match('/^[a-zA-Zа-яА-ЯёЁ\s\-]{1,150}$/u', $input['fio'])) {
            $errors['fio'] = 'Неверный формат ФИО';
        }
        if (empty($input['phone']) || !preg_match('/^[\d\s\-\+\(\)]{5,20}$/', $input['phone'])) {
            $errors['phone'] = 'Неверный формат телефона';
        }
        if (empty($input['email']) || !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Неверный формат email';
        }
        if (empty($input['birthdate'])) {
            $errors['birthdate'] = 'Дата рождения обязательна';
        } elseif ($input['birthdate'] > date('Y-m-d')) {
            $errors['birthdate'] = 'Дата не может быть в будущем';
        }
        if (empty($input['gender']) || !in_array($input['gender'], ['male', 'female'])) {
            $errors['gender'] = 'Выберите пол';
        }
        
        $allowed_langs = ['pascal', 'c', 'c++', 'javascript', 'php', 'python', 'java', 'haskell', 'clojure', 'prolog', 'scala', 'go'];
        $langs = $input['langs'] ?? [];
        if (!is_array($langs)) $langs = [];
        $valid_langs = array_intersect($langs, $allowed_langs);
        if (empty($valid_langs)) {
            $errors['langs'] = 'Выберите хотя бы один язык';
        }
        
        if (strlen($input['bio'] ?? '') > 1000) {
            $errors['bio'] = 'Биография не более 1000 символов';
        }
        if (empty($input['contract']) || $input['contract'] !== 'on') {
            $errors['contract'] = 'Необходимо согласие с контрактом';
        }
        
        if (!empty($errors)) {
            echo json_encode(['success' => false, 'errors' => $errors]);
            exit();
        }
        
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, email = ?, birth_date = ?, gender = ?, bio = ?, agreed_to_terms = ? WHERE id = ?");
        $stmt->execute([
            $input['fio'], $input['phone'], $input['email'],
            $input['birthdate'], $input['gender'], $input['bio'] ?? '',
            $input['contract'] === 'on' ? 1 : 0, $_SESSION['uid']
        ]);
        
        $pdo->prepare("DELETE FROM user_languages WHERE user_id = ?")->execute([$_SESSION['uid']]);
        
        $placeholders = implode(',', array_fill(0, count($valid_langs), '?'));
        $stmt_lang_ids = $pdo->prepare("SELECT id FROM languages WHERE name IN ($placeholders)");
        $stmt_lang_ids->execute($valid_langs);
        $lang_ids = $stmt_lang_ids->fetchAll(PDO::FETCH_COLUMN);
        
        $stmt_link = $pdo->prepare("INSERT INTO user_languages (user_id, language_id) VALUES (?, ?)");
        foreach ($lang_ids as $lang_id) {
            $stmt_link->execute([$_SESSION['uid'], $lang_id]);
        }
        
        $pdo->commit();
        
        echo json_encode(['success' => true, 'message' => 'Данные обновлены']);
        exit();
    }
    
    // DELETE - удалить пользователя
    if ($method == 'DELETE') {
        if (empty($_SESSION['uid'])) {
            echo json_encode(['success' => false, 'error' => 'Не авторизован']);
            exit();
        }
        
        $pdo->prepare("DELETE FROM user_languages WHERE user_id = ?")->execute([$_SESSION['uid']]);
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$_SESSION['uid']]);
        
        session_destroy();
        
        echo json_encode(['success' => true, 'message' => 'Профиль удалён']);
        exit();
    }
    
    echo json_encode(['success' => false, 'error' => 'Метод не поддерживается']);
    
} catch (PDOException $e) {
    if (isset($pdo)) $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => 'Ошибка базы данных: ' . $e->getMessage()]);
}
