<?php
// api/Kinopoisk.php
class Kinopoisk {
    private $apiKey = '8627ea8b-f4cc-4923-a7b5-732c97efc7dd';
    private $baseUrl = 'https://kinopoiskapiunofficial.tech/api/v2.2/films';
    
    public function getById($kinopoiskId) {
        $url = $this->baseUrl . '/' . $kinopoiskId;
        
        $headers = [
            'X-API-KEY: ' . $this->apiKey,
            'Content-Type: application/json'
        ];
        
        $data = $this->makeRequest($url, $headers);
        
        if (!$data || empty($data['kinopoiskId'])) {
            return null;
        }
        
        $countries = [];
        if (!empty($data['countries'])) {
            foreach ($data['countries'] as $country) {
                $countries[] = $country['country'];
            }
        }
        
        $genres = [];
        if (!empty($data['genres'])) {
            foreach ($data['genres'] as $genre) {
                $genres[] = $genre['genre'];
            }
        }
        
        // Извлекаем TMDB ID из externalId
        $tmdbId = null;
        if (!empty($data['externalId'])) {
            if (!empty($data['externalId']['tmdb'])) {
                $tmdbId = $data['externalId']['tmdb'];
            } elseif (!empty($data['externalId']['imdb'])) {
                // IMDb ID уже есть в основном поле
            }
        }
        
        return [
            'kinopoisk_id' => $data['kinopoiskId'],
            'imdb_id' => $data['imdbId'] ?? null,
            'tmdb_id' => $tmdbId,
            'title_ru' => $data['nameRu'] ?? '',
            'title_en' => $data['nameEn'] ?? '',
            'title_original' => $data['nameOriginal'] ?? '',
            'year' => $data['year'] ?? '',
            'description' => $data['description'] ?? '',
            'slogan' => $data['slogan'] ?? '',
            'rating_kp' => $data['ratingKinopoisk'] ?? null,
            'rating_imdb' => $data['ratingImdb'] ?? null,
            'rating_film_critics' => $data['ratingFilmCritics'] ?? null,
            'rating_rf_critics' => $data['ratingRfCritics'] ?? null,
            'rating_await' => $data['ratingAwait'] ?? null,
            'film_length' => $data['filmLength'] ?? 0,
            'countries' => $countries,
            'genres' => $genres,
            'poster_url' => $data['posterUrl'] ?? '',
            'poster_url_preview' => $data['posterUrlPreview'] ?? '',
            'cover_url' => $data['coverUrl'] ?? '',
            'logo_url' => $data['logoUrl'] ?? '',
            'web_url' => $data['webUrl'] ?? '',
            'premiere_ru' => $data['premiereRu'] ?? '',
            'premiere_world' => $data['premiereWorld'] ?? '',
            'serial' => $data['serial'] ?? false,
            'short_film' => $data['shortFilm'] ?? false
        ];
    }
    
    public function searchId($title, $year = '') {
        $url = $this->baseUrl . '?keyword=' . urlencode($title) . '&page=1';
        
        $headers = [
            'X-API-KEY: ' . $this->apiKey,
            'Content-Type: application/json'
        ];
        
        $data = $this->makeRequest($url, $headers);
        
        if (!$data || empty($data['items'])) {
            return null;
        }
        
        // Ищем лучшее совпадение
        $bestMatch = null;
        $bestScore = 0;
        
        foreach ($data['items'] as $item) {
            $score = 0;
            
            // Совпадение по году
            if (!empty($year) && !empty($item['year']) && $item['year'] == $year) {
                $score += 30;
            }
            
            // Точное совпадение русского названия
            if (!empty($item['nameRu']) && mb_strtolower($item['nameRu']) === mb_strtolower($title)) {
                $score += 50;
            }
            
            // Частичное совпадение русского названия
            if (!empty($item['nameRu']) && stripos($item['nameRu'], $title) !== false) {
                $score += 20;
            }
            
            // Точное совпадение английского названия
            if (!empty($item['nameEn']) && mb_strtolower($item['nameEn']) === mb_strtolower($title)) {
                $score += 40;
            }
            
            // Частичное совпадение английского названия
            if (!empty($item['nameEn']) && stripos($item['nameEn'], $title) !== false) {
                $score += 15;
            }
            
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $item['kinopoiskId'];
            }
        }
        
        // Если нашли хорошее совпадение (более 30 баллов) или возвращаем первый результат
        if ($bestScore > 30) {
            return $bestMatch;
        } elseif (!empty($data['items'][0]['kinopoiskId'])) {
            return $data['items'][0]['kinopoiskId'];
        }
        
        return null;
    }
    
    private function makeRequest($url, $headers = []) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_USERAGENT, 'MovieSearchProUltimate/1.0');
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            return null;
        }
        
        return json_decode($response, true);
    }
}
?>