<?php
// Включаем обработку ошибок
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Movie Search Pro Ultimate - Поиск фильмов по всем базам</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --tmdb-blue: #01b4e4;
            --imdb-yellow: #f5c518;
            --omdb-black: #1a1a1a;
            --wikidata-blue: #006699;
            --kinopoisk-orange: #ff6500;
            --rt-red: #fa320a;
            --metacritic-green: #6dc849;
        }
        
        body {
            background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        
        .glass-container {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        }
        
        .header-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 24px 24px 0 0;
            padding: 40px 30px;
            position: relative;
            overflow: hidden;
        }
        
        .header-gradient::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120"><path fill="rgba(255,255,255,0.1)" d="M0,0V120H1200V0ZM600,60C600,26.86,626.86,0,660,0S720,26.86,720,60,693.14,120,660,120,600,93.14,600,60Z"></path></svg>');
            opacity: 0.3;
        }
        
        .search-container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .search-input {
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 50px;
            color: white;
            padding: 18px 30px;
            font-size: 1.1rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .search-input:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: var(--tmdb-blue);
            box-shadow: 0 0 0 4px rgba(1, 180, 228, 0.2);
            color: white;
        }
        
        .search-input::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }
        
        .search-btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            border-radius: 50px;
            padding: 16px 45px;
            font-weight: 700;
            letter-spacing: 0.5px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .search-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.5s;
        }
        
        .search-btn:hover::before {
            left: 100%;
        }
        
        .search-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(102, 126, 234, 0.4);
        }
        
        .api-badges {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 25px;
        }
        
        .api-badge {
            padding: 8px 18px;
            border-radius: 25px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
            opacity: 0.4;
            transform: scale(0.95);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-size: 0.9rem;
            position: relative;
            overflow: hidden;
        }
        
        .api-badge::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.1), transparent);
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .api-badge.active {
            opacity: 1;
            transform: scale(1);
            box-shadow: 0 8px 20px rgba(0,0,0,0.3);
        }
        
        .api-badge.active::before {
            opacity: 1;
        }
        
        .api-badge.tmdb { background: linear-gradient(135deg, var(--tmdb-blue), #0290b9); color: white; }
        .api-badge.imdb { background: linear-gradient(135deg, var(--imdb-yellow), #d4af17); color: #000; }
        .api-badge.omdb { background: linear-gradient(135deg, var(--omdb-black), #333); color: white; }
        .api-badge.wikidata { background: linear-gradient(135deg, var(--wikidata-blue), #004466); color: white; }
        .api-badge.kinopoisk { background: linear-gradient(135deg, var(--kinopoisk-orange), #e55a00); color: white; }
        .api-badge.rt { background: linear-gradient(135deg, var(--rt-red), #d32b0a); color: white; }
        .api-badge.metacritic { background: linear-gradient(135deg, var(--metacritic-green), #4a9e36); color: white; }
        
        .search-flow {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: center;
            align-items: center;
            margin-top: 25px;
            padding: 15px;
            background: rgba(0,0,0,0.2);
            border-radius: 15px;
        }
        
        .flow-step {
            padding: 8px 16px;
            background: rgba(255,255,255,0.1);
            border-radius: 20px;
            color: rgba(255,255,255,0.7);
            font-size: 0.85rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        
        .flow-step::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.5s;
        }
        
        .flow-step.active {
            background: var(--tmdb-blue);
            color: white;
            box-shadow: 0 5px 15px rgba(1, 180, 228, 0.3);
        }
        
        .flow-step.active::before {
            left: 100%;
        }
        
        .flow-step.completed {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }
        
        .flow-step.error {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
        }
        
        .step-number {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 700;
        }
        
        .flow-step.active .step-number,
        .flow-step.completed .step-number,
        .flow-step.error .step-number {
            background: rgba(255,255,255,0.3);
        }
        
        .flow-arrow {
            color: rgba(255,255,255,0.3);
            font-size: 0.9rem;
        }
        
        .language-selector {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        .lang-btn {
            padding: 8px 20px;
            border-radius: 25px;
            border: 2px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.05);
            color: rgba(255,255,255,0.7);
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .lang-btn:hover {
            background: rgba(1, 180, 228, 0.1);
            border-color: var(--tmdb-blue);
            color: white;
        }
        
        .lang-btn.active {
            background: var(--tmdb-blue);
            border-color: var(--tmdb-blue);
            color: white;
            box-shadow: 0 5px 15px rgba(1, 180, 228, 0.3);
        }
        
        .results-container {
            padding: 35px;
            color: white;
        }
        
        .movie-header {
            display: flex;
            gap: 35px;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        @media (max-width: 768px) {
            .movie-header {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
        }
        
        .movie-poster {
            width: 220px;
            height: 330px;
            object-fit: cover;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.5);
            transition: transform 0.3s;
        }
        
        .movie-poster:hover {
            transform: scale(1.03);
        }
        
        .movie-info {
            flex: 1;
        }
        
        .movie-title {
            font-size: 2.5rem;
            font-weight: 900;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #fff 0%, #a8edea 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1.2;
        }
        
        .movie-meta {
            color: rgba(255,255,255,0.7);
            margin-bottom: 20px;
            font-size: 1.1rem;
        }
        
        .movie-overview {
            color: rgba(255,255,255,0.9);
            line-height: 1.6;
            margin-bottom: 25px;
            font-size: 1.05rem;
        }
        
        .ratings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 15px;
            margin-top: 25px;
        }
        
        .rating-card {
            background: rgba(255,255,255,0.07);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s;
            border: 1px solid rgba(255,255,255,0.05);
            position: relative;
            overflow: hidden;
        }
        
        .rating-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--tmdb-blue);
            opacity: 0.7;
        }
        
        .rating-card:hover {
            background: rgba(255,255,255,0.1);
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }
        
        .rating-card.tmdb::before { background: var(--tmdb-blue); }
        .rating-card.imdb::before { background: var(--imdb-yellow); }
        .rating-card.omdb::before { background: var(--omdb-black); }
        .rating-card.kinopoisk::before { background: var(--kinopoisk-orange); }
        .rating-card.rt::before { background: var(--rt-red); }
        .rating-card.metacritic::before { background: var(--metacritic-green); }
        
        .rating-value {
            font-size: 2.2rem;
            font-weight: 900;
            margin-bottom: 5px;
        }
        
        .rating-label {
            color: rgba(255,255,255,0.7);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        
        .metadata-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        
        .metadata-item {
            background: rgba(255,255,255,0.05);
            padding: 20px;
            border-radius: 15px;
            border-left: 4px solid var(--tmdb-blue);
        }
        
        .metadata-label {
            color: rgba(255,255,255,0.6);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .metadata-value {
            color: white;
            font-size: 1.1rem;
            font-weight: 500;
            line-height: 1.4;
        }
        
        .id-connections {
            background: rgba(0,0,0,0.2);
            border-radius: 15px;
            padding: 25px;
            margin: 30px 0;
        }
        
        .id-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
        }
        
        .id-item {
            background: rgba(255,255,255,0.07);
            border-radius: 12px;
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s;
        }
        
        .id-item:hover {
            background: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }
        
        .id-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
        }
        
        .id-icon.tmdb { background: var(--tmdb-blue); }
        .id-icon.imdb { background: var(--imdb-yellow); color: #000; }
        .id-icon.wikidata { background: var(--wikidata-blue); }
        .id-icon.kinopoisk { background: var(--kinopoisk-orange); }
        .id-icon.rt { background: var(--rt-red); }
        .id-icon.metacritic { background: var(--metacritic-green); }
        
        .id-content {
            flex: 1;
        }
        
        .id-label {
            font-size: 0.9rem;
            color: rgba(255,255,255,0.6);
            margin-bottom: 3px;
        }
        
        .id-value {
            font-family: 'Courier New', monospace;
            font-size: 1rem;
            color: white;
            font-weight: 600;
            word-break: break-all;
        }
        
        .source-tabs {
            margin-top: 40px;
        }
        
        .nav-tabs {
            border-bottom: 2px solid rgba(255,255,255,0.1);
        }
        
        .nav-tabs .nav-link {
            border: none;
            color: rgba(255,255,255,0.7);
            font-weight: 700;
            padding: 15px 25px;
            margin-right: 5px;
            border-radius: 15px 15px 0 0;
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255,255,255,0.05);
            transition: all 0.3s;
        }
        
        .nav-tabs .nav-link:hover {
            color: white;
            background: rgba(255,255,255,0.1);
        }
        
        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
        }
        
        .tab-content {
            padding: 30px;
            background: rgba(255,255,255,0.05);
            border-radius: 0 15px 15px 15px;
            border: 1px solid rgba(255,255,255,0.1);
            min-height: 400px;
        }
        
        .data-table {
            width: 100%;
            color: white;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .data-table th {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            font-weight: 700;
            padding: 18px 15px;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.9rem;
            position: sticky;
            top: 0;
        }
        
        .data-table th:first-child {
            border-radius: 10px 0 0 0;
        }
        
        .data-table th:last-child {
            border-radius: 0 10px 0 0;
        }
        
        .data-table td {
            padding: 15px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            vertical-align: top;
        }
        
        .data-table tr:hover {
            background: rgba(255,255,255,0.03);
        }
        
        .data-table code {
            background: rgba(255,255,255,0.1);
            padding: 3px 8px;
            border-radius: 5px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
        }
        
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.95);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            flex-direction: column;
        }
        
        .loading-content {
            text-align: center;
            color: white;
            max-width: 500px;
            padding: 40px;
        }
        
        .spinner {
            width: 80px;
            height: 80px;
            border: 5px solid rgba(255,255,255,0.1);
            border-top: 5px solid var(--tmdb-blue);
            border-radius: 50%;
            animation: spin 1.5s linear infinite;
            margin: 0 auto 25px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .progress-container {
            width: 100%;
            max-width: 400px;
            margin: 20px auto;
        }
        
        .progress-bar {
            height: 6px;
            background: rgba(255,255,255,0.1);
            border-radius: 3px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--tmdb-blue), #667eea);
            width: 0%;
            transition: width 0.3s;
            border-radius: 3px;
        }
        
        .log-container {
            background: rgba(0,0,0,0.5);
            border-radius: 10px;
            padding: 20px;
            margin-top: 25px;
            max-height: 250px;
            overflow-y: auto;
            text-align: left;
        }
        
        .log-entry {
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .log-time {
            color: rgba(255,255,255,0.5);
            min-width: 60px;
        }
        
        .log-success { color: #4CAF50; }
        .log-error { color: #f44336; }
        .log-info { color: #2196F3; }
        .log-warning { color: #FF9800; }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: rgba(255,255,255,0.5);
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .search-examples {
            margin-top: 15px;
            font-size: 0.9rem;
            color: rgba(255,255,255,0.6);
        }
        
        .example {
            display: inline-block;
            background: rgba(255,255,255,0.1);
            padding: 4px 12px;
            border-radius: 15px;
            margin: 3px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .example:hover {
            background: rgba(1, 180, 228, 0.2);
            color: white;
        }
        
        /* Стили для парсера */
        .batch-parser-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
        }
        
        .modal-backdrop {
            z-index: 1040;
        }
        
        .modal-content {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: white;
            border: 1px solid rgba(255,255,255,0.1);
        }
        
        .modal-header {
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .modal-footer {
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        .form-control, .form-select {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
        }
        
        .form-control:focus, .form-select:focus {
            background: rgba(255,255,255,0.15);
            border-color: var(--tmdb-blue);
            color: white;
            box-shadow: 0 0 0 0.25rem rgba(1, 180, 228, 0.25);
        }
    </style>
</head>
<body>
    <!-- Кнопка для открытия парсера -->
    <button class="btn btn-warning batch-parser-btn" data-bs-toggle="modal" data-bs-target="#batchParserModal">
        <i class="fas fa-bolt me-2"></i>Парсер по файлу
    </button>
    
    <div class="container py-5">
        <div class="glass-container">
            <!-- Шапка с поиском -->
            <div class="header-gradient">
                <div class="search-container">
                    <h1 class="text-center mb-4 text-white fw-bold display-5">
                        <i class="fas fa-film me-3"></i>Movie Search Pro Ultimate
                    </h1>
                    <p class="text-center text-white-75 mb-4">Поиск фильмов по всем базам данных мира в реальном времени</p>
                    
                    <div class="input-group">
                        <input type="text" 
                               id="movieSearch" 
                               class="form-control search-input" 
                               placeholder="Введите название фильма, IMDb ID (tt...), TMDB ID, Kinopoisk ID или Wikidata ID..."
                               autocomplete="off">
                        <button class="btn search-btn text-white" id="searchBtn">
                            <i class="fas fa-search me-2"></i>Найти
                        </button>
                    </div>
                    
                    <div class="search-examples text-center mt-3">
                        <span class="me-2">Примеры:</span>
                        <span class="example" data-query="Интерстеллар">Интерстеллар</span>
                        <span class="example" data-query="tt1375666">tt1375666 (Inception)</span>
                        <span class="example" data-query="27205">27205 (Inception TMDB)</span>
                        <span class="example" data-query="326">326 (Inception Kinopoisk)</span>
                        <span class="example" data-query="Q25188">Q25188 (Inception Wikidata)</span>
                        <span class="example" data-query="inception">inception (Metacritic)</span>
                    </div>
                    
                    <div class="language-selector">
                        <button class="lang-btn active" data-lang="ru">
                            <i class="fas fa-language me-2"></i>Русский
                        </button>
                        <button class="lang-btn" data-lang="en">
                            <i class="fas fa-language me-2"></i>English
                        </button>
                        <button class="lang-btn" data-lang="az">
                            <i class="fas fa-language me-2"></i>Azərbaycan
                        </button>
                        <button class="lang-btn" data-lang="tr">
                            <i class="fas fa-language me-2"></i>Türkçe
                        </button>
                        <button class="lang-btn" data-lang="de">
                            <i class="fas fa-language me-2"></i>Deutsch
                        </button>
                        <button class="lang-btn" data-lang="fr">
                            <i class="fas fa-language me-2"></i>Français
                        </button>
                    </div>
                    
                    <div class="api-badges">
                        <span class="api-badge tmdb" data-api="tmdb">
                            <i class="fab fa-themeisle"></i> TMDB
                        </span>
                        <span class="api-badge imdb" data-api="imdb">
                            <i class="fab fa-imdb"></i> IMDb
                        </span>
                        <span class="api-badge omdb" data-api="omdb">
                            <i class="fas fa-database"></i> OMDb
                        </span>
                        <span class="api-badge wikidata" data-api="wikidata">
                            <i class="fab fa-wikipedia-w"></i> Wikidata
                        </span>
                        <span class="api-badge kinopoisk" data-api="kinopoisk">
                            <i class="fas fa-film"></i> Kinopoisk
                        </span>
                        <span class="api-badge rt" data-api="rotten">
                            <i class="fas fa-tomato"></i> Rotten Tomatoes
                        </span>
                        <span class="api-badge metacritic" data-api="metacritic">
                            <i class="fas fa-star"></i> Metacritic
                        </span>
                    </div>
                    
                    <div class="search-flow" id="searchFlow">
                        <div class="flow-step" data-step="tmdb">
                            <span class="step-number">1</span>
                            TMDB
                        </div>
                        <div class="flow-arrow"><i class="fas fa-arrow-right"></i></div>
                        <div class="flow-step" data-step="imdb">
                            <span class="step-number">2</span>
                            IMDb
                        </div>
                        <div class="flow-arrow"><i class="fas fa-arrow-right"></i></div>
                        <div class="flow-step" data-step="omdb">
                            <span class="step-number">3</span>
                            OMDb
                        </div>
                        <div class="flow-arrow"><i class="fas fa-arrow-right"></i></div>
                        <div class="flow-step" data-step="wikidata">
                            <span class="step-number">4</span>
                            Wikidata
                        </div>
                        <div class="flow-arrow"><i class="fas fa-arrow-right"></i></div>
                        <div class="flow-step" data-step="kinopoisk">
                            <span class="step-number">5</span>
                            Kinopoisk
                        </div>
                        <div class="flow-arrow"><i class="fas fa-arrow-right"></i></div>
                        <div class="flow-step" data-step="rotten">
                            <span class="step-number">6</span>
                            Rotten Tomatoes
                        </div>
                        <div class="flow-arrow"><i class="fas fa-arrow-right"></i></div>
                        <div class="flow-step" data-step="metacritic">
                            <span class="step-number">7</span>
                            Metacritic
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Результаты -->
            <div class="results-container" id="resultsContainer" style="display: none;">
                <div class="movie-header" id="movieHeader"></div>
                
                <div class="ratings-grid" id="ratingsGrid"></div>
                
                <div class="metadata-grid" id="metadataGrid"></div>
                
                <div class="id-connections">
                    <h4 class="mb-4"><i class="fas fa-link me-2"></i>Связи между идентификаторами</h4>
                    <div class="id-grid" id="idGrid"></div>
                </div>
                
                <div class="source-tabs">
                    <ul class="nav nav-tabs" id="sourceTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="summary-tab" data-bs-toggle="tab" data-bs-target="#summary" type="button">
                                <i class="fas fa-list-alt me-2"></i>Сводка
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tmdb-tab" data-bs-toggle="tab" data-bs-target="#tmdb-data" type="button">
                                <i class="fab fa-themeisle me-2"></i>TMDB
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="omdb-tab" data-bs-toggle="tab" data-bs-target="#omdb-data" type="button">
                                <i class="fas fa-database me-2"></i>OMDb
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="wikidata-tab" data-bs-toggle="tab" data-bs-target="#wikidata-data" type="button">
                                <i class="fab fa-wikipedia-w me-2"></i>Wikidata
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="kinopoisk-tab" data-bs-toggle="tab" data-bs-target="#kinopoisk-data" type="button">
                                <i class="fas fa-film me-2"></i>Kinopoisk
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="rotten-tab" data-bs-toggle="tab" data-bs-target="#rotten-data" type="button">
                                <i class="fas fa-tomato me-2"></i>Rotten Tomatoes
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="metacritic-tab" data-bs-toggle="tab" data-bs-target="#metacritic-data" type="button">
                                <i class="fas fa-star me-2"></i>Metacritic
                            </button>
                        </li>
                    </ul>
                    
                    <div class="tab-content" id="sourceTabsContent">
                        <div class="tab-pane fade show active" id="summary" role="tabpanel">
                            <table class="table data-table" id="summaryTable">
                                <thead>
                                    <tr>
                                        <th>Источник</th>
                                        <th>ID</th>
                                        <th>Статус</th>
                                        <th>Рейтинг</th>
                                        <th>Найдено данных</th>
                                    </tr>
                                </thead>
                                <tbody id="summaryTableBody"></tbody>
                            </table>
                        </div>
                        
                        <div class="tab-pane fade" id="tmdb-data" role="tabpanel">
                            <table class="table data-table" id="tmdbTable">
                                <thead>
                                    <tr>
                                        <th>Параметр</th>
                                        <th>Значение</th>
                                    </tr>
                                </thead>
                                <tbody id="tmdbTableBody"></tbody>
                            </table>
                        </div>
                        
                        <div class="tab-pane fade" id="omdb-data" role="tabpanel">
                            <table class="table data-table" id="omdbTable">
                                <thead>
                                    <tr>
                                        <th>Параметр</th>
                                        <th>Значение</th>
                                    </tr>
                                </thead>
                                <tbody id="omdbTableBody"></tbody>
                            </table>
                        </div>
                        
                        <div class="tab-pane fade" id="wikidata-data" role="tabpanel">
                            <table class="table data-table" id="wikidataTable">
                                <thead>
                                    <tr>
                                        <th>Параметр</th>
                                        <th>Значение</th>
                                    </tr>
                                </thead>
                                <tbody id="wikidataTableBody"></tbody>
                            </table>
                        </div>
                        
                        <div class="tab-pane fade" id="kinopoisk-data" role="tabpanel">
                            <table class="table data-table" id="kinopoiskTable">
                                <thead>
                                    <tr>
                                        <th>Параметр</th>
                                        <th>Значение</th>
                                    </tr>
                                </thead>
                                <tbody id="kinopoiskTableBody"></tbody>
                            </table>
                        </div>
                        
                        <div class="tab-pane fade" id="rotten-data" role="tabpanel">
                            <table class="table data-table" id="rottenTable">
                                <thead>
                                    <tr>
                                        <th>Параметр</th>
                                        <th>Значение</th>
                                    </tr>
                                </thead>
                                <tbody id="rottenTableBody"></tbody>
                            </table>
                        </div>
                        
                        <div class="tab-pane fade" id="metacritic-data" role="tabpanel">
                            <table class="table data-table" id="metacriticTable">
                                <thead>
                                    <tr>
                                        <th>Параметр</th>
                                        <th>Значение</th>
                                    </tr>
                                </thead>
                                <tbody id="metacriticTableBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Состояние при первом запуске -->
            <div class="empty-state" id="emptyState">
                <i class="fas fa-search"></i>
                <h3 class="mb-3">Начните поиск фильма</h3>
                <p class="mb-4">Введите название фильма или его ID в любом формате</p>
                <div class="search-examples">
                    <span class="me-2">Попробуйте:</span>
                    <span class="example" data-query="Аватар">Аватар</span>
                    <span class="example" data-query="Побег из Шоушенка">Побег из Шоушенка</span>
                    <span class="example" data-query="Крестный отец">Крестный отец</span>
                    <span class="example" data-query="Темный рыцарь">Темный рыцарь</span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Модальное окно парсера -->
    <div class="modal fade" id="batchParserModal" tabindex="-1" aria-labelledby="batchParserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="batchParserModalLabel">
                        <i class="fas fa-bolt me-2"></i>Пакетный парсер фильмов
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-4">
                        <h5>📁 Парсинг из файла</h5>
                        <p>Создайте текстовый файл с названиями фильмов (каждое с новой строки):</p>
                        <div class="card mb-3 bg-dark">
                            <div class="card-body">
                                <pre class="text-white mb-0">Интерстеллар
Начало
Крестный отец
Побег из Шоушенка
Темный рыцарь</pre>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Выберите файл:</label>
                            <input type="file" class="form-control" id="parserFileInput" accept=".txt,.csv">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Количество потоков:</label>
                            <select class="form-select" id="parserThreads">
                                <option value="1">1 поток</option>
                                <option value="2">2 потока</option>
                                <option value="3" selected>3 потока (рекомендуется)</option>
                                <option value="4">4 потока</option>
                                <option value="5">5 потоков</option>
                            </select>
                        </div>
                        <button type="button" class="btn btn-primary w-100" onclick="startBatchParse()">
                            <i class="fas fa-play me-2"></i>Начать парсинг из файла
                        </button>
                    </div>
                    
                    <hr class="my-4">
                    
                    <div>
                        <h5>📝 Парсинг из текста</h5>
                        <div class="mb-3">
                            <label class="form-label">Введите названия фильмов (каждое с новой строки):</label>
                            <textarea class="form-control" id="parserTextInput" rows="5" placeholder="Интерстеллар
Начало
Крестный отец"></textarea>
                        </div>
                        <button type="button" class="btn btn-success w-100" onclick="startTextParse()">
                            <i class="fas fa-play me-2"></i>Начать парсинг из текста
                        </button>
                    </div>
                    
                    <div id="parserProgressSection" class="mt-4" style="display: none;">
                        <h5>Прогресс парсинга</h5>
                        <div class="progress mb-3">
                            <div id="parserProgressBar" class="progress-bar progress-bar-striped progress-bar-animated" 
                                 role="progressbar" style="width: 0%"></div>
                        </div>
                        <p id="parserProgressText" class="text-center">Подготовка...</p>
                        
                        <div class="log-container" id="parserLogContainer"></div>
                        
                        <div id="parserResultsSection" style="display: none;">
                            <h6 class="mt-4">Результаты</h6>
                            <div id="parserResultsInfo"></div>
                            <div class="mt-3 d-flex gap-2">
                                <a href="#" class="btn btn-outline-primary flex-fill" id="downloadJsonBtn">
                                    <i class="fas fa-download me-2"></i>Скачать JSON
                                </a>
                                <a href="#" class="btn btn-outline-success flex-fill" id="downloadCsvBtn">
                                    <i class="fas fa-file-csv me-2"></i>Скачать CSV
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Оверлей загрузки -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-content">
            <div class="spinner"></div>
            <h3 class="mt-4 mb-3" id="loadingText">Подготовка поискового движка...</h3>
            
            <div class="progress-container">
                <div class="progress-bar">
                    <div class="progress-fill" id="loadingProgress"></div>
                </div>
            </div>
            
            <div class="log-container" id="logContainer"></div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
        let searchInProgress = false;
        let currentLang = 'ru';
        let parserInProgress = false;
        
        // Инициализация
        $('#loadingOverlay').hide();
        $('#resultsContainer').hide();
        $('#emptyState').show();
        
        // Выбор языка
        $('.lang-btn').click(function() {
            $('.lang-btn').removeClass('active');
            $(this).addClass('active');
            currentLang = $(this).data('lang');
            addLog(`🌍 Язык изменен на: ${currentLang}`, 'info');
        });
        
        // Примеры поиска
        $('.example').click(function() {
            $('#movieSearch').val($(this).data('query'));
            performSearch();
        });
        
        // Поиск по Enter
        $('#movieSearch').keypress(function(e) {
            if(e.which === 13) performSearch();
        });
        
        // Кнопка поиска
        $('#searchBtn').click(performSearch);
        
        function resetUI() {
            $('#resultsContainer').hide();
            $('#emptyState').show();
            $('.api-badge').removeClass('active');
            $('.flow-step').removeClass('active completed error');
            $('#loadingProgress').css('width', '0%');
            $('#loadingOverlay').hide();
            $('#logContainer').empty();
        }
        
        function addLog(message, type = 'info') {
            const timestamp = new Date().toLocaleTimeString();
            const icons = {
                'info': '<i class="fas fa-info-circle"></i>',
                'success': '<i class="fas fa-check-circle"></i>',
                'error': '<i class="fas fa-exclamation-circle"></i>',
                'warning': '<i class="fas fa-exclamation-triangle"></i>'
            };
            const logEntry = `
                <div class="log-entry log-${type}">
                    <span class="log-time">${timestamp}</span>
                    ${icons[type] || ''}
                    <span>${message}</span>
                </div>
            `;
            $('#logContainer').prepend(logEntry);
        }
        
        function addParserLog(message, type = 'info') {
            const timestamp = new Date().toLocaleTimeString();
            const icons = {
                'info': '<i class="fas fa-info-circle"></i>',
                'success': '<i class="fas fa-check-circle"></i>',
                'error': '<i class="fas fa-exclamation-circle"></i>',
                'warning': '<i class="fas fa-exclamation-triangle"></i>'
            };
            const logEntry = `
                <div class="log-entry log-${type}">
                    <span class="log-time">${timestamp}</span>
                    ${icons[type] || ''}
                    <span>${message}</span>
                </div>
            `;
            $('#parserLogContainer').prepend(logEntry);
        }
        
        function performSearch() {
            if(searchInProgress) {
                addLog('Подождите, идет поиск...', 'warning');
                return;
            }
            
            const query = $('#movieSearch').val().trim();
            if(!query) {
                addLog('Введите название фильма или ID', 'error');
                alert('Введите название фильма или ID');
                return;
            }
            
            resetUI();
            $('#loadingOverlay').show();
            $('#emptyState').hide();
            searchInProgress = true;
            
            addLog(`🚀 Запускаем поиск: "${query}"`, 'info');
            addLog(`🌍 Язык поиска: ${currentLang}`, 'info');
            
            $.ajax({
                url: 'search_engine.php',
                method: 'POST',
                data: { 
                    action: 'search',
                    query: query,
                    lang: currentLang
                },
                dataType: 'json',
                success: function(response) {
                    searchInProgress = false;
                    $('#loadingOverlay').hide();
                    
                    if(response.success) {
                        addLog('✅ Поиск успешно завершен!', 'success');
                        displayResults(response.data);
                    } else {
                        addLog(`❌ Ошибка: ${response.message}`, 'error');
                        showError(response.message);
                    }
                },
                error: function(xhr, status, error) {
                    searchInProgress = false;
                    $('#loadingOverlay').hide();
                    addLog(`❌ Ошибка сети: ${error}`, 'error');
                    showError('Ошибка сети. Проверьте консоль для деталей.');
                    console.error('Search error:', xhr.responseText);
                }
            });
            
            simulateProgress();
        }
        
        function simulateProgress() {
            const steps = [
                {text: 'Определение типа запроса...', percent: 10, delay: 300},
                {text: 'Поиск в TMDB...', percent: 25, api: 'tmdb', delay: 600},
                {text: 'Получение данных IMDb...', percent: 40, api: 'imdb', delay: 900},
                {text: 'Загрузка OMDb...', percent: 55, api: 'omdb', delay: 1200},
                {text: 'Поиск в Wikidata...', percent: 70, api: 'wikidata', delay: 1500},
                {text: 'Проверка Kinopoisk...', percent: 85, api: 'kinopoisk', delay: 1800},
                {text: 'Получение Rotten Tomatoes...', percent: 95, api: 'rotten', delay: 2100},
                {text: 'Получение Metacritic...', percent: 100, api: 'metacritic', delay: 2400}
            ];
            
            steps.forEach((step, index) => {
                setTimeout(() => {
                    if(searchInProgress) {
                        $('#loadingText').text(step.text);
                        $('#loadingProgress').css('width', step.percent + '%');
                        
                        if(step.api) {
                            $(`.api-badge[data-api="${step.api}"]`).addClass('active');
                            $(`.flow-step[data-step="${step.api}"]`).addClass('active');
                            addLog(step.text, 'info');
                        }
                    }
                }, step.delay);
            });
        }
        
        function showError(message) {
            $('#emptyState').html(`
                <i class="fas fa-exclamation-triangle"></i>
                <h3 class="mb-3">Ошибка поиска</h3>
                <p class="mb-4">${message}</p>
                <button class="btn search-btn" onclick="location.reload()">
                    <i class="fas fa-redo me-2"></i>Попробовать снова
                </button>
            `).show();
        }
        
        function displayResults(data) {
            $('#resultsContainer').show();
            $('#emptyState').hide();
            
            // Обновляем шаги поиска
            updateSearchSteps(data.sources);
            
            // Заголовок фильма
            const title = data.title_ru || data.title || data.original_title || 'Неизвестно';
            const year = data.year || data.release_date?.substring(0,4) || '';
            const originalTitle = data.original_title && data.original_title !== title ? data.original_title : null;
            
            let headerHtml = `
                ${data.poster ? 
                    `<img src="${data.poster}" class="movie-poster" alt="${title}" onerror="this.src='https://via.placeholder.com/220x330/2d3748/ffffff?text=No+Poster'">` : 
                    `<div class="movie-poster d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #2d3748, #4a5568);">
                        <i class="fas fa-film fa-4x" style="color: rgba(255,255,255,0.2);"></i>
                    </div>`}
                <div class="movie-info">
                    <h1 class="movie-title">${title} ${year ? `<span class="text-white-50">(${year})</span>` : ''}</h1>
                    ${originalTitle ? `<p class="movie-meta"><i class="fas fa-language me-2"></i>${originalTitle}</p>` : ''}
                    <div class="movie-meta">
                        ${data.genres && data.genres.length ? `<span><i class="fas fa-tags me-1"></i>${Array.isArray(data.genres) ? data.genres.join(', ') : data.genres}</span>` : ''}
                        ${data.runtime ? `<span class="ms-3"><i class="fas fa-clock me-1"></i>${data.runtime} мин.</span>` : ''}
                        ${data.country ? `<span class="ms-3"><i class="fas fa-globe me-1"></i>${data.country}</span>` : ''}
                    </div>
                    <p class="movie-overview">${data.overview || 'Описание фильма отсутствует.'}</p>
            `;
            
            $('#movieHeader').html(headerHtml);
            
            // Рейтинги
            let ratingsHtml = '';
            const ratings = [
                {name: 'TMDB', value: data.ratings?.tmdb, color: 'var(--tmdb-blue)', suffix: '/10', icon: 'fab fa-themeisle'},
                {name: 'IMDb', value: data.ratings?.imdb, color: 'var(--imdb-yellow)', suffix: '/10', icon: 'fab fa-imdb'},
                {name: 'Kinopoisk', value: data.ratings?.kinopoisk, color: 'var(--kinopoisk-orange)', suffix: '/10', icon: 'fas fa-film'},
                {name: 'Rotten Tomatoes', value: data.ratings?.rotten_tomatoes, color: 'var(--rt-red)', suffix: '%', icon: 'fas fa-tomato'},
                {name: 'Metacritic', value: data.ratings?.metacritic, color: 'var(--metacritic-green)', suffix: '/100', icon: 'fas fa-star'}
            ];
            
            ratings.forEach(rating => {
                if(rating.value) {
                    ratingsHtml += `
                        <div class="rating-card ${rating.name.toLowerCase().replace(' ', '_')}">
                            <div class="rating-value" style="color: ${rating.color};">${rating.value}${rating.suffix}</div>
                            <div class="rating-label">
                                <i class="${rating.icon} me-2"></i>${rating.name}
                            </div>
                        </div>
                    `;
                }
            });
            
            $('#ratingsGrid').html(ratingsHtml || '<div class="col-12 text-center text-white-50">Рейтинги не найдены</div>');
            
            // Метаданные
            let metadataHtml = '';
            const metadata = [
                {label: 'Режиссер', value: data.director, icon: 'fas fa-user-tie'},
                {label: 'Сценарист', value: data.writer, icon: 'fas fa-pen'},
                {label: 'В ролях', value: data.cast ? (Array.isArray(data.cast) ? data.cast.slice(0, 3).join(', ') : data.cast) : null, icon: 'fas fa-users'},
                {label: 'Премьера', value: data.release_date, icon: 'fas fa-calendar-alt'},
                {label: 'Бюджет', value: data.budget ? `$${parseInt(data.budget).toLocaleString()}` : null, icon: 'fas fa-money-bill-wave'},
                {label: 'Сборы', value: data.revenue ? `$${parseInt(data.revenue).toLocaleString()}` : null, icon: 'fas fa-chart-line'},
                {label: 'Продолжительность', value: data.runtime ? `${data.runtime} мин.` : null, icon: 'fas fa-clock'},
                {label: 'Страна', value: data.country, icon: 'fas fa-globe'},
                {label: 'Язык', value: data.language, icon: 'fas fa-language'},
                {label: 'Возрастной рейтинг', value: data.age_rating || data.rated, icon: 'fas fa-ban'},
                {label: 'Награды', value: data.awards, icon: 'fas fa-award'},
                {label: 'Теги', value: data.tagline, icon: 'fas fa-quote-right'}
            ];
            
            metadata.forEach(item => {
                if(item.value) {
                    let value = item.value;
                    if(typeof value === 'string' && value.length > 100) {
                        value = value.substring(0, 100) + '...';
                    }
                    metadataHtml += `
                        <div class="metadata-item">
                            <div class="metadata-label">
                                <i class="${item.icon} me-2"></i>${item.label}
                            </div>
                            <div class="metadata-value">${value}</div>
                        </div>
                    `;
                }
            });
            
            $('#metadataGrid').html(metadataHtml || '<div class="col-12 text-center text-white-50">Метаданные не найдены</div>');
            
            // ID связи
            let idGridHtml = '';
            const idTypes = [
                {name: 'TMDB', id: data.ids?.tmdb, color: 'var(--tmdb-blue)', icon: 'fab fa-themeisle'},
                {name: 'IMDb', id: data.ids?.imdb, color: 'var(--imdb-yellow)', icon: 'fab fa-imdb'},
                {name: 'Wikidata', id: data.ids?.wikidata, color: 'var(--wikidata-blue)', icon: 'fab fa-wikipedia-w'},
                {name: 'Kinopoisk', id: data.ids?.kinopoisk, color: 'var(--kinopoisk-orange)', icon: 'fas fa-film'},
                {name: 'Rotten Tomatoes', id: data.ids?.rotten_tomatoes, color: 'var(--rt-red)', icon: 'fas fa-tomato'},
                {name: 'Metacritic', id: data.ids?.metacritic, color: 'var(--metacritic-green)', icon: 'fas fa-star'}
            ];
            
            idTypes.forEach(id => {
                idGridHtml += `
                    <div class="id-item">
                        <div class="id-icon ${id.name.toLowerCase()}">
                            <i class="${id.icon}"></i>
                        </div>
                        <div class="id-content">
                            <div class="id-label">${id.name} ID</div>
                            <div class="id-value">${id.id ? `<code>${id.id}</code>` : '<span class="text-white-50">не найден</span>'}</div>
                        </div>
                    </div>
                `;
            });
            
            $('#idGrid').html(idGridHtml);
            
            // Сводная таблица
            fillSummaryTable(data);
            
            // Таблицы с детальными данными
            fillSourceTables(data.sources);
        }
        
        function updateSearchSteps(sources) {
            $('.flow-step').removeClass('active completed error');
            
            const steps = [
                {step: 'tmdb', check: sources.tmdb},
                {step: 'imdb', check: sources.omdb},
                {step: 'omdb', check: sources.omdb},
                {step: 'wikidata', check: sources.wikidata},
                {step: 'kinopoisk', check: sources.kinopoisk},
                {step: 'rotten', check: sources.rotten_tomatoes || (sources.omdb && sources.omdb.tomato_meter)},
                {step: 'metacritic', check: sources.metacritic || (sources.omdb && sources.omdb.metascore)}
            ];
            
            steps.forEach(item => {
                const $step = $(`.flow-step[data-step="${item.step}"]`);
                if(item.check) {
                    $step.addClass('completed');
                } else {
                    $step.addClass('error');
                }
            });
        }
        
        function fillSummaryTable(data) {
            const tbody = $('#summaryTableBody');
            tbody.empty();
            
            const sources = [
                {
                    name: 'TMDB',
                    id: data.ids?.tmdb || 'нет',
                    status: data.sources?.tmdb ? '✓ Найдено' : '✗ Не найдено',
                    rating: data.ratings?.tmdb ? `${data.ratings.tmdb}/10` : '-',
                    fields: Object.keys(data.sources?.tmdb || {}).length
                },
                {
                    name: 'IMDb/OMDb',
                    id: data.ids?.imdb || 'нет',
                    status: data.sources?.omdb ? '✓ Найдено' : '✗ Не найдено',
                    rating: data.ratings?.imdb ? `${data.ratings.imdb}/10` : '-',
                    fields: Object.keys(data.sources?.omdb || {}).length
                },
                {
                    name: 'Wikidata',
                    id: data.ids?.wikidata || 'нет',
                    status: data.sources?.wikidata ? '✓ Найдено' : '✗ Не найдено',
                    rating: '-',
                    fields: Object.keys(data.sources?.wikidata || {}).length
                },
                {
                    name: 'Kinopoisk',
                    id: data.ids?.kinopoisk || 'нет',
                    status: data.sources?.kinopoisk ? '✓ Найдено' : '✗ Не найдено',
                    rating: data.ratings?.kinopoisk ? `${data.ratings.kinopoisk}/10` : '-',
                    fields: Object.keys(data.sources?.kinopoisk || {}).length
                },
                {
                    name: 'Rotten Tomatoes',
                    id: data.ids?.rotten_tomatoes || 'нет',
                    status: data.sources?.rotten_tomatoes || data.ratings?.rotten_tomatoes ? '✓ Найдено' : '✗ Не найдено',
                    rating: data.ratings?.rotten_tomatoes ? `${data.ratings.rotten_tomatoes}%` : '-',
                    fields: Object.keys(data.sources?.rotten_tomatoes || {}).length
                },
                {
                    name: 'Metacritic',
                    id: data.ids?.metacritic || 'нет',
                    status: data.sources?.metacritic || data.ratings?.metacritic ? '✓ Найдено' : '✗ Не найдено',
                    rating: data.ratings?.metacritic ? `${data.ratings.metacritic}/100` : '-',
                    fields: Object.keys(data.sources?.metacritic || {}).length
                }
            ];
            
            sources.forEach(source => {
                const statusClass = source.status.includes('✓') ? 'bg-success' : 'bg-danger';
                const row = `
                    <tr>
                        <td><strong>${source.name}</strong></td>
                        <td><code>${source.id}</code></td>
                        <td><span class="badge ${statusClass}">${source.status}</span></td>
                        <td><strong>${source.rating}</strong></td>
                        <td>${source.fields} полей</td>
                    </tr>
                `;
                tbody.append(row);
            });
        }
        
        function fillSourceTables(sources) {
            fillTable('#tmdbTableBody', sources.tmdb || {});
            fillTable('#omdbTableBody', sources.omdb || {});
            fillTable('#wikidataTableBody', sources.wikidata || {});
            fillTable('#kinopoiskTableBody', sources.kinopoisk || {});
            fillTable('#rottenTableBody', sources.rotten_tomatoes || {});
            fillTable('#metacriticTableBody', sources.metacritic || {});
        }
        
        function fillTable(selector, data) {
            const tbody = $(selector);
            tbody.empty();
            
            if (!data || Object.keys(data).length === 0) {
                tbody.append('<tr><td colspan="2" class="text-center text-white-50">Данные отсутствуют</td></tr>');
                return;
            }
            
            for(const [key, value] of Object.entries(data)) {
                if(value !== null && value !== undefined && value !== '' && !Array.isArray(value)) {
                    let displayValue = value;
                    
                    if(typeof value === 'object') {
                        displayValue = JSON.stringify(value, null, 2);
                    }
                    
                    if(displayValue.toString().length > 150) {
                        displayValue = displayValue.toString().substring(0, 150) + '...';
                    }
                    
                    const row = `
                        <tr>
                            <td><strong>${formatKey(key)}</strong></td>
                            <td style="word-break: break-word;">${displayValue}</td>
                        </tr>
                    `;
                    tbody.append(row);
                }
            }
        }
        
        function formatKey(key) {
            return key.replace(/_/g, ' ')
                     .replace(/([A-Z])/g, ' $1')
                     .replace(/^./, str => str.toUpperCase())
                     .trim();
        }
        
        // Функции для парсера
        window.startBatchParse = function() {
            if(parserInProgress) {
                addParserLog('Подождите, идет парсинг...', 'warning');
                return;
            }
            
            const fileInput = document.getElementById('parserFileInput');
            if(!fileInput.files.length) {
                alert('Выберите файл!');
                return;
            }
            
            const file = fileInput.files[0];
            const threads = document.getElementById('parserThreads').value;
            
            const reader = new FileReader();
            reader.onload = function(e) {
                startParser('parse_file', { content: e.target.result, filename: file.name, threads: threads });
            };
            reader.readAsText(file);
        };
        
        window.startTextParse = function() {
            if(parserInProgress) {
                addParserLog('Подождите, идет парсинг...', 'warning');
                return;
            }
            
            const text = document.getElementById('parserTextInput').value.trim();
            if(!text) {
                alert('Введите текст для парсинга!');
                return;
            }
            
            const threads = document.getElementById('parserThreads').value;
            startParser('parse_text', { content: text, threads: threads });
        };
        
        function startParser(action, data) {
            parserInProgress = true;
            
            // Показываем секцию прогресса
            $('#parserProgressSection').show();
            $('#parserResultsSection').hide();
            $('#parserLogContainer').empty();
            $('#parserProgressBar').css('width', '0%');
            $('#parserProgressText').text('Подготовка...');
            
            const formData = new FormData();
            formData.append('action', action === 'parse_file' ? 'parse_file' : 'parse_text');
            formData.append('threads', data.threads);
            
            if(action === 'parse_file') {
                // Создаем временный файл
                const blob = new Blob([data.content], { type: 'text/plain' });
                const tempFile = new File([blob], data.filename);
                formData.append('file', tempFile);
            } else {
                formData.append('text', data.content);
            }
            
            // Отправляем запрос
            $.ajax({
                url: 'parser.php',
                method: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                dataType: 'json',
                xhr: function() {
                    const xhr = new XMLHttpRequest();
                    
                    xhr.upload.addEventListener('progress', function(e) {
                        if(e.lengthComputable) {
                            const percent = Math.round((e.loaded / e.total) * 100);
                            $('#parserProgressBar').css('width', percent + '%');
                            $('#parserProgressText').text(`Загрузка: ${percent}%`);
                        }
                    });
                    
                    return xhr;
                },
                success: function(response) {
                    parserInProgress = false;
                    
                    if(response.success) {
                        $('#parserProgressBar').css('width', '100%');
                        $('#parserProgressText').text('Готово!');
                        
                        // Показываем результаты
                        $('#parserResultsInfo').html(`
                            <div class="alert alert-success">
                                <strong>Парсинг завершен!</strong><br>
                                Всего фильмов: ${response.total}<br>
                                Успешно обработано: ${response.parsed}<br>
                                Файлы сохранены в папке parsed_results/
                            </div>
                        `);
                        
                        // Добавляем логи
                        if(response.log) {
                            response.log.forEach(log => {
                                addParserLog(log.message, log.type);
                            });
                        }
                        
                        // Показываем секцию результатов
                        $('#parserResultsSection').show();
                        
                        // Настраиваем ссылки для скачивания
                        // (В реальном проекте нужно получить имена файлов от сервера)
                        const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
                        $('#downloadJsonBtn').attr('href', `parsed_results/movies_${timestamp}.json`);
                        $('#downloadCsvBtn').attr('href', `parsed_results/movies_${timestamp}.csv`);
                        
                    } else {
                        $('#parserProgressText').text('Ошибка!');
                        addParserLog('Ошибка: ' + response.message, 'error');
                    }
                },
                error: function(xhr, status, error) {
                    parserInProgress = false;
                    $('#parserProgressText').text('Ошибка сети!');
                    addParserLog('Ошибка сети: ' + error, 'error');
                    console.error('Parser error:', xhr.responseText);
                }
            });
            
            // Симуляция прогресса для файлов
            simulateParserProgress();
        }
        
        function simulateParserProgress() {
            let progress = 0;
            const interval = setInterval(() => {
                if(parserInProgress && progress < 90) {
                    progress += 5;
                    $('#parserProgressBar').css('width', progress + '%');
                    $('#parserProgressText').text(`Обработка: ${progress}%`);
                } else if(!parserInProgress) {
                    clearInterval(interval);
                }
            }, 500);
        }
    });
    </script>
</body>
</html>