<?php
// parser.php - РАБОЧИЙ ПАРСЕР
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Включаем search_engine.php который загрузит все API
require_once 'search_engine.php';

class BatchMovieParser {
    private $maxThreads = 3;
    private $searchLog = [];
    
    public function parseFromFile($filename, $threads = 3) {
        $this->maxThreads = min($threads, 5);
        
        $this->addLog("📁 Начинаем парсинг из файла: " . $filename);
        
        if (!file_exists($filename)) {
            return [
                'success' => false, 
                'message' => 'Файл не найден: ' . $filename,
                'log' => $this->searchLog
            ];
        }
        
        $content = file_get_contents($filename);
        $lines = array_filter(array_map('trim', explode("\n", $content)));
        
        $this->addLog("📊 Найдено строк для обработки: " . count($lines));
        
        if (empty($lines)) {
            return [
                'success' => false,
                'message' => 'Файл пустой',
                'log' => $this->searchLog
            ];
        }
        
        $results = [];
        $total = count($lines);
        
        // Создаем папку для результатов
        if (!is_dir('parsed_results')) {
            mkdir('parsed_results', 0755, true);
        }
        
        // Последовательная обработка (надежнее)
        foreach ($lines as $index => $line) {
            $progress = round(($index + 1) / $total * 100);
            $this->addLog("⏳ Обработка " . ($index + 1) . "/$total ($progress%): " . $line);
            
            $result = $this->searchMovie($line);
            if ($result) {
                $results[] = $result;
            }
            
            // Пауза между запросами
            if ($index < $total - 1) {
                sleep(1);
            }
        }
        
        // Сохраняем результаты
        $savedFiles = $this->saveResultsToFile($results);
        
        return [
            'success' => true,
            'total' => $total,
            'parsed' => count($results),
            'results' => $results,
            'files' => $savedFiles,
            'log' => $this->searchLog
        ];
    }
    
    public function parseFromText($text, $threads = 3) {
        $this->maxThreads = min($threads, 5);
        
        $this->addLog("📝 Начинаем парсинг из текста");
        
        $lines = array_filter(array_map('trim', explode("\n", $text)));
        
        $this->addLog("📊 Найдено строк для обработки: " . count($lines));
        
        if (empty($lines)) {
            return [
                'success' => false,
                'message' => 'Текст пустой',
                'log' => $this->searchLog
            ];
        }
        
        $results = [];
        $total = count($lines);
        
        // Создаем папку для результатов
        if (!is_dir('parsed_results')) {
            mkdir('parsed_results', 0755, true);
        }
        
        // Последовательная обработка
        foreach ($lines as $index => $line) {
            $progress = round(($index + 1) / $total * 100);
            $this->addLog("⏳ Обработка " . ($index + 1) . "/$total ($progress%): " . $line);
            
            $result = $this->searchMovie($line);
            if ($result) {
                $results[] = $result;
            }
            
            // Пауза между запросами
            if ($index < $total - 1) {
                sleep(1);
            }
        }
        
        // Сохраняем результаты
        $savedFiles = $this->saveResultsToFile($results);
        
        return [
            'success' => true,
            'total' => $total,
            'parsed' => count($results),
            'results' => $results,
            'files' => $savedFiles,
            'log' => $this->searchLog
        ];
    }
    
    private function searchMovie($query) {
        try {
            $searchEngine = new MovieSearchEngine();
            $result = $searchEngine->search($query, 'ru');
            
            if ($result['success']) {
                $this->addLog("✅ Найден: " . ($result['data']['title'] ?? $query));
                return $result['data'];
            } else {
                $this->addLog("❌ Не найден: $query - " . $result['message']);
                return [
                    'query' => $query,
                    'error' => $result['message'],
                    'found' => false
                ];
            }
        } catch (Exception $e) {
            $this->addLog("🚨 Ошибка при поиске '$query': " . $e->getMessage(), 'error');
            return [
                'query' => $query,
                'error' => $e->getMessage(),
                'found' => false
            ];
        }
    }
    
    private function saveResultsToFile($results) {
        $timestamp = date('Y-m-d_H-i-s');
        $savedFiles = [];
        
        // Сохраняем JSON
        $jsonFilename = "parsed_results/movies_{$timestamp}.json";
        $jsonData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'total' => count($results),
            'successful' => count(array_filter($results, function($r) {
                return isset($r['title']) && !empty($r['title']);
            })),
            'movies' => $results
        ];
        
        if (file_put_contents($jsonFilename, json_encode($jsonData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT))) {
            $savedFiles['json'] = $jsonFilename;
            $this->addLog("💾 JSON сохранен: " . $jsonFilename);
        }
        
        // Сохраняем CSV
        $csvFilename = "parsed_results/movies_{$timestamp}.csv";
        if ($this->saveToCSV($results, $csvFilename)) {
            $savedFiles['csv'] = $csvFilename;
        }
        
        return $savedFiles;
    }
    
    private function saveToCSV($results, $filename) {
        $csvData = [];
        $headers = [
            'Title', 'Year', 'TMDB Rating', 'IMDb Rating', 'Kinopoisk Rating',
            'Rotten Tomatoes', 'Metacritic', 'TMDB ID', 'IMDb ID', 
            'Kinopoisk ID', 'Genres', 'Country', 'Director'
        ];
        
        $csvData[] = $headers;
        
        foreach ($results as $movie) {
            if (isset($movie['title']) && $movie['title']) {
                $row = [
                    $movie['title'] ?? '',
                    $movie['year'] ?? '',
                    $movie['ratings']['tmdb'] ?? '',
                    $movie['ratings']['imdb'] ?? '',
                    $movie['ratings']['kinopoisk'] ?? '',
                    $movie['ratings']['rotten_tomatoes'] ?? '',
                    $movie['ratings']['metacritic'] ?? '',
                    $movie['ids']['tmdb'] ?? '',
                    $movie['ids']['imdb'] ?? '',
                    $movie['ids']['kinopoisk'] ?? '',
                    is_array($movie['genres']) ? implode('; ', $movie['genres']) : ($movie['genres'] ?? ''),
                    $movie['country'] ?? '',
                    $movie['director'] ?? ''
                ];
                $csvData[] = $row;
            }
        }
        
        // Записываем CSV
        $fp = fopen($filename, 'w');
        foreach ($csvData as $row) {
            fputcsv($fp, $row);
        }
        fclose($fp);
        
        $this->addLog("📊 CSV сохранен: " . $filename);
        return true;
    }
    
    private function addLog($message, $type = "info") {
        $logEntry = [
            'time' => date('H:i:s'),
            'message' => $message,
            'type' => $type
        ];
        $this->searchLog[] = $logEntry;
        
        // Выводим в реальном времени если это CLI
        if (php_sapi_name() === 'cli') {
            $colors = [
                'info' => "\033[36m",
                'success' => "\033[32m",
                'error' => "\033[31m",
                'warning' => "\033[33m"
            ];
            $reset = "\033[0m";
            
            $color = $colors[$type] ?? $colors['info'];
            echo $color . "[$type] " . $message . $reset . "\n";
        }
    }
}

// Обработка запросов
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'parse_file') {
        $filename = $_POST['filename'] ?? '';
        $threads = intval($_POST['threads'] ?? 3);
        
        $parser = new BatchMovieParser();
        $result = $parser->parseFromFile($filename, $threads);
        
        echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        
    } elseif ($action === 'parse_text') {
        $text = $_POST['text'] ?? '';
        $threads = intval($_POST['threads'] ?? 3);
        
        $parser = new BatchMovieParser();
        $result = $parser->parseFromText($text, $threads);
        
        echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Неизвестное действие',
            'log' => []
        ]);
    }
} else {
    // Простой HTML интерфейс
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Movie Parser</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 20px; }
            textarea { width: 100%; height: 150px; }
            .log { background: #f5f5f5; padding: 10px; margin: 10px 0; height: 300px; overflow-y: auto; }
        </style>
    </head>
    <body>
        <h1>Movie Batch Parser</h1>
        <textarea id="textInput" placeholder="Введите названия фильмов (каждое с новой строки)"></textarea>
        <button onclick="parseText()">Начать парсинг</button>
        <div id="log" class="log"></div>
        <script>
        function parseText() {
            const text = document.getElementById('textInput').value;
            if (!text.trim()) {
                alert('Введите текст для парсинга');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'parse_text');
            formData.append('text', text);
            formData.append('threads', 1);
            
            fetch('parser.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const log = document.getElementById('log');
                log.innerHTML = '';
                
                if (data.success) {
                    log.innerHTML += `<p><strong>Успешно!</strong> Обработано: ${data.parsed}/${data.total}</p>`;
                    log.innerHTML += `<p>Файлы сохранены в папке parsed_results/</p>`;
                } else {
                    log.innerHTML += `<p><strong>Ошибка:</strong> ${data.message}</p>`;
                }
                
                if (data.log) {
                    data.log.forEach(item => {
                        log.innerHTML += `<p>[${item.time}] ${item.message}</p>`;
                    });
                }
            })
            .catch(error => {
                document.getElementById('log').innerHTML = `<p>Ошибка сети: ${error}</p>`;
            });
        }
        </script>
    </body>
    </html>
    <?php
}
?>