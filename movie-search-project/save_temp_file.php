<?php
// save_temp_file.php
header('Content-Type: application/json; charset=utf-8');

// Включаем обработку ошибок
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Проверяем метод запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Получаем данные из JSON
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'Неверный JSON']);
        exit;
    }
    
    $content = $data['content'] ?? '';
    $originalFilename = $data['filename'] ?? 'movies.txt';
    
    if (empty($content)) {
        echo json_encode(['success' => false, 'message' => 'Пустое содержание файла']);
        exit;
    }
    
    // Создаем временную директорию, если её нет
    if (!is_dir('temp_files')) {
        mkdir('temp_files', 0777, true);
    }
    
    // Генерируем уникальное имя файла
    $tempFilename = 'temp_files/' . uniqid('movie_parser_', true) . '_' . preg_replace('/[^\w\-\.]/', '_', $originalFilename);
    
    // Сохраняем файл
    if (file_put_contents($tempFilename, $content)) {
        echo json_encode([
            'success' => true,
            'filename' => $tempFilename,
            'message' => 'Файл успешно сохранен'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка сохранения файла']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Метод не поддерживается']);
}
?>