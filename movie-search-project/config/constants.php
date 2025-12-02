<?php
// config/constants.php

// Настройки проекта
define('PROJECT_NAME', 'Movie Search Pro Ultimate');
define('PROJECT_VERSION', '1.0.0');
define('PROJECT_AUTHOR', 'Movie Search Pro Team');
define('PROJECT_URL', 'https://github.com/yourusername/movie-search-pro');

// Настройки API ключей (заполните своими ключами)
define('TMDB_API_KEY', 'e9c02cd1bdfc5f97201c32c79a861715');
define('OMDB_API_KEY', '6443ef71');
define('KINOPOISK_API_KEY', '8627ea8b-f4cc-4923-a7b5-732c97efc7dd');

// Настройки поиска
define('DEFAULT_LANGUAGE', 'ru');
define('MAX_SEARCH_RESULTS', 10);
define('CACHE_ENABLED', true);
define('CACHE_TTL', 3600); // 1 час в секундах

// Настройки парсера
define('MAX_PARSE_THREADS', 5);
define('MAX_REQUESTS_PER_MINUTE', 60);

// Пути к директориям
define('SEARCH_RESULTS_DIR', 'search_results');
define('PARSED_RESULTS_DIR', 'parsed_results');
define('CACHE_DIR', 'cache');
define('TEMP_DIR', 'temp_files');

// Настройки безопасности
define('ALLOWED_FILE_EXTENSIONS', ['txt', 'csv']);
define('MAX_FILE_SIZE', 10485760); // 10MB

// Языковые настройки
$SUPPORTED_LANGUAGES = [
    'ru' => 'Русский',
    'en' => 'English',
    'de' => 'Deutsch',
    'fr' => 'Français',
    'es' => 'Español',
    'it' => 'Italiano',
    'pt' => 'Português',
    'ja' => '日本語',
    'ko' => '한국어',
    'zh' => '中文',
    'ar' => 'العربية',
    'hi' => 'हिन्दी',
    'tr' => 'Türkçe',
    'az' => 'Azərbaycan'
];

// API endpoints
$API_ENDPOINTS = [
    'tmdb' => [
        'search' => 'https://api.themoviedb.org/3/search/movie',
        'movie' => 'https://api.themoviedb.org/3/movie',
        'find' => 'https://api.themoviedb.org/3/find'
    ],
    'omdb' => [
        'movie' => 'https://www.omdbapi.com/'
    ],
    'kinopoisk' => [
        'search' => 'https://kinopoiskapiunofficial.tech/api/v2.1/films/search-by-keyword',
        'movie' => 'https://kinopoiskapiunofficial.tech/api/v2.2/films'
    ],
    'wikidata' => [
        'entity' => 'https://www.wikidata.org/wiki/Special:EntityData',
        'search' => 'https://www.wikidata.org/w/api.php'
    ],
    'rotten_tomatoes' => [
        'movie' => 'https://www.rottentomatoes.com/m'
    ],
    'metacritic' => [
        'movie' => 'https://www.metacritic.com/movie'
    ]
];

// Рейтинговые системы
$RATING_SYSTEMS = [
    'tmdb' => [
        'name' => 'TMDB',
        'scale' => 10,
        'icon' => 'fab fa-themeisle',
        'color' => '#01b4e4'
    ],
    'imdb' => [
        'name' => 'IMDb',
        'scale' => 10,
        'icon' => 'fab fa-imdb',
        'color' => '#f5c518'
    ],
    'kinopoisk' => [
        'name' => 'Kinopoisk',
        'scale' => 10,
        'icon' => 'fas fa-film',
        'color' => '#ff6500'
    ],
    'rotten_tomatoes' => [
        'name' => 'Rotten Tomatoes',
        'scale' => 100,
        'icon' => 'fas fa-tomato',
        'color' => '#fa320a'
    ],
    'metacritic' => [
        'name' => 'Metacritic',
        'scale' => 100,
        'icon' => 'fas fa-star',
        'color' => '#6dc849'
    ]
];
?>