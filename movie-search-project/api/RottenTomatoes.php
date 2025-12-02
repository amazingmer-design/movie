<?php
// api/RottenTomatoes.php - ИСПРАВЛЕННЫЙ И РАБОЧИЙ
class RottenTomatoes {
    public function getById($rtId) {
        $url = "https://www.rottentomatoes.com/m/" . urlencode($rtId);
        
        $html = $this->makeRequest($url);
        
        if (!$html) {
            return null;
        }
        
        return $this->parseRottenTomatoesHTML($html, $rtId);
    }
    
    public function searchByTitle($title, $year = '') {
        $searchTitle = $this->formatTitleForURL($title);
        $url = "https://www.rottentomatoes.com/m/" . $searchTitle;
        
        if (!empty($year)) {
            $url .= "_" . $year;
        }
        
        $html = $this->makeRequest($url);
        
        if (!$html) {
            // Пробуем через поиск
            return $this->searchThroughForm($title, $year);
        }
        
        $data = $this->parseRottenTomatoesHTML($html, $searchTitle);
        return $data;
    }
    
    private function parseRottenTomatoesHTML($html, $rtId) {
        $data = [
            'id' => $rtId,
            'title' => '',
            'rating' => null,
            'audience_score' => null,
            'critics_consensus' => null,
            'reviews_count' => null,
            'fresh' => null,
            'rotten' => null,
            'certified_fresh' => false,
            'genres' => [],
            'director' => '',
            'runtime' => '',
            'release_date' => '',
            'box_office' => ''
        ];
        
        // Извлекаем заголовок
        if (preg_match('/<h1[^>]*class="title"[^>]*>(.*?)<\/h1>/si', $html, $matches)) {
            $data['title'] = strip_tags(trim($matches[1]));
        }
        
        // Tomatometer (рейтинг критиков)
        if (preg_match('/tomatometerscore["\': ]+(\d+)/', $html, $matches)) {
            $data['rating'] = intval($matches[1]);
        } elseif (preg_match('/<score-board[^>]*tomatometerscore="(\d+)"[^>]*>/', $html, $matches)) {
            $data['rating'] = intval($matches[1]);
        }
        
        // Audience Score (рейтинг зрителей)
        if (preg_match('/audiencescore["\': ]+(\d+)/', $html, $matches)) {
            $data['audience_score'] = intval($matches[1]);
        } elseif (preg_match('/<score-board[^>]*audiencescore="(\d+)"[^>]*>/', $html, $matches)) {
            $data['audience_score'] = intval($matches[1]);
        }
        
        // Certified Fresh
        if (strpos($html, 'certified-fresh') !== false) {
            $data['certified_fresh'] = true;
        }
        
        // Консенсус критиков
        if (preg_match('/critics-consensus["\':\s]+>([^<]+)/', $html, $matches)) {
            $data['critics_consensus'] = trim($matches[1]);
        }
        
        // Количество отзывов
        if (preg_match('/reviewsCount["\': ]+(\d+)/', $html, $matches)) {
            $data['reviews_count'] = intval($matches[1]);
        }
        
        // Fresh/Rotten счетчики
        if (preg_match('/"fresh":(\d+)/', $html, $matches)) {
            $data['fresh'] = intval($matches[1]);
        }
        if (preg_match('/"rotten":(\d+)/', $html, $matches)) {
            $data['rotten'] = intval($matches[1]);
        }
        
        // Жанры
        if (preg_match_all('/"genre":\[([^\]]+)\]/', $html, $matches)) {
            $genres = explode(',', $matches[1][0]);
            foreach ($genres as $genre) {
                $genre = trim($genre, ' "\'');
                if ($genre) {
                    $data['genres'][] = $genre;
                }
            }
        }
        
        // Режиссер
        if (preg_match('/Director["\':\s]+<a[^>]*>([^<]+)/', $html, $matches)) {
            $data['director'] = trim($matches[1]);
        }
        
        // Продолжительность
        if (preg_match('/Runtime["\':\s]+([\dh\s]+min)/', $html, $matches)) {
            $data['runtime'] = trim($matches[1]);
        }
        
        // Дата выхода
        if (preg_match('/Release Date["\':\s]+([^<]+)/', $html, $matches)) {
            $data['release_date'] = trim($matches[1]);
        }
        
        // Кассовые сборы
        if (preg_match('/Box Office["\':\s]+\$([\d,]+)/', $html, $matches)) {
            $data['box_office'] = '$' . $matches[1];
        }
        
        return $data;
    }
    
    private function searchThroughForm($title, $year = '') {
        $searchQuery = urlencode($title);
        $url = "https://www.rottentomatoes.com/search?search=" . $searchQuery;
        
        $html = $this->makeRequest($url);
        
        if (!$html) {
            return null;
        }
        
        // Ищем первый результат
        if (preg_match('/\/m\/([^"]+)"[^>]*>([^<]+)<\/a>/', $html, $matches)) {
            $rtId = $matches[1];
            return $this->getById($rtId);
        }
        
        return null;
    }
    
    private function formatTitleForURL($title) {
        $title = strtolower($title);
        $title = preg_replace('/[^a-z0-9\s]/', '', $title);
        $title = preg_replace('/\s+/', '_', $title);
        return $title;
    }
    
    private function makeRequest($url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
        curl_setopt($ch, CURLOPT_REFERER, 'https://www.rottentomatoes.com/');
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
            'Accept-Language: en-US,en;q=0.5',
            'Connection: keep-alive',
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            error_log("Rotten Tomatoes request failed: HTTP $httpCode for $url");
            return null;
        }
        
        return $response;
    }
}
?>