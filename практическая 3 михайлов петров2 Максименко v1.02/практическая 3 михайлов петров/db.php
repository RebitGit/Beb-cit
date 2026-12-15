<?php
// db.php
$db_file = __DIR__ . '/college_bank.sqlite';

try {
    $pdo = new PDO("sqlite:" . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Создаем таблицу со всеми полями, включая avatar
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        bio TEXT DEFAULT '',
        skills TEXT DEFAULT '',
        avatar TEXT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);

    // Автоматически добавляем колонки, если база была создана раньше
    $columns = $pdo->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('bio', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN bio TEXT DEFAULT ''");
    }
    if (!in_array('skills', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN skills TEXT DEFAULT ''");
    }
    if (!in_array('avatar', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN avatar TEXT DEFAULT NULL");
    }

} catch (PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}
?>