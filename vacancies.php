<?php
// Инициализируем переменные
$languages = [];
$vacancies = [];
$error = null;
$selectedLang = $_GET['lang'] ?? 'all';

$db_host = 'localhost';
$db_name = 'u82465';
$db_user = 'u82465';
$db_pass = '3772684';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Удаляем старую таблицу и создаем новую с правильной структурой
    $pdo->exec("DROP TABLE IF EXISTS vacancies");
    $pdo->exec("CREATE TABLE vacancies (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        language VARCHAR(100) NOT NULL,
        company VARCHAR(255),
        salary VARCHAR(100),
        experience VARCHAR(100),
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Добавляем демо-вакансии
    $demoVacancies = [
        ['PHP Developer', 'php', 'IT-Company', '150 000 - 200 000 руб.', 'от 2 лет', 'Разработка высоконагруженных проектов на PHP 8+, знание Laravel/Symfony, MySQL, Redis.'],
        ['JavaScript разработчик', 'javascript', 'WebStudio', '120 000 - 180 000 руб.', 'от 1 года', 'React/Vue.js, Node.js, опыт работы с REST API.'],
        ['Python разработчик', 'python', 'DataLab', '180 000 - 250 000 руб.', 'от 3 лет', 'Разработка бэкенда на Django/FastAPI, работа с ML моделями.'],
        ['Java разработчик', 'java', 'BankSystem', '200 000 - 300 000 руб.', 'от 3 лет', 'Spring Boot, Hibernate, микросервисы, Kafka.'],
        ['C++ разработчик', 'c++', 'GameDev', '180 000 - 280 000 руб.', 'от 2 лет', 'Разработка игр на Unreal Engine, оптимизация кода.'],
        ['Go разработчик', 'go', 'CloudTech', '200 000 - 350 000 руб.', 'от 2 лет', 'Разработка высоконагруженных сервисов, микросервисная архитектура.'],
        ['Pascal разработчик', 'pascal', 'EducationSoft', '80 000 - 120 000 руб.', 'от 1 года', 'Поддержка образовательных систем, Delphi.'],
        ['C# разработчик', 'c', 'SoftCorp', '150 000 - 220 000 руб.', 'от 2 лет', '.NET Core, WPF, базы данных.'],
        ['Haskell разработчик', 'haskell', 'FinTech', '220 000 - 350 000 руб.', 'от 3 лет', 'Функциональное программирование, криптография.'],
        ['Clojure разработчик', 'clojure', 'StartupAI', '200 000 - 300 000 руб.', 'от 2 лет', 'Разработка на Clojure, обработка данных.'],
        ['Scala разработчик', 'scala', 'BigData', '220 000 - 320 000 руб.', 'от 3 лет', 'Apache Spark, Kafka, работа с большими данными.'],
        ['Prolog разработчик', 'prolog', 'AI Lab', '150 000 - 250 000 руб.', 'от 2 лет', 'Искусственный интеллект, экспертные системы.'],
        ['Фронтенд разработчик', 'javascript', 'Creative Agency', '130 000 - 190 000 руб.', 'от 1 года', 'React, TypeScript, Next.js, Tailwind CSS.'],
        ['Fullstack разработчик', 'javascript', 'TechCorp', '170 000 - 250 000 руб.', 'от 3 лет', 'React + Node.js, MongoDB/PostgreSQL, Docker.'],
        ['Senior PHP разработчик', 'php', 'E-commerce', '200 000 - 300 000 руб.', 'от 4 лет', 'Laravel, PostgreSQL, RabbitMQ, высокие нагрузки.'],
    ];
    
    $stmt = $pdo->prepare("INSERT INTO vacancies (title, language, company, salary, experience, description) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($demoVacancies as $vac) {
        $stmt->execute($vac);
    }
    
    // Получаем список всех языков для фильтра
    $langsStmt = $pdo->query("SELECT DISTINCT language FROM vacancies ORDER BY language");
    $languages = $langsStmt->fetchAll();
    
    // Получаем вакансии с фильтром по языку
    if ($selectedLang != 'all') {
        $stmt = $pdo->prepare("SELECT * FROM vacancies WHERE language = ? ORDER BY created_at DESC");
        $stmt->execute([$selectedLang]);
    } else {
        $stmt = $pdo->query("SELECT * FROM vacancies ORDER BY created_at DESC");
    }
    $vacancies = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = $e->getMessage();
}

// Языки для отображения
$langDisplay = [
    'php' => 'PHP', 'javascript' => 'JavaScript', 'python' => 'Python',
    'java' => 'Java', 'c++' => 'C++', 'go' => 'Go', 'pascal' => 'Pascal',
    'c' => 'C#', 'haskell' => 'Haskell', 'clojure' => 'Clojure',
    'scala' => 'Scala', 'prolog' => 'Prolog'
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>IT Вакансии по языкам программирования</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
        }
        
        .header {
            background: linear-gradient(135deg, #2d6a4f 0%, #40916c 100%);
            color: white;
            padding: 30px 0;
            position: relative;
        }
        
        .header-content {
            max-width: 1300px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .header h1 {
            color: white;
            margin-bottom: 5px;
            font-size: 28px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .auth-buttons {
            display: flex;
            gap: 12px;
        }
        
        .auth-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 8px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .auth-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }
        
        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        
        .lang-filter {
            margin-bottom: 40px;
            overflow-x: auto;
            padding-bottom: 10px;
        }
        
        .lang-buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        .lang-btn {
            background: white;
            border: 2px solid #e9ecef;
            padding: 10px 24px;
            border-radius: 40px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
            color: #2d6a4f;
            text-decoration: none;
            display: inline-block;
        }
        
        .lang-btn:hover {
            transform: translateY(-2px);
            border-color: #40916c;
        }
        
        .lang-btn.active {
            background: linear-gradient(135deg, #2d6a4f 0%, #40916c 100%);
            color: white;
            border-color: #2d6a4f;
        }
        
        .vacancies-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 24px;
        }
        
        .vacancy-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
        }
        
        .vacancy-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }
        
        .card-header {
            background: linear-gradient(135deg, #2d6a4f 0%, #40916c 100%);
            color: white;
            padding: 20px;
        }
        
        .card-header h3 {
            font-size: 20px;
            margin-bottom: 8px;
        }
        
        .lang-tag {
            background: rgba(255, 255, 255, 0.2);
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
        }
        
        .card-body {
            padding: 20px;
        }
        
        .company {
            font-weight: bold;
            color: #2d6a4f;
            font-size: 16px;
            margin-bottom: 8px;
        }
        
        .salary {
            color: #52b788;
            font-size: 20px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .experience {
            color: #6c757d;
            font-size: 14px;
            margin-bottom: 12px;
        }
        
        .description {
            color: #495057;
            line-height: 1.5;
            font-size: 14px;
        }
        
        .card-footer {
            padding: 15px 20px;
            border-top: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .btn-apply {
            background: #2d6a4f;
            color: white;
            padding: 8px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: background 0.3s;
            border: none;
            cursor: pointer;
        }
        
        .btn-apply:hover {
            background: #1b4d3e;
        }
        
        .date {
            color: #adb5bd;
            font-size: 12px;
        }
        
        .vacancies-count {
            margin-bottom: 20px;
            color: #6c757d;
            padding: 10px 0;
        }
        
        .no-vacancies {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 16px;
        }
        
        .error-block {
            background: #ffe6e6;
            color: #c1121f;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .vacancies-grid {
                grid-template-columns: 1fr;
            }
            .lang-buttons {
                flex-wrap: wrap;
            }
            .header h1 {
                font-size: 20px;
            }
            .header-content {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            .auth-buttons {
                justify-content: center;
            }
        }
    </style>
    <script>
        function apply(vacancyTitle) {
            alert('Заявка принята');
        }
    </script>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div>
                <h1>IT Вакансии</h1>
                <p>Найди работу по своему языку программирования</p>
            </div>
            <div class="auth-buttons">
                <a href="login.php" class="auth-btn">Войти</a>
                <a href="index.php" class="auth-btn">Зарегистрироваться</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <?php if ($error): ?>
            <div class="error-block">Ошибка: <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <!-- Фильтр по языкам -->
        <div class="lang-filter">
            <div class="lang-buttons">
                <a href="?lang=all" class="lang-btn <?php echo $selectedLang == 'all' ? 'active' : ''; ?>">
                    Все языки
                </a>
                <?php if (!empty($languages)): ?>
                    <?php foreach ($languages as $lang): ?>
                        <a href="?lang=<?php echo $lang['language']; ?>" 
                           class="lang-btn <?php echo $selectedLang == $lang['language'] ? 'active' : ''; ?>">
                            <?php echo $langDisplay[$lang['language']] ?? $lang['language']; ?>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Счетчик вакансий -->
        <div class="vacancies-count">
            Найдено вакансий: <strong><?php echo count($vacancies); ?></strong>
        </div>
        
        <!-- Сетка вакансий -->
        <?php if (!empty($vacancies)): ?>
            <div class="vacancies-grid">
                <?php foreach ($vacancies as $vacancy): ?>
                    <div class="vacancy-card">
                        <div class="card-header">
                            <h3><?php echo htmlspecialchars($vacancy['title']); ?></h3>
                            <span class="lang-tag">
                                <?php echo $langDisplay[$vacancy['language']] ?? $vacancy['language']; ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="company"><?php echo htmlspecialchars($vacancy['company']); ?></div>
                            <div class="salary"><?php echo htmlspecialchars($vacancy['salary']); ?></div>
                            <div class="experience">Опыт: <?php echo htmlspecialchars($vacancy['experience']); ?></div>
                            <div class="description"><?php echo nl2br(htmlspecialchars($vacancy['description'])); ?></div>
                        </div>
                        <div class="card-footer">
                            <button class="btn-apply" onclick="apply('<?php echo htmlspecialchars($vacancy['title']); ?>')">Откликнуться</button>
                            <span class="date"><?php echo date('d.m.Y', strtotime($vacancy['created_at'])); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-vacancies">
                <p>К сожалению, вакансий для этого языка пока нет.</p>
                <p>Зарегистрируйтесь и мы сообщим, когда появятся!</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
