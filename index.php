<?php
header('Content-Type: text/html; charset=UTF-8');

$db_host = 'localhost';
$db_name = 'u82465';
$db_user = 'u82465';
$db_pass = '3772684';

session_start();
$is_authenticated = !empty($_SESSION['login']);
$current_user_id = $_SESSION['uid'] ?? null;

$values = [];

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $messages = [];
    
    if (!empty($_COOKIE['save_success'])) {
        $messages[] = '<div class="success">Данные успешно сохранены!</div>';
        setcookie('save_success', '', time() - 3600);
        
        if (!empty($_COOKIE['generated_login']) && !empty($_COOKIE['generated_pass'])) {
            $messages[] = '<div class="success" style="background: #fff3cd; border-color: #ffeaa7; color: #856404;">
                <strong>Ваши данные для входа (сохраните их!):</strong><br>
                Логин: <strong>' . htmlspecialchars($_COOKIE['generated_login']) . '</strong><br>
                Пароль: <strong>' . htmlspecialchars($_COOKIE['generated_pass']) . '</strong><br>
                <a href="login.php">Войти</a> для редактирования данных
            </div>';
            setcookie('generated_login', '', time() - 3600);
            setcookie('generated_pass', '', time() - 3600);
        }
    }
    
    if ($is_authenticated && $current_user_id) {
        try {
            $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            $stmt = $pdo->prepare("SELECT full_name as fio, phone, email, birth_date as birthdate, gender, bio, agreed_to_terms as contract FROM users WHERE id = ?");
            $stmt->execute([$current_user_id]);
            $user_data = $stmt->fetch();
            
            if ($user_data) {
                $values = $user_data;
                $values['contract'] = $values['contract'] ? 'on' : '';
                
                $stmt_langs = $pdo->prepare("SELECT l.name FROM languages l JOIN user_languages ul ON l.id = ul.language_id WHERE ul.user_id = ?");
                $stmt_langs->execute([$current_user_id]);
                $values['langs'] = $stmt_langs->fetchAll(PDO::FETCH_COLUMN);
                $messages[] = '<div class="success">Вы авторизованы. Можете редактировать данные.</div>';
            }
        } catch (PDOException $e) {
            error_log("DB Error: " . $e->getMessage());
        }
    }
    
    if (!$is_authenticated && empty($values)) {
        $fields = ['fio', 'phone', 'email', 'birthdate', 'gender', 'bio', 'contract'];
        foreach ($fields as $field) {
            $values[$field] = $_COOKIE[$field . '_value'] ?? '';
        }
        $values['langs'] = isset($_COOKIE['langs_value']) ? unserialize($_COOKIE['langs_value']) : [];
    }
    
    $savedMessages = $messages;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрационная анкета</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .nav-buttons { text-align: right; margin-bottom: 20px; display: flex; gap: 10px; justify-content: flex-end; flex-wrap: wrap; }
        .btn-vacancies { background: #2d6a4f; color: white; padding: 8px 20px; border-radius: 30px; text-decoration: none; font-weight: 600; font-size: 14px; }
        .btn-vacancies:hover { background: #1b4d3e; }
        .auth-btn-login, .auth-btn-admin { background: linear-gradient(135deg, #2d6a4f 0%, #40916c 100%); color: white; padding: 8px 20px; border-radius: 30px; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-block; }
        .auth-btn-logout { background: #e9ecef; color: #2d6a4f; padding: 8px 20px; border-radius: 30px; text-decoration: none; font-weight: 600; font-size: 14px; }
        .loading { opacity: 0.5; pointer-events: none; }
        .error-message { color: #e63946; font-size: 12px; margin-top: 5px; display: block; }
        input.error, select.error, textarea.error { border-color: #e63946; background-color: #ffe6e6; }
        .api-message { animation: slideIn 0.3s ease; margin-bottom: 10px; }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .error-block { background: #ffe6e6; color: #c1121f; padding: 12px; border-radius: 8px; }
        .success { background: #d8f3dc; color: #1b4332; padding: 12px; border-radius: 8px; border-left: 4px solid #40916c; }
    </style>
</head>
<body>
<div class="container">
    <div class="nav-buttons">
        <a href="vacancies.php" class="btn-vacancies">Вакансии</a>
        <?php if (!$is_authenticated && empty($values['fio'])): ?>
            <a href="login.php" class="auth-btn-login">Войти для редактирования</a>
            <a href="admin.php" class="auth-btn-admin">Войти как администратор</a>
        <?php elseif ($is_authenticated): ?>
            <a href="logout.php" class="auth-btn-logout">Выйти</a>
        <?php endif; ?>
    </div>

    <h1>Регистрационная анкета</h1>

    <div id="messages">
        <?php if (!empty($savedMessages)): ?>
            <?php foreach ($savedMessages as $msg): ?>
                <?php echo $msg; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <form id="mainForm">
        <div class="form-group">
            <label class="required">ФИО</label>
            <input type="text" name="fio" id="fio" value="<?php echo htmlspecialchars($values['fio'] ?? ''); ?>">
            <span class="error-message" id="fio_error"></span>
        </div>

        <div class="form-group">
            <label class="required">Телефон</label>
            <input type="tel" name="phone" id="phone" value="<?php echo htmlspecialchars($values['phone'] ?? ''); ?>">
            <span class="error-message" id="phone_error"></span>
        </div>

        <div class="form-group">
            <label class="required">Email</label>
            <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($values['email'] ?? ''); ?>">
            <span class="error-message" id="email_error"></span>
        </div>

        <div class="form-group">
            <label class="required">Дата рождения</label>
            <input type="date" name="birthdate" id="birthdate" value="<?php echo htmlspecialchars($values['birthdate'] ?? ''); ?>" max="<?php echo date('Y-m-d'); ?>">
            <span class="error-message" id="birthdate_error"></span>
            <small>Не может быть в будущем</small>
        </div>

        <div class="form-group">
            <label class="required">Пол</label>
            <div class="radio-group">
                <label><input type="radio" name="gender" value="male" <?php echo (($values['gender'] ?? '') == 'male') ? 'checked' : ''; ?>> Мужской</label>
                <label><input type="radio" name="gender" value="female" <?php echo (($values['gender'] ?? '') == 'female') ? 'checked' : ''; ?>> Женский</label>
            </div>
            <span class="error-message" id="gender_error"></span>
        </div>

        <div class="form-group">
            <label class="required">Любимый язык программирования</label>
            <select name="langs[]" id="langs" multiple size="6">
                <?php 
                $lang_list = ['pascal', 'c', 'c++', 'javascript', 'php', 'python', 'java', 'haskell', 'clojure', 'prolog', 'scala', 'go'];
                $lang_display = ['pascal'=>'Pascal','c'=>'C','c++'=>'C++','javascript'=>'JavaScript','php'=>'PHP','python'=>'Python','java'=>'Java','haskell'=>'Haskell','clojure'=>'Clojure','prolog'=>'Prolog','scala'=>'Scala','go'=>'Go'];
                $selected_langs = $values['langs'] ?? [];
                foreach ($lang_list as $lang): 
                    $selected = in_array($lang, $selected_langs) ? 'selected' : '';
                ?>
                    <option value="<?php echo $lang; ?>" <?php echo $selected; ?>><?php echo $lang_display[$lang]; ?></option>
                <?php endforeach; ?>
            </select>
            <small>Зажмите Ctrl (Cmd) для выбора нескольких</small>
            <span class="error-message" id="langs_error"></span>
        </div>

        <div class="form-group">
            <label>Биография</label>
            <textarea name="bio" id="bio" rows="5"><?php echo htmlspecialchars($values['bio'] ?? ''); ?></textarea>
            <span class="error-message" id="bio_error"></span>
        </div>

        <div class="form-group checkbox-group">
            <label><input type="checkbox" name="contract" id="contract" <?php echo (($values['contract'] ?? '') == 'on') ? 'checked' : ''; ?>> Я ознакомлен с контрактом</label>
            <span class="error-message" id="contract_error"></span>
        </div>

        <button type="submit" id="submitBtn"><?php echo $is_authenticated ? 'Обновить' : 'Сохранить'; ?></button>
    </form>
</div>

<script>
(function() {
    const form = document.getElementById('mainForm');
    const submitBtn = document.getElementById('submitBtn');
    const isAuthenticated = <?php echo $is_authenticated ? 'true' : 'false'; ?>;
    const messagesDiv = document.getElementById('messages');
    
    function showMessage(text, isError = false) {
        const className = isError ? 'error-block' : 'success';
        const html = `<div class="${className} api-message">${text}</div>`;
        messagesDiv.insertAdjacentHTML('beforeend', html);
        setTimeout(() => {
            const msg = messagesDiv.querySelector('.api-message:last-child');
            if (msg) msg.remove();
        }, 10000);
    }
    
    function clearErrors() {
        document.querySelectorAll('.error-message').forEach(el => el.textContent = '');
        document.querySelectorAll('input.error, select.error, textarea.error').forEach(el => {
            el.classList.remove('error');
        });
    }
    
    function showErrors(errors) {
        for (const [field, message] of Object.entries(errors)) {
            const errorSpan = document.getElementById(field + '_error');
            if (errorSpan) errorSpan.textContent = message;
            if (field === 'langs') {
                const select = document.getElementById('langs');
                if (select) select.classList.add('error');
            } else if (field === 'contract') {
                const checkbox = document.getElementById('contract');
                if (checkbox) checkbox.parentElement?.classList.add('error');
            } else {
                const input = document.querySelector(`[name="${field}"]`);
                if (input) input.classList.add('error');
            }
        }
    }
    
    function getFormData() {
        const formData = new FormData(form);
        const data = {};
        for (let [key, value] of formData.entries()) {
            if (key === 'langs[]') {
                if (!data['langs']) data['langs'] = [];
                data['langs'].push(value);
            } else {
                data[key] = value;
            }
        }
        if (!data['langs']) data['langs'] = [];
        return data;
    }
    
    async function submitForm(event) {
        event.preventDefault();
        
        clearErrors();
        submitBtn.disabled = true;
        submitBtn.textContent = isAuthenticated ? 'Обновление...' : 'Отправка...';
        form.classList.add('loading');
        
        const data = getFormData();
        const method = isAuthenticated ? 'PUT' : 'POST';
        
        try {
            const response = await fetch('api.php', {
                method: method,
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            });
            
            const result = await response.json();
            
            if (result.success) {
                if (!isAuthenticated && result.login && result.password) {
                    // Показываем логин и пароль, НЕ делаем редирект
                    showMessage(`✅ Регистрация успешна!\n\nЛогин: ${result.login}\nПароль: ${result.password}\n\nСохраните эти данные для входа!`);
                    // Очищаем форму
                    form.reset();
                } else if (isAuthenticated) {
                    showMessage(result.message || 'Данные успешно обновлены!');
                } else {
                    showMessage(result.message || 'Данные успешно сохранены!');
                }
                submitBtn.disabled = false;
                submitBtn.textContent = isAuthenticated ? 'Обновить' : 'Сохранить';
                form.classList.remove('loading');
            } else {
                if (result.errors) {
                    showErrors(result.errors);
                    showMessage('Пожалуйста, исправьте ошибки в форме', true);
                } else {
                    showMessage(result.error || 'Произошла ошибка', true);
                }
                submitBtn.disabled = false;
                submitBtn.textContent = isAuthenticated ? 'Обновить' : 'Сохранить';
                form.classList.remove('loading');
            }
        } catch (error) {
            console.error('Error:', error);
            showMessage('Ошибка соединения. Попробуйте обновить страницу.', true);
            submitBtn.disabled = false;
            submitBtn.textContent = isAuthenticated ? 'Обновить' : 'Сохранить';
            form.classList.remove('loading');
        }
    }
    
    form.addEventListener('submit', submitForm);
})();
</script>
</body>
</html>
