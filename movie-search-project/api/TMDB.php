<?php
// api/TMDB.php - ИСПРАВЛЕННЫЙ
class TMDB {
    private $apiKey = 'e9c02cd1bdfc5f97201c32c79a861715'; // Ваш ключ TMDB
    private $baseUrl = 'https://api.themoviedb.org/3';
    
    public function searchMovie($query, $language = 'ru') {
        $url = $this->baseUrl . '/search/movie?api_key=' . $this->apiKey . 
               '&query=' . urlencode($query) . '&language=' . $language . '&page=1';
        
        $data = $this->makeRequest($url);
        
        if (empty($data['results'][0])) {
            return null;
        }
        
        $movie = $data['results'][0];
        return $this->getMovieDetails($movie['id'], $language);
    }
    
    public function getMovieDetails($tmdbId, $language = 'ru') {
        $url = $this->baseUrl . '/movie/' . $tmdbId . '?api_key=' . $this->apiKey . 
               '&language=' . $language . '&append_to_response=credits,external_ids';
        
        $data = $this->makeRequest($url);
        
        if (!$data || empty($data['id'])) {
            return null;
        }
        
        // Жанры
        $genres = [];
        if (!empty($data['genres'])) {
            foreach ($data['genres'] as $genre) {
                $genres[] = $genre['name'];
            }
        }
        
        // Страны
        $countries = [];
        if (!empty($data['production_countries'])) {
            foreach ($data['production_countries'] as $country) {
                $countries[] = $country['name'];
            }
        }
        
        // Языки
        $languages = [];
        if (!empty($data['spoken_languages'])) {
            foreach ($data['spoken_languages'] as $lang) {
                $languages[] = $lang['english_name'];
            }
        }
        
        // Режиссер
        $director = '';
        if (!empty($data['credits']['crew'])) {
            foreach ($data['credits']['crew'] as $person) {
                if ($person['job'] === 'Director') {
                    $director = $person['name'];
                    break;
                }
            }
        }
        
        // Актеры
        $cast = [];
        if (!empty($data['credits']['cast'])) {
            $i = 0;
            foreach ($data['credits']['cast'] as $actor) {
                if ($i++ < 5) {
                    $cast[] = $actor['name'];
                }
            }
        }
        
        return [
            'id' => $data['id'],
            'title' => $data['title'] ?? '',
            'original_title' => $data['original_title'] ?? '',
            'overview' => $data['overview'] ?? '',
            'release_date' => $data['release_date'] ?? '',
            'runtime' => $data['runtime'] ?? 0,
            'poster_url' => $data['poster_path'] ? 
                'https://image.tmdb.org/t/p/w500' . $data['poster_path'] : null,
            'backdrop_url' => $data['backdrop_path'] ? 
                'https://image.tmdb.org/t/p/w1280' . $data['backdrop_path'] : null,
            'vote_average' => $data['vote_average'] ?? 0,
            'vote_count' => $data['vote_count'] ?? 0,
            'popularity' => $data['popularity'] ?? 0,
            'imdb_id' => $data['imdb_id'] ?? null,
            'wikidata_id' => null, // TMDB не возвращает Wikidata ID напрямую
            'genres' => $genres,
            'production_countries' => $countries,
            'spoken_languages' => $languages,
            'director' => $director,
            'cast' => $cast,
            'budget' => $data['budget'] ?? 0,
            'revenue' => $data['revenue'] ?? 0,
            'status' => $data['status'] ?? '',
            'tagline' => $data['tagline'] ?? '',
            'homepage' => $data['homepage'] ?? ''
        ];
    }
    
    public function findByIMDbId($imdbId, $language = 'ru') {
        $url = $this->baseUrl . '/find/' . $imdbId . '?api_key=' . $this->apiKey . 
               '&external_source=imdb_id&language=' . $language;
        
        $data = $this->makeRequest($url);
        
        if (!empty($data['movie_results'][0]['id'])) {
            return $this->getMovieDetails($data['movie_results'][0]['id'], $language);
        }
        
        return null;
    }
    
    private function makeRequest($url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_USERAGENT, 'MovieSearchPro/1.0');
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            error_log("TMDB API Error: HTTP $httpCode for URL: $url");
            return null;
        }
        
        return json_decode($response, true);
    }
}
?>