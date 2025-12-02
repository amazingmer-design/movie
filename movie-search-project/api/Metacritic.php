<?php
// api/Metacritic.php
class Metacritic {
    public function getById($metacriticId) {
        // Убираем префикс если есть
        $metacriticId = str_replace('mc-', '', $metacriticId);
        
        $url = "https://www.metacritic.com/movie/" . urlencode($metacriticId);
        
        $html = $this->makeRequest($url);
        
        if (!$html) {
            return null;
        }
        
        // Парсим HTML для извлечения данных
        $data = $this->parseMetacriticHTML($html);
        $data['id'] = 'mc-' . $metacriticId;
        $data['url'] = $url;
        
        return $data;
    }
    
    public function searchByTitle($title, $year = '') {
        // Формируем URL для поиска
        $searchTitle = $this->formatTitleForURL($title);
        $url = "https://www.metacritic.com/movie/" . $searchTitle;
        
        if (!empty($year)) {
            $url .= '-' . $year;
        }
        
        $html = $this->makeRequest($url);
        
        if (!$html) {
            // Пробуем поиск через поисковую форму
            return $this->searchThroughForm($title, $year);
        }
        
        $data = $this->parseMetacriticHTML($html);
        $data['id'] = 'mc-' . $searchTitle . (!empty($year) ? '-' . $year : '');
        $data['url'] = $url;
        
        return $data;
    }
    
    private function parseMetacriticHTML($html) {
        $data = [
            'title' => null,
            'metascore' => null,
            'user_score' => null,
            'summary' => null,
            'release_date' => null,
            'runtime' => null,
            'rating' => null,
            'genres' => [],
            'director' => null,
            'cast' => [],
            'critic_reviews_count' => null,
            'user_reviews_count' => null,
            'details' => []
        ];
        
        // Извлекаем заголовок
        if (preg_match('/<h1[^>]*>(.*?)<\/h1>/si', $html, $matches)) {
            $data['title'] = strip_tags(trim($matches[1]));
        }
        
        // Извлекаем Metascore (критики)
        if (preg_match('/<div[^>]*class="ms_wrapper"[^>]*>.*?<div[^>]*class="metascore_w[^>]*>(\d+)<\/div>/si', $html, $matches)) {
            $data['metascore'] = intval($matches[1]);
        } elseif (preg_match('/<span[^>]*class="metascore_w"[^>]*>(\d+)<\/span>/si', $html, $matches)) {
            $data['metascore'] = intval($matches[1]);
        }
        
        // Извлекаем User Score
        if (preg_match('/<div[^>]*class="us_wrapper"[^>]*>.*?<div[^>]*class="metascore_w"[^>]*>([\d\.]+)<\/div>/si', $html, $matches)) {
            $data['user_score'] = floatval($matches[1]);
        } elseif (preg_match('/<div[^>]*class="user"[^>]*>.*?<div[^>]*class="score"[^>]*>([\d\.]+)<\/div>/si', $html, $matches)) {
            $data['user_score'] = floatval($matches[1]);
        }
        
        // Извлекаем описание
        if (preg_match('/<div[^>]*class="summary"[^>]*>(.*?)<\/div>/si', $html, $matches)) {
            $data['summary'] = strip_tags(trim($matches[1]));
        } elseif (preg_match('/<span[^>]*class="blurb blurb_collapsed"[^>]*>(.*?)<\/span>/si', $html, $matches)) {
            $data['summary'] = strip_tags(trim($matches[1]));
        }
        
        // Извлекаем детали из раздела Product Details
        if (preg_match('/<div[^>]*class="details"[^>]*>(.*?)<\/div>/si', $html, $detailsMatch)) {
            $detailsHtml = $detailsMatch[1];
            
            // Режиссер
            if (preg_match('/<span[^>]*>Director:<\/span>\s*<span[^>]*>(.*?)<\/span>/si', $detailsHtml, $matches)) {
                $data['director'] = strip_tags(trim($matches[1]));
            }
            
            // Дата выхода
            if (preg_match('/<span[^>]*>Release Date:<\/span>\s*<span[^>]*>(.*?)<\/span>/si', $detailsHtml, $matches)) {
                $data['release_date'] = strip_tags(trim($matches[1]));
                // Извлекаем год из даты
                if (preg_match('/(\d{4})/', $data['release_date'], $yearMatch)) {
                    $data['year'] = $yearMatch[1];
                }
            }
            
            // Продолжительность
            if (preg_match('/<span[^>]*>Runtime:<\/span>\s*<span[^>]*>(.*?)<\/span>/si', $detailsHtml, $matches)) {
                $data['runtime'] = strip_tags(trim($matches[1]));
            }
            
            // Возрастной рейтинг
            if (preg_match('/<span[^>]*>Rating:<\/span>\s*<span[^>]*>(.*?)<\/span>/si', $detailsHtml, $matches)) {
                $data['rating'] = strip_tags(trim($matches[1]));
            }
            
            // Жанры
            if (preg_match('/<span[^>]*>Genre\(s\):<\/span>\s*<span[^>]*>(.*?)<\/span>/si', $detailsHtml, $matches)) {
                $genresText = strip_tags(trim($matches[1]));
                $data['genres'] = array_map('trim', explode(',', $genresText));
            }
        }
        
        // Извлекаем количество отзывов критиков
        if (preg_match('/<div[^>]*class="score_summary"[^>]*>.*?<span[^>]*class="count"[^>]*>.*?<a[^>]*>(\d+)\s*Critic Reviews?<\/a>/si', $html, $matches)) {
            $data['critic_reviews_count'] = intval($matches[1]);
        }
        
        // Извлекаем количество пользовательских отзывов
        if (preg_match('/<div[^>]*class="score_summary"[^>]*>.*?<span[^>]*class="count"[^>]*>.*?<a[^>]*>(\d+)\s*Ratings?<\/a>/si', $html, $matches)) {
            $data['user_reviews_count'] = intval($matches[1]);
        }
        
        // Извлекаем актеров (первые 5)
        if (preg_match_all('/<div[^>]*class="summary_cast"[^>]*>.*?<a[^>]*>(.*?)<\/a>/si', $html, $matches)) {
            $data['cast'] = array_slice(array_map('strip_tags', $matches[1]), 0, 5);
        }
        
        return $data;
    }
    
    private function searchThroughForm($title, $year = '') {
        // Формируем URL для поиска
        $searchUrl = "https://www.metacritic.com/search/movie/" . urlencode($title) . "/results";
        
        $html = $this->makeRequest($searchUrl);
        
        if (!$html) {
            return null;
        }
        
        // Ищем результаты поиска
        if (preg_match('/<a[^>]*href="\/movie\/([^"]+)"[^>]*>.*?<h3[^>]*>(.*?)<\/h3>/si', $html, $matches)) {
            $movieId = $matches[1];
            $movieTitle = strip_tags($matches[2]);
            
            // Проверяем совпадение по году если указан
            if (!empty($year) && preg_match('/\((\d{4})\)/', $movieTitle, $yearMatch)) {
                if ($yearMatch[1] == $year) {
                    return $this->getById($movieId);
                }
            } else {
                return $this->getById($movieId);
            }
        }
        
        return null;
    }
    
    private function formatTitleForURL($title) {
        // Преобразуем название для URL Metacritic
        $title = mb_strtolower($title, 'UTF-8');
        $title = preg_replace('/[^a-z0-9\s-]/', '', $title);
        $title = preg_replace('/\s+/', '-', $title);
        $title = preg_replace('/-+/', '-', $title);
        return $title;
    }
    
    private function makeRequest($url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36');
        curl_setopt($ch, CURLOPT_REFERER, 'https://www.metacritic.com/');
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
            'Accept-Language: en-US,en;q=0.5',
            'Connection: keep-alive',
            'Upgrade-Insecure-Requests: 1',
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            // Пробуем альтернативный метод
            return $this->makeRequestAlternative($url);
        }
        
        return $response;
    }
    
    private function makeRequestAlternative($url) {
        // Альтернативный метод через file_get_contents с контекстом
        $options = [
            'http' => [
                'method' => 'GET',
                'header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36\r\n"
                         . "Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8\r\n"
                         . "Accept-Language: en-US,en;q=0.5\r\n"
                         . "Referer: https://www.metacritic.com/\r\n"
            ]
        ];
        
        $context = stream_context_create($options);
        
        try {
            $response = @file_get_contents($url, false, $context);
            return $response ?: null;
        } catch (Exception $e) {
            return null;
        }
    }
}
?>