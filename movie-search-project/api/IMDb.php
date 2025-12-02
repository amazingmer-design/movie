<?php
// api/IMDB.php - Парсинг данных с IMDb
class IMDB {
    public function getByImdbId($imdbId) {
        $url = "https://www.imdb.com/title/$imdbId/";
        
        $html = $this->makeRequest($url);
        
        if (!$html) {
            return null;
        }
        
        return $this->parseIMDbHTML($html, $imdbId);
    }
    
    public function getByTitle($title, $year = '') {
        $searchQuery = urlencode($title);
        $url = "https://www.imdb.com/find?q=$searchQuery&s=tt&ttype=ft";
        
        $html = $this->makeRequest($url);
        
        if (!$html) {
            return null;
        }
        
        // Ищем первый результат
        if (preg_match('/\/title\/(tt\d+)\/[^"]*"[^>]*>([^<]+)<\/a>/', $html, $matches)) {
            $imdbId = $matches[1];
            return $this->getByImdbId($imdbId);
        }
        
        return null;
    }
    
    private function parseIMDbHTML($html, $imdbId) {
        $data = [
            'imdb_id' => $imdbId,
            'title' => '',
            'year' => '',
            'rating' => null,
            'votes' => null,
            'genres' => [],
            'runtime' => '',
            'release_date' => '',
            'director' => '',
            'writer' => '',
            'stars' => [],
            'plot' => '',
            'countries' => [],
            'languages' => [],
            'budget' => '',
            'box_office' => '',
            'awards' => ''
        ];
        
        // Извлекаем заголовок
        if (preg_match('/<h1[^>]*>([^<]+)<\/h1>/', $html, $matches)) {
            $data['title'] = trim($matches[1]);
            
            // Извлекаем год из заголовка
            if (preg_match('/\((\d{4})\)/', $data['title'], $yearMatch)) {
                $data['year'] = $yearMatch[1];
                $data['title'] = str_replace($yearMatch[0], '', $data['title']);
                $data['title'] = trim($data['title']);
            }
        }
        
        // Рейтинг
        if (preg_match('/ratingValue["\': ]+([\d\.]+)/', $html, $matches)) {
            $data['rating'] = floatval($matches[1]);
        }
        
        // Количество голосов
        if (preg_match('/ratingCount["\': ]+([\d,]+)/', $html, $matches)) {
            $data['votes'] = str_replace(',', '', $matches[1]);
        }
        
        // Жанры
        if (preg_match_all('/href="\/genre\/([^"]+)/', $html, $matches)) {
            $data['genres'] = array_unique($matches[1]);
        }
        
        // Продолжительность
        if (preg_match('/Runtime["\': ]+([\dh\s]+min)/', $html, $matches)) {
            $data['runtime'] = trim($matches[1]);
        }
        
        // Дата выхода
        if (preg_match('/Release date["\': ]+([^<]+)/', $html, $matches)) {
            $data['release_date'] = trim($matches[1]);
        }
        
        // Режиссер
        if (preg_match('/Director["\':\s]+<a[^>]*>([^<]+)/', $html, $matches)) {
            $data['director'] = trim($matches[1]);
        }
        
        // Сценарист
        if (preg_match('/Writer["\':\s]+<a[^>]*>([^<]+)/', $html, $matches)) {
            $data['writer'] = trim($matches[1]);
        }
        
        // Актеры
        if (preg_match_all('/Stars["\':\s]+<a[^>]*>([^<]+)/', $html, $matches)) {
            $data['stars'] = array_slice(array_unique($matches[1]), 0, 5);
        }
        
        // Описание сюжета
        if (preg_match('/summary_text["\':\s]+>([^<]+)/', $html, $matches)) {
            $data['plot'] = trim($matches[1]);
        }
        
        // Страны
        if (preg_match('/Country["\':\s]+<a[^>]*>([^<]+)/', $html, $matches)) {
            $data['countries'][] = trim($matches[1]);
        }
        
        // Языки
        if (preg_match('/Language["\':\s]+<a[^>]*>([^<]+)/', $html, $matches)) {
            $data['languages'][] = trim($matches[1]);
        }
        
        // Бюджет
        if (preg_match('/Budget["\':\s]+\$([\d,]+)/', $html, $matches)) {
            $data['budget'] = '$' . $matches[1];
        }
        
        // Кассовые сборы
        if (preg_match('/Gross worldwide["\':\s]+\$([\d,]+)/', $html, $matches)) {
            $data['box_office'] = '$' . $matches[1];
        }
        
        // Награды
        if (preg_match('/Awards["\':\s]+([^<]+)/', $html, $matches)) {
            $data['awards'] = trim($matches[1]);
        }
        
        return $data;
    }
    
    private function makeRequest($url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
        curl_setopt($ch, CURLOPT_REFERER, 'https://www.imdb.com/');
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
            error_log("IMDb request failed: HTTP $httpCode for $url");
            return null;
        }
        
        return $response;
    }
}
?>