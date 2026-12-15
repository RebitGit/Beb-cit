<?php
// dashboard.php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'db.php';

$userId = (int) $_SESSION['user_id'];
$message = '';

// Создаем папку для аватарок
$uploadDir = __DIR__ . '/uploads/avatars/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $skills = trim($_POST['skills'] ?? '');
    $avatarPath = null;

    if (empty($name)) {
        $message = '<div class="alert error">Имя не может быть пустым.</div>';
    } else {
        // --- НОВАЯ ЛОГИКА: Обработка Base64 картинки из редактора ---
        if (!empty($_POST['avatar_base64'])) {
            $base64_string = $_POST['avatar_base64'];
            
            // Отделяем заголовок (data:image/jpeg;base64,) от самого кода
            if (preg_match('/^data:image\/(\w+);base64,/', $base64_string, $type)) {
                $base64_string = substr($base64_string, strpos($base64_string, ',') + 1);
                $type = strtolower($type[1]); // jpg, png, gif

                if (!in_array($type, [ 'jpg', 'jpeg', 'gif', 'png' ])) {
                    $message = '<div class="alert error">Неподдерживаемый формат.</div>';
                } else {
                    // Декодируем Base64 в бинарные данные
                    $decoded_image = base64_decode($base64_string);
                    if ($decoded_image !== false) {
                        // Генерируем имя и сохраняем
                        $newFileName = md5(time() . uniqid()) . '.' . $type;
                        $dest_path = $uploadDir . $newFileName;
                        
                        if (file_put_contents($dest_path, $decoded_image)) {
                            $avatarPath = 'uploads/avatars/' . $newFileName;
                        } else {
                            $message = '<div class="alert error">Ошибка записи файла.</div>';
                        }
                    }
                }
            }
        }

        // Сохранение в базу
        if ($avatarPath) {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, bio = ?, skills = ?, avatar = ? WHERE id = ?");
            $stmt->execute([$name, $bio, $skills, $avatarPath, $userId]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, bio = ?, skills = ? WHERE id = ?");
            $stmt->execute([$name, $bio, $skills, $userId]);
        }
        
        $_SESSION['user_name'] = $name;
        
        if (empty($message)) {
            header('Location: dashboard.php?page=profile&success=1');
            exit;
        }
    }
}

// Получаем данные пользователя
$stmt = $pdo->prepare("SELECT name, email, bio, skills, avatar, created_at FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$page = $_GET['page'] ?? 'main';

if (isset($_GET['success'])) {
    $message = '<div class="alert success">Профиль успешно обновлён!</div>';
}

function renderAvatar($user) {
    if (!empty($user['avatar']) && file_exists(__DIR__ . '/' . $user['avatar'])) {
        return '<img src="' . htmlspecialchars($user['avatar']) . '" alt="Аватар" class="avatar-img">';
    } else {
        $initial = mb_strtoupper(mb_substr($user['name'], 0, 1));
        return '<div class="avatar-placeholder">' . $initial . '</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Личный кабинет - Колледж.Банк</title>
    <link rel="stylesheet" href="style.css">
    
    <!-- Подключаем Cropper.js -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
    
    <style>
        .modal {
            display: none; position: fixed; z-index: 10000; left: 0; top: 0;
            width: 100%; height: 100%; background-color: rgba(0,0,0,0.7);
            align-items: center; justify-content: center;
        }
        .modal-content {
            background-color: #fff; padding: 20px; border-radius: 12px;
            width: 90%; max-width: 500px; text-align: center;
        }
        .img-container {
            max-width: 100%; max-height: 400px; margin-bottom: 20px;
            background: #f8fafc; display: flex; justify-content: center;
        }
        .img-container img { max-width: 100%; max-height: 400px; display: block; }
        .cropper-view-box, .cropper-face { border-radius: 50%; }
    </style>
</head>
<body>
    <div class="container" style="max-width: 600px;">
        
        <?php if ($page === 'main'): ?>
            <h1>Главная страница</h1>
            <div style="text-align: center; margin: 30px 0;">
                <div class="avatar-container" style="width: 80px; height: 80px; margin: 0 auto 15px; font-size: 32px;">
                    <?= renderAvatar($user) ?>
                </div>
                <p style="font-size: 18px;">
                    Добро пожаловать, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>!
                </p>
            </div>
            <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 30px;">
                <a href="dashboard.php?page=profile" class="btn">👤 Мой профиль</a>
                <a href="logout.php" class="btn" style="background-color: #ef4444;">Выйти из системы</a>
            </div>

        <?php elseif ($page === 'profile'): ?>
            <h1 style="margin-bottom: 20px;">Мой профиль</h1>
            <?= $message ?>
            <div class="profile-card">
                <div class="profile-header">
                    <div class="avatar-container"><?= renderAvatar($user) ?></div>
                    <div class="profile-title">
                        <h2><?= htmlspecialchars($user['name']) ?></h2>
                        <p class="email-text"><?= htmlspecialchars($user['email']) ?></p>
                        <p class="date-text">Дата регистрации: <?= htmlspecialchars($user['created_at']) ?></p>
                    </div>
                </div>
                <hr class="divider">
                <div class="profile-body">
                    <div class="info-block">
                        <strong>О себе:</strong>
                        <p><?= nl2br(htmlspecialchars($user['bio'] ?: 'Не заполнено')) ?></p>
                    </div>
                    <div class="info-block">
                        <strong>Навыки:</strong>
                        <p><?= nl2br(htmlspecialchars($user['skills'] ?: 'Не заполнено')) ?></p>
                    </div>
                </div>
            </div>
            <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 20px;">
                <a href="dashboard.php?page=edit" class="btn">✏️ Редактировать профиль</a>
                <a href="dashboard.php" class="btn" style="background-color: #64748b;">На главную</a>
            </div>

        <?php elseif ($page === 'edit'): ?>
            <h1 style="margin-bottom: 20px;">Редактирование</h1>
            <?= $message ?>

            <form id="editForm" action="dashboard.php?page=edit" method="POST">
                <!-- Скрытое поле для Base64 кода картинки -->
                <input type="hidden" name="avatar_base64" id="avatarBase64Input">
                
                <div class="form-group" style="text-align: center;">
                    <label style="margin-bottom: 10px; display: block;">Аватар</label>
                    <div class="avatar-container" style="width: 100px; height: 100px; margin: 0 auto 15px; font-size: 40px;">
                        <?= renderAvatar($user) ?>
                    </div>
                    
                    <label for="avatarInput" class="btn" style="background-color: #e2e8f0; color: #333; cursor: pointer; font-size: 14px; padding: 8px;">
                        Загрузить новое фото
                    </label>
                    <input type="file" id="avatarInput" accept="image/*" style="display: none;">
                    
                    <span id="file-name" style="display: block; margin-top: 5px; font-size: 12px; color: #64748b;"></span>
                </div>

                <div class="form-group" style="margin-top: 25px;">
                    <label for="name">Имя:</label>
                    <input type="text" id="name" name="name" required value="<?= htmlspecialchars($user['name']) ?>">
                </div>
                <div class="form-group">
                    <label for="bio">О себе:</label>
                    <textarea id="bio" name="bio" rows="3" style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-family: inherit; font-size: 16px;"><?= htmlspecialchars($user['bio']) ?></textarea>
                </div>
                <div class="form-group">
                    <label for="skills">Навыки:</label>
                    <textarea id="skills" name="skills" rows="3" style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-family: inherit; font-size: 16px;"><?= htmlspecialchars($user['skills']) ?></textarea>
                </div>
                <button type="submit" class="btn">Сохранить изменения</button>
                <a href="dashboard.php?page=profile" class="btn" style="background-color: #64748b; margin-top: 10px;">Отмена</a>
            </form>

            <!-- Модальное окно редактора -->
            <div id="cropperModal" class="modal">
                <div class="modal-content">
                    <h3 style="margin-bottom: 15px;">Настройте аватар</h3>
                    <div class="img-container">
                        <img id="imageToCrop" src="" alt="Image to crop">
                    </div>
                    <button type="button" id="cropSaveBtn" class="btn">Применить</button>
                    <button type="button" id="cropCancelBtn" class="btn" style="background-color: #64748b; margin-top: 10px;">Отмена</button>
                </div>
            </div>

            <script>
                let cropper;
                const avatarInput = document.getElementById('avatarInput');
                const cropperModal = document.getElementById('cropperModal');
                const imageToCrop = document.getElementById('imageToCrop');
                const cropSaveBtn = document.getElementById('cropSaveBtn');
                const cropCancelBtn = document.getElementById('cropCancelBtn');
                const avatarBase64Input = document.getElementById('avatarBase64Input');
                const fileNameDisplay = document.getElementById('file-name');

                // 1. Выбор файла
                avatarInput.addEventListener('change', function (e) {
                    const files = e.target.files;
                    if (files && files.length > 0) {
                        const file = files[0];
                        const reader = new FileReader();
                        
                        reader.onload = function (event) {
                            imageToCrop.src = event.target.result;
                            cropperModal.style.display = 'flex';
                            
                            if (cropper) cropper.destroy();
                            cropper = new Cropper(imageToCrop, {
                                aspectRatio: 1,
                                viewMode: 1,
                                dragMode: 'move',
                                autoCropArea: 0.8,
                                restore: false,
                                guides: false,
                                center: false,
                                highlight: false,
                                cropBoxMovable: false,
                                cropBoxResizable: false,
                                toggleDragModeOnDblclick: false,
                            });
                        };
                        reader.readAsDataURL(file);
                    }
                });

                // 2. Применение (получаем Base64)
                cropSaveBtn.addEventListener('click', function () {
                    if (cropper) {
                        const canvas = cropper.getCroppedCanvas({
                            width: 300,
                            height: 300,
                        });
                        
                        // Получаем строку Base64 (Data URL)
                        const base64Image = canvas.toDataURL('image/jpeg', 0.9);
                        
                        // Записываем её в скрытое поле формы
                        avatarBase64Input.value = base64Image;
                        
                        fileNameDisplay.textContent = "Фото выбрано и обрезано!";
                        
                        cropperModal.style.display = 'none';
                        cropper.destroy();
                    }
                });

                // 3. Отмена
                cropCancelBtn.addEventListener('click', function () {
                    cropperModal.style.display = 'none';
                    avatarInput.value = '';
                    if (cropper) cropper.destroy();
                });
            </script>
        <?php endif; ?>
    </div>
</body>
</html>