<?php
// search_engine.php - ИСПРАВЛЕННЫЙ И РАБОЧИЙ
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Функция для загрузки API классов
function loadApiClasses() {
    $apiDir = __DIR__ . '/api/';
    $apiFiles = [
        'TMDB.php',
        'OMDb.php', 
        'Wikidata.php',
        'Kinopoisk.php',
        'RottenTomatoes.php',
        'Metacritic.php'
    ];
    
    foreach ($apiFiles as $file) {
        $filePath = $apiDir . $file;
        if (file_exists($filePath)) {
            require_once $filePath;
        } else {
            error_log("API file not found: $filePath");
        }
    }
}

// Загружаем API классы
loadApiClasses();

// Получаем данные запроса
$input = file_get_contents('php://input');
$data = null;

if ($input) {
    $data = json_decode($input, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $data = null;
    }
}

// Если не получили JSON, пробуем POST
if (!$data && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;
}

// Если все еще нет данных, возвращаем ошибку
if (!$data) {
    echo json_encode([
        'success' => false, 
        'message' => 'Неверный формат запроса. Отправьте JSON или форму.',
        'debug' => [
            'method' => $_SERVER['REQUEST_METHOD'],
            'has_input' => !empty($input),
            'has_post' => !empty($_POST)
        ]
    ]);
    exit;
}

$action = $data['action'] ?? '';
$query = trim($data['query'] ?? '');
$lang = $data['lang'] ?? 'ru';

if ($action !== 'search' || empty($query)) {
    echo json_encode([
        'success' => false, 
        'message' => 'Неверный запрос. Укажите action="search" и query.'
    ]);
    exit;
}

try {
    $searchEngine = new MovieSearchEngine();
    $result = $searchEngine->search($query, $lang);
    
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    error_log("Search engine error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Ошибка поиска: ' . $e->getMessage(),
        'debug' => [
            'query' => $query,
            'lang' => $lang,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]
    ]);
}

class MovieSearchEngine {
    private $movieData = [];
    private $processedIds = [];
    private $currentLang = 'ru';
    
    public function __construct() {
        $this->initializeMovieData();
        $this->initializeProcessedIds();
    }
    
    private function initializeMovieData() {
        $this->movieData = [
            'title' => '',
            'title_ru' => '',
            'original_title' => '',
            'year' => '',
            'overview' => '',
            'release_date' => '',
            'runtime' => '',
            'genres' => [],
            'country' => '',
            'language' => '',
            'director' => '',
            'writer' => '',
            'cast' => [],
            'poster' => '',
            'budget' => '',
            'revenue' => '',
            'tagline' => '',
            'rated' => '',
            'awards' => '',
            'age_rating' => '',
            'ratings' => [
                'tmdb' => null,
                'imdb' => null,
                'kinopoisk' => null,
                'rotten_tomatoes' => null,
                'metacritic' => null
            ],
            'ids' => [
                'tmdb' => null,
                'imdb' => null,
                'wikidata' => null,
                'kinopoisk' => null,
                'rotten_tomatoes' => null,
                'metacritic' => null
            ],
            'sources' => [
                'tmdb' => [],
                'omdb' => [],
                'wikidata' => [],
                'kinopoisk' => [],
                'rotten_tomatoes' => [],
                'metacritic' => []
            ],
            'search_log' => [],
            'search_time' => 0
        ];
    }
    
    private function initializeProcessedIds() {
        $this->processedIds = [
            'tmdb' => [],
            'imdb' => [],
            'wikidata' => [],
            'kinopoisk' => [],
            'rotten_tomatoes' => [],
            'metacritic' => []
        ];
    }
    
    public function search($query, $lang = 'ru') {
        $startTime = microtime(true);
        $this->currentLang = $lang;
        $this->initializeMovieData();
        $this->initializeProcessedIds();
        
        try {
            $this->addLog("🚀 Запускаем поиск: " . htmlspecialchars($query));
            $this->addLog("🌍 Язык поиска: " . $lang);
            
            // Определяем тип запроса
            $queryType = $this->detectQueryType($query);
            
            switch ($queryType) {
                case 'imdb':
                    $this->searchByIMDbId($query);
                    break;
                case 'tmdb':
                    $this->searchByTMDBId($query);
                    break;
                case 'kinopoisk':
                    $this->searchByKinopoiskId($query);
                    break;
                case 'wikidata':
                    $this->searchByWikidataId($query);
                    break;
                case 'metacritic':
                    $this->searchByMetacriticId($query);
                    break;
                default:
                    $this->searchByTitle($query);
            }
            
            // Проверяем, нашли ли хоть что-то
            $hasData = !empty($this->movieData['title']) || 
                      !empty($this->movieData['ids']['tmdb']) ||
                      !empty($this->movieData['ids']['imdb']) ||
                      !empty($this->movieData['ids']['kinopoisk']);
            
            if (!$hasData) {
                $this->addLog("❌ Фильм не найден ни в одном источнике", 'error');
                return [
                    'success' => false, 
                    'message' => 'Фильм не найден ни в одном источнике',
                    'log' => $this->movieData['search_log']
                ];
            }
            
            // Рассчитываем время поиска
            $endTime = microtime(true);
            $this->movieData['search_time'] = round($endTime - $startTime, 3);
            
            $this->addLog("🎉 Поиск успешно завершен за {$this->movieData['search_time']} секунд!");
            
            // Сохраняем в файл
            $this->saveToFile();
            
            return [
                'success' => true,
                'data' => $this->movieData
            ];
            
        } catch (Exception $e) {
            $this->addLog("❌ Критическая ошибка: " . $e->getMessage(), 'error');
            return [
                'success' => false,
                'message' => 'Ошибка поиска: ' . $e->getMessage(),
                'log' => $this->movieData['search_log']
            ];
        }
    }
    
    private function detectQueryType($query) {
        if (preg_match('/^tt\d{7,}$/', $query)) {
            return 'imdb';
        } elseif (preg_match('/^\d+$/', $query)) {
            if (strlen($query) < 7) {
                return 'tmdb';
            } else {
                return 'kinopoisk';
            }
        } elseif (preg_match('/^(Q|q)\d+$/', $query)) {
            return 'wikidata';
        } elseif (preg_match('/^(kp|KP)\d+$/i', $query)) {
            return 'kinopoisk';
        } elseif (preg_match('/^mc-\d+$/i', $query)) {
            return 'metacritic';
        } else {
            return 'title';
        }
    }
    
    private function searchByTitle($title) {
        $this->addLog("🔍 Шаг 1: Поиск в TMDB (язык: {$this->currentLang})");
        $tmdbData = $this->searchTMDB($title);
        
        if (!$tmdbData) {
            $this->addLog("⚠️ Фильм не найден в TMDB, пробуем поиск по другим источникам", 'warning');
            
            // Пробуем найти через OMDb
            $omdbData = $this->searchOMDbByTitle($title);
            if ($omdbData && !empty($omdbData['imdb_id'])) {
                $this->addLog("✅ Найден в OMDb, IMDb ID: " . $omdbData['imdb_id']);
                $this->searchByIMDbId($omdbData['imdb_id']);
                return true;
            }
            
            // Пробуем найти через Kinopoisk
            $kinopoiskId = $this->searchKinopoiskIdByTitle($title);
            if ($kinopoiskId) {
                $this->addLog("✅ Найден в Kinopoisk, ID: " . $kinopoiskId);
                $this->searchByKinopoiskId($kinopoiskId);
                return true;
            }
            
            return false;
        }
        
        $this->addLog("✅ Найден в TMDB: " . ($tmdbData['title'] ?? 'Unknown'));
        $this->processTMDBData($tmdbData);
        return true;
    }
    
    private function searchByIMDbId($imdbId) {
        if (in_array($imdbId, $this->processedIds['imdb'])) {
            $this->addLog("⚠️ IMDb ID уже обработан", 'warning');
            return;
        }
        
        $this->processedIds['imdb'][] = $imdbId;
        $this->movieData['ids']['imdb'] = $imdbId;
        
        $this->addLog("🔍 Поиск в TMDB по IMDb ID (язык: {$this->currentLang})");
        $tmdbData = $this->findTMDBByIMDbId($imdbId);
        
        if ($tmdbData) {
            $this->addLog("✅ Найден в TMDB через IMDb ID");
            $this->processTMDBData($tmdbData);
        } else {
            $this->addLog("⚠️ Не найден в TMDB, используем только OMDb", 'warning');
            // Получаем данные напрямую из OMDb
            $omdbData = $this->searchOMDb($imdbId);
            if ($omdbData) {
                $this->processOMDbData($omdbData);
                // Пробуем найти Kinopoisk по названию
                if (!empty($omdbData['title']) && !empty($omdbData['year'])) {
                    $this->findKinopoiskByTitle($omdbData['title'], $omdbData['year']);
                }
            }
        }
    }
    
    private function searchByTMDBId($tmdbId) {
        if (in_array($tmdbId, $this->processedIds['tmdb'])) {
            $this->addLog("⚠️ TMDB ID уже обработан", 'warning');
            return;
        }
        
        $this->processedIds['tmdb'][] = $tmdbId;
        
        $this->addLog("🔍 Получение данных TMDB по ID (язык: {$this->currentLang})");
        $tmdbData = $this->getTMDBDataById($tmdbId);
        
        if ($tmdbData) {
            $this->addLog("✅ Данные TMDB получены");
            $this->processTMDBData($tmdbData);
        }
    }
    
    private function searchByKinopoiskId($kinopoiskId) {
        if (in_array($kinopoiskId, $this->processedIds['kinopoisk'])) {
            $this->addLog("⚠️ Kinopoisk ID уже обработан", 'warning');
            return;
        }
        
        $this->processedIds['kinopoisk'][] = $kinopoiskId;
        $this->movieData['ids']['kinopoisk'] = $kinopoiskId;
        
        $this->addLog("🔍 Получение данных Kinopoisk по ID");
        $kinopoiskData = $this->searchKinopoisk($kinopoiskId);
        
        if ($kinopoiskData) {
            $this->addLog("✅ Данные Kinopoisk получены");
            $this->processKinopoiskData($kinopoiskData);
            
            // Если есть IMDb ID в Kinopoisk, ищем дальше
            if (!empty($kinopoiskData['imdb_id'])) {
                $this->addLog("🔗 IMDb ID найден в Kinopoisk: " . $kinopoiskData['imdb_id']);
                $this->searchByIMDbId($kinopoiskData['imdb_id']);
            }
            
            // Если есть TMDB ID в Kinopoisk, ищем дальше
            if (!empty($kinopoiskData['tmdb_id'])) {
                $this->addLog("🔗 TMDB ID найден в Kinopoisk: " . $kinopoiskData['tmdb_id']);
                $this->searchByTMDBId($kinopoiskData['tmdb_id']);
            }
        } else {
            $this->addLog("❌ Kinopoisk данные не получены", 'error');
        }
    }
    
    private function searchByWikidataId($wikidataId) {
        if (in_array($wikidataId, $this->processedIds['wikidata'])) {
            $this->addLog("⚠️ Wikidata ID уже обработан", 'warning');
            return;
        }
        
        $this->processedIds['wikidata'][] = $wikidataId;
        $this->movieData['ids']['wikidata'] = $wikidataId;
        
        $this->addLog("🔍 Поиск в Wikidata");
        $wikidata = $this->searchWikidata($wikidataId);
        
        if ($wikidata) {
            $this->addLog("✅ Данные Wikidata получены");
            $this->processWikidata($wikidata);
        }
    }
    
    private function searchByMetacriticId($metacriticId) {
        if (in_array($metacriticId, $this->processedIds['metacritic'])) {
            $this->addLog("⚠️ Metacritic ID уже обработан", 'warning');
            return;
        }
        
        $this->processedIds['metacritic'][] = $metacriticId;
        $this->movieData['ids']['metacritic'] = $metacriticId;
        
        $this->addLog("🔍 Получение данных Metacritic");
        $metacriticData = $this->getMetacriticData($metacriticId);
        
        if ($metacriticData) {
            $this->addLog("✅ Данные Metacritic получены");
            $this->processMetacriticData($metacriticData);
            
            // Пробуем найти по названию в других источниках
            if (!empty($metacriticData['title'])) {
                $this->findOtherSourcesByTitle($metacriticData['title'], $metacriticData['year'] ?? '');
            }
        }
    }
    
    private function processTMDBData($tmdbData) {
        $this->movieData['sources']['tmdb'] = $tmdbData;
        
        // Основные данные
        $this->updateIfEmpty('title', $tmdbData['title'] ?? '');
        $this->updateIfEmpty('original_title', $tmdbData['original_title'] ?? '');
        $this->updateIfEmpty('year', substr($tmdbData['release_date'] ?? '', 0, 4) ?: '');
        $this->updateIfEmpty('overview', $tmdbData['overview'] ?? '');
        $this->updateIfEmpty('release_date', $tmdbData['release_date'] ?? '');
        $this->updateIfEmpty('runtime', $tmdbData['runtime'] ?? '');
        
        // Жанры
        if (!empty($tmdbData['genres'])) {
            $this->movieData['genres'] = array_unique(array_merge($this->movieData['genres'], $tmdbData['genres']));
        }
        
        $this->updateIfEmpty('poster', $tmdbData['poster_url'] ?? '');
        $this->updateIfEmpty('budget', $tmdbData['budget'] ?? '');
        $this->updateIfEmpty('revenue', $tmdbData['revenue'] ?? '');
        $this->updateIfEmpty('tagline', $tmdbData['tagline'] ?? '');
        $this->updateIfEmpty('ratings.tmdb', $tmdbData['vote_average'] ?? null);
        $this->updateIfEmpty('ids.tmdb', $tmdbData['id'] ?? null);
        
        // Страна и язык
        if (!empty($tmdbData['production_countries'])) {
            $this->updateIfEmpty('country', is_array($tmdbData['production_countries']) ? 
                implode(', ', $tmdbData['production_countries']) : $tmdbData['production_countries']);
        }
        
        if (!empty($tmdbData['spoken_languages'])) {
            $this->updateIfEmpty('language', is_array($tmdbData['spoken_languages']) ? 
                implode(', ', $tmdbData['spoken_languages']) : $tmdbData['spoken_languages']);
        }
        
        // Режиссер и актеры
        $this->updateIfEmpty('director', $tmdbData['director'] ?? '');
        $this->updateIfEmpty('writer', $tmdbData['writer'] ?? '');
        
        if (!empty($tmdbData['cast'])) {
            $this->movieData['cast'] = array_slice(array_unique(array_merge($this->movieData['cast'], $tmdbData['cast'])), 0, 10);
        }
        
        // Шаг 2: Если есть IMDb ID, ищем в OMDb
        if (!empty($tmdbData['imdb_id'])) {
            $this->addLog("🔍 Шаг 2: IMDb ID найден: " . $tmdbData['imdb_id']);
            $this->searchOMDb($tmdbData['imdb_id']);
        }
        
        // Шаг 4: Если есть Wikidata ID, ищем там
        if (!empty($tmdbData['wikidata_id'])) {
            $this->addLog("🔍 Шаг 4: Wikidata ID найден: " . $tmdbData['wikidata_id']);
            $this->searchByWikidataId($tmdbData['wikidata_id']);
        } else {
            // Пробуем найти Wikidata по названию
            $this->findWikidataByTitle($tmdbData['title'] ?? '', $this->movieData['year'] ?? '');
        }
        
        // Шаг 5: Ищем Kinopoisk
        $this->findKinopoiskByTitle($tmdbData['title'] ?? '', $this->movieData['year'] ?? '');
        
        // Шаг 6: Ищем Metacritic
        $this->findMetacriticByTitle($tmdbData['title'] ?? '', $this->movieData['year'] ?? '');
    }
    
    private function processOMDbData($omdbData) {
        $this->movieData['sources']['omdb'] = $omdbData;
        
        // Рейтинги
        $this->updateIfEmpty('ratings.imdb', $omdbData['imdb_rating'] ?? null);
        $this->updateIfEmpty('ratings.metacritic', $omdbData['metascore'] ?? null);
        $this->updateIfEmpty('ratings.rotten_tomatoes', $omdbData['tomato_meter'] ?? null);
        
        // Дополнительные данные
        $this->updateIfEmpty('director', $omdbData['director'] ?? '');
        $this->updateIfEmpty('writer', $omdbData['writer'] ?? '');
        
        if (!empty($omdbData['actors_array'])) {
            $this->movieData['cast'] = array_slice(array_unique(array_merge($this->movieData['cast'], $omdbData['actors_array'])), 0, 10);
        }
        
        $this->updateIfEmpty('country', $omdbData['country'] ?? '');
        $this->updateIfEmpty('language', $omdbData['language'] ?? '');
        $this->updateIfEmpty('rated', $omdbData['rated'] ?? '');
        $this->updateIfEmpty('awards', $omdbData['awards'] ?? '');
        $this->updateIfEmpty('runtime', $omdbData['runtime'] ?? '');
        
        $this->updateIfEmpty('title', $omdbData['title'] ?? '');
        $this->updateIfEmpty('year', $omdbData['year'] ?? '');
        
        if (empty($this->movieData['poster']) && !empty($omdbData['poster']) && $omdbData['poster'] !== 'N/A') {
            $this->movieData['poster'] = $omdbData['poster'];
        }
        
        // Если нашли Rotten Tomatoes ID
        if (!empty($omdbData['rotten_tomatoes_id'])) {
            $this->updateIfEmpty('ids.rotten_tomatoes', $omdbData['rotten_tomatoes_id']);
            $this->addLog("🍅 Rotten Tomatoes ID найден: " . $omdbData['rotten_tomatoes_id']);
            $this->searchRottenTomatoes($omdbData['rotten_tomatoes_id']);
        } elseif (!empty($omdbData['tomato_meter'])) {
            // Если есть рейтинг, но нет ID, пробуем найти по названию
            $this->findRottenTomatoesByTitle($omdbData['title'] ?? '', $omdbData['year'] ?? '');
        }
        
        // Если есть Metascore, но нет данных Metacritic
        if (!empty($omdbData['metascore']) && empty($this->movieData['sources']['metacritic'])) {
            $this->findMetacriticByTitle($omdbData['title'] ?? '', $omdbData['year'] ?? '');
        }
    }
    
    private function processKinopoiskData($kinopoiskData) {
        $this->movieData['sources']['kinopoisk'] = $kinopoiskData;
        
        // Русское название
        if (!empty($kinopoiskData['title_ru'])) {
            $this->movieData['title_ru'] = $kinopoiskData['title_ru'];
            if ($this->currentLang === 'ru' && empty($this->movieData['title'])) {
                $this->movieData['title'] = $kinopoiskData['title_ru'];
            }
        }
        
        // Английское название
        if (!empty($kinopoiskData['title_en']) && empty($this->movieData['title'])) {
            $this->movieData['title'] = $kinopoiskData['title_en'];
        }
        
        // Оригинальное название
        if (!empty($kinopoiskData['title_original']) && empty($this->movieData['original_title'])) {
            $this->movieData['original_title'] = $kinopoiskData['title_original'];
        }
        
        // Рейтинг Кинопоиска
        $this->updateIfEmpty('ratings.kinopoisk', $kinopoiskData['rating_kp'] ?? null);
        
        // IMDb рейтинг из Kinopoisk
        if (!empty($kinopoiskData['rating_imdb']) && empty($this->movieData['ratings']['imdb'])) {
            $this->movieData['ratings']['imdb'] = $kinopoiskData['rating_imdb'];
        }
        
        // Дополняем данные
        $this->updateIfEmpty('year', $kinopoiskData['year'] ?? '');
        $this->updateIfEmpty('runtime', $kinopoiskData['film_length'] ?? '');
        $this->updateIfEmpty('country', !empty($kinopoiskData['countries']) ? 
            (is_array($kinopoiskData['countries']) ? implode(', ', $kinopoiskData['countries']) : $kinopoiskData['countries']) : '');
        
        if (!empty($kinopoiskData['genres'])) {
            $this->movieData['genres'] = array_unique(array_merge($this->movieData['genres'], $kinopoiskData['genres']));
        }
        
        $this->updateIfEmpty('overview', $kinopoiskData['description'] ?? '');
        
        if (empty($this->movieData['poster']) && !empty($kinopoiskData['poster_url'])) {
            $this->movieData['poster'] = $kinopoiskData['poster_url'];
        }
        
        // Если нашли IMDb ID в Kinopoisk, но не обрабатывали
        if (!empty($kinopoiskData['imdb_id']) && empty($this->movieData['ids']['imdb'])) {
            $this->movieData['ids']['imdb'] = $kinopoiskData['imdb_id'];
            $this->addLog("🔗 IMDb ID найден в Kinopoisk: " . $kinopoiskData['imdb_id']);
            if (!in_array($kinopoiskData['imdb_id'], $this->processedIds['imdb'])) {
                $this->searchByIMDbId($kinopoiskData['imdb_id']);
            }
        }
        
        // Если нашли TMDB ID в Kinopoisk, но не обрабатывали
        if (!empty($kinopoiskData['tmdb_id']) && empty($this->movieData['ids']['tmdb'])) {
            $this->movieData['ids']['tmdb'] = $kinopoiskData['tmdb_id'];
            $this->addLog("🔗 TMDB ID найден в Kinopoisk: " . $kinopoiskData['tmdb_id']);
            if (!in_array($kinopoiskData['tmdb_id'], $this->processedIds['tmdb'])) {
                $this->searchByTMDBId($kinopoiskData['tmdb_id']);
            }
        }
    }
    
    private function processWikidata($wikidata) {
        $this->movieData['sources']['wikidata'] = $wikidata;
        
        // Извлекаем все ID из Wikidata
        $foundIds = [];
        
        $idMap = [
            'imdb_id' => 'imdb',
            'kinopoisk_id' => 'kinopoisk',
            'rotten_tomatoes_id' => 'rotten_tomatoes',
            'tmdb_id' => 'tmdb',
            'metacritic_id' => 'metacritic'
        ];
        
        foreach ($idMap as $wikidataKey => $ourKey) {
            if (!empty($wikidata[$wikidataKey]) && empty($this->movieData['ids'][$ourKey])) {
                $foundIds[$ourKey] = $wikidata[$wikidataKey];
                $this->addLog("🔗 Найден $ourKey ID в Wikidata: " . $wikidata[$wikidataKey]);
            }
        }
        
        // Обрабатываем найденные ID
        foreach ($foundIds as $type => $id) {
            if (!in_array($id, $this->processedIds[$type] ?? [])) {
                switch ($type) {
                    case 'imdb':
                        $this->searchByIMDbId($id);
                        break;
                    case 'kinopoisk':
                        $this->searchByKinopoiskId($id);
                        break;
                    case 'rotten_tomatoes':
                        $this->searchRottenTomatoes($id);
                        break;
                    case 'tmdb':
                        $this->searchByTMDBId($id);
                        break;
                    case 'metacritic':
                        $this->searchByMetacriticId($id);
                        break;
                }
            }
        }
    }
    
    private function processMetacriticData($metacriticData) {
        $this->movieData['sources']['metacritic'] = $metacriticData;
        
        // Рейтинг Metacritic
        $this->updateIfEmpty('ratings.metacritic', $metacriticData['metascore'] ?? null);
        
        // Дополняем данные
        $this->updateIfEmpty('title', $metacriticData['title'] ?? '');
        $this->updateIfEmpty('year', $metacriticData['year'] ?? '');
        $this->updateIfEmpty('overview', $metacriticData['summary'] ?? '');
        $this->updateIfEmpty('release_date', $metacriticData['release_date'] ?? '');
        $this->updateIfEmpty('runtime', $metacriticData['runtime'] ?? '');
        
        if (!empty($metacriticData['genres'])) {
            $this->movieData['genres'] = array_unique(array_merge($this->movieData['genres'], $metacriticData['genres']));
        }
    }
    
    private function updateIfEmpty($key, $value) {
        if (empty($value)) return;
        
        $keys = explode('.', $key);
        $current = &$this->movieData;
        
        foreach ($keys as $k) {
            if (!isset($current[$k])) {
                $current[$k] = null;
            }
            $current = &$current[$k];
        }
        
        if (empty($current)) {
            $current = $value;
        }
    }
    
    private function findKinopoiskByTitle($title, $year = '') {
        if (empty($title) || !empty($this->movieData['ids']['kinopoisk'])) {
            return;
        }
        
        $this->addLog("🔍 Поиск Kinopoisk по названию: " . $title);
        $kinopoiskId = $this->searchKinopoiskIdByTitle($title, $year);
        
        if ($kinopoiskId) {
            $this->addLog("✅ Kinopoisk найден по названию: ID " . $kinopoiskId);
            $this->searchByKinopoiskId($kinopoiskId);
        } else {
            $this->addLog("⚠️ Kinopoisk не найден по названию", 'warning');
        }
    }
    
    private function findWikidataByTitle($title, $year = '') {
        if (empty($title) || !empty($this->movieData['ids']['wikidata'])) {
            return;
        }
        
        $this->addLog("🔍 Поиск Wikidata по названию: " . $title);
        $wikidataId = $this->searchWikidataIdByTitle($title, $year);
        
        if ($wikidataId) {
            $this->addLog("✅ Wikidata найден по названию: ID " . $wikidataId);
            $this->searchByWikidataId($wikidataId);
        }
    }
    
    private function findMetacriticByTitle($title, $year = '') {
        if (empty($title) || !empty($this->movieData['ids']['metacritic'])) {
            return;
        }
        
        $this->addLog("🔍 Поиск Metacritic по названию: " . $title);
        $metacriticData = $this->searchMetacriticByTitle($title, $year);
        
        if ($metacriticData) {
            $this->addLog("✅ Metacritic найден по названию");
            $this->processMetacriticData($metacriticData);
            
            if (!empty($metacriticData['id'])) {
                $this->movieData['ids']['metacritic'] = $metacriticData['id'];
            }
        } else {
            $this->addLog("⚠️ Metacritic не найден по названию", 'warning');
        }
    }
    
    private function findRottenTomatoesByTitle($title, $year = '') {
        if (empty($title) || !empty($this->movieData['ids']['rotten_tomatoes'])) {
            return;
        }
        
        $this->addLog("🔍 Поиск Rotten Tomatoes по названию: " . $title);
        $rtData = $this->searchRottenTomatoesByTitle($title, $year);
        
        if ($rtData) {
            $this->addLog("✅ Rotten Tomatoes найден по названию");
            $this->movieData['sources']['rotten_tomatoes'] = $rtData;
            
            if (!empty($rtData['rating'])) {
                $this->movieData['ratings']['rotten_tomatoes'] = $rtData['rating'];
            }
            
            if (!empty($rtData['id'])) {
                $this->movieData['ids']['rotten_tomatoes'] = $rtData['id'];
            }
        }
    }
    
    private function findOtherSourcesByTitle($title, $year = '') {
        if (empty($title)) return;
        
        // Ищем в TMDB
        if (empty($this->movieData['ids']['tmdb'])) {
            $this->addLog("🔍 Поиск TMDB по названию из других источников: " . $title);
            $tmdbData = $this->searchTMDB($title);
            if ($tmdbData) {
                $this->addLog("✅ TMDB найден по названию");
                $this->processTMDBData($tmdbData);
            }
        }
        
        // Ищем в Kinopoisk
        if (empty($this->movieData['ids']['kinopoisk'])) {
            $this->findKinopoiskByTitle($title, $year);
        }
    }
    
    private function searchRottenTomatoes($rtId) {
        if (in_array($rtId, $this->processedIds['rotten_tomatoes'])) {
            return;
        }
        
        $this->processedIds['rotten_tomatoes'][] = $rtId;
        $this->movieData['ids']['rotten_tomatoes'] = $rtId;
        
        $this->addLog("🔍 Поиск в Rotten Tomatoes");
        $rtData = $this->getRottenTomatoesData($rtId);
        
        if ($rtData) {
            $this->addLog("✅ Данные Rotten Tomatoes получены");
            $this->movieData['sources']['rotten_tomatoes'] = $rtData;
            
            if (!empty($rtData['rating'])) {
                $this->movieData['ratings']['rotten_tomatoes'] = $rtData['rating'];
            }
        }
    }
    
    private function searchOMDb($imdbId) {
        $this->addLog("🔍 Шаг 3: Поиск в OMDb");
        $omdbData = $this->getOMDbData($imdbId);
        
        if ($omdbData) {
            $this->addLog("✅ Данные OMDb получены");
            $this->processOMDbData($omdbData);
        }
    }
    
    private function saveToFile() {
        // Создаем директорию, если ее нет
        if (!is_dir('search_results')) {
            if (!mkdir('search_results', 0755, true)) {
                $this->addLog("❌ Не удалось создать директорию search_results", 'error');
                return;
            }
        }
        
        // Формируем имя файла
        $title = $this->movieData['title'] ?: 'unknown';
        $title = preg_replace('/[^\w\s-]/', '', $title);
        $title = preg_replace('/\s+/', '_', $title);
        $filename = $title . '_' . date('Y-m-d_H-i-s') . '.json';
        
        // Сохраняем данные
        $filepath = 'search_results/' . $filename;
        $jsonData = json_encode($this->movieData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        
        if (file_put_contents($filepath, $jsonData)) {
            $this->addLog("💾 Данные сохранены в файл: " . $filename);
        } else {
            $this->addLog("❌ Ошибка сохранения файла", 'error');
        }
    }
    
    // ===== API МЕТОДЫ =====
    
    private function searchTMDB($query) {
        try {
            $tmdb = new TMDB();
            return $tmdb->searchMovie($query, $this->currentLang);
        } catch (Exception $e) {
            $this->addLog("❌ Ошибка TMDB: " . $e->getMessage(), 'error');
            return null;
        }
    }
    
    private function getTMDBDataById($tmdbId) {
        try {
            $tmdb = new TMDB();
            return $tmdb->getMovieDetails($tmdbId, $this->currentLang);
        } catch (Exception $e) {
            $this->addLog("❌ Ошибка TMDB: " . $e->getMessage(), 'error');
            return null;
        }
    }
    
    private function findTMDBByIMDbId($imdbId) {
        try {
            $tmdb = new TMDB();
            return $tmdb->findByIMDbId($imdbId, $this->currentLang);
        } catch (Exception $e) {
            $this->addLog("❌ Ошибка TMDB: " . $e->getMessage(), 'error');
            return null;
        }
    }
    
    private function getOMDbData($imdbId) {
        try {
            $omdb = new OMDb();
            return $omdb->getByImdbId($imdbId);
        } catch (Exception $e) {
            $this->addLog("❌ Ошибка OMDb: " . $e->getMessage(), 'error');
            return null;
        }
    }
    
    private function searchOMDbByTitle($title) {
        try {
            $omdb = new OMDb();
            return $omdb->getByTitle($title);
        } catch (Exception $e) {
            $this->addLog("❌ Ошибка OMDb: " . $e->getMessage(), 'error');
            return null;
        }
    }
    
    private function searchWikidata($wikidataId) {
        try {
            $wikidata = new Wikidata();
            return $wikidata->getEntity($wikidataId);
        } catch (Exception $e) {
            $this->addLog("❌ Ошибка Wikidata: " . $e->getMessage(), 'error');
            return null;
        }
    }
    
    private function searchWikidataIdByTitle($title, $year = '') {
        try {
            $wikidata = new Wikidata();
            return $wikidata->searchId($title, $year);
        } catch (Exception $e) {
            $this->addLog("❌ Ошибка Wikidata: " . $e->getMessage(), 'error');
            return null;
        }
    }
    
    private function searchKinopoisk($kinopoiskId) {
        try {
            $kinopoisk = new Kinopoisk();
            return $kinopoisk->getById($kinopoiskId);
        } catch (Exception $e) {
            $this->addLog("❌ Ошибка Kinopoisk: " . $e->getMessage(), 'error');
            return null;
        }
    }
    
    private function searchKinopoiskIdByTitle($title, $year = '') {
        try {
            $kinopoisk = new Kinopoisk();
            return $kinopoisk->searchId($title, $year);
        } catch (Exception $e) {
            $this->addLog("❌ Ошибка Kinopoisk: " . $e->getMessage(), 'error');
            return null;
        }
    }
    
    private function getRottenTomatoesData($rtId) {
        try {
            $rotten = new RottenTomatoes();
            return $rotten->getById($rtId);
        } catch (Exception $e) {
            $this->addLog("❌ Ошибка Rotten Tomatoes: " . $e->getMessage(), 'error');
            return null;
        }
    }
    
    private function searchRottenTomatoesByTitle($title, $year = '') {
        try {
            $rotten = new RottenTomatoes();
            return $rotten->searchByTitle($title, $year);
        } catch (Exception $e) {
            $this->addLog("❌ Ошибка Rotten Tomatoes: " . $e->getMessage(), 'error');
            return null;
        }
    }
    
    private function getMetacriticData($metacriticId) {
        try {
            $metacritic = new Metacritic();
            return $metacritic->getById($metacriticId);
        } catch (Exception $e) {
            $this->addLog("❌ Ошибка Metacritic: " . $e->getMessage(), 'error');
            return null;
        }
    }
    
    private function searchMetacriticByTitle($title, $year = '') {
        try {
            $metacritic = new Metacritic();
            return $metacritic->searchByTitle($title, $year);
        } catch (Exception $e) {
            $this->addLog("❌ Ошибка Metacritic: " . $e->getMessage(), 'error');
            return null;
        }
    }
    
    private function addLog($message, $type = "info") {
        $this->movieData['search_log'][] = [
            'time' => date('H:i:s'),
            'message' => $message,
            'type' => $type
        ];
    }
}
?>