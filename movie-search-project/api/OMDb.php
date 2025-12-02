<?php
// api/OMDb.php
class OMDb {
    private $apiKey = '6443ef71';
    
    public function getByImdbId($imdbId) {
        $url = "https://www.omdbapi.com/?apikey={$this->apiKey}&i={$imdbId}&plot=short";
        
        $data = $this->makeRequest($url);
        
        if (!$data || ($data['Response'] ?? '') !== 'True') {
            return null;
        }
        
        $tomatoMeter = null;
        $rottenTomatoesId = null;
        $metascore = null;
        
        if (!empty($data['Ratings'])) {
            foreach ($data['Ratings'] as $rating) {
                if ($rating['Source'] === 'Rotten Tomatoes') {
                    $tomatoMeter = intval(str_replace('%', '', $rating['Value']));
                } elseif ($rating['Source'] === 'Metacritic') {
                    $metascore = intval(str_replace('/100', '', $rating['Value']));
                }
            }
        }
        
        // Пытаемся извлечь Rotten Tomatoes ID из Website
        if (!empty($data['Website']) && strpos($data['Website'], 'rottentomatoes.com') !== false) {
            if (preg_match('/\/m\/([^\/]+)/', $data['Website'], $matches)) {
                $rottenTomatoesId = $matches[1];
            }
        }
        
        // Пытаемся извлечь Metacritic ID
        if (!empty($data['Website']) && strpos($data['Website'], 'metacritic.com') !== false) {
            if (preg_match('/\/movie\/([^\/]+)/', $data['Website'], $matches)) {
                $metacriticId = 'mc-' . $matches[1];
            }
        }
        
        // Парсим жанры
        $genres = !empty($data['Genre']) ? array_map('trim', explode(',', $data['Genre'])) : [];
        
        // Парсим актеров
        $actors = !empty($data['Actors']) ? array_map('trim', explode(',', $data['Actors'])) : [];
        
        // Парсим страну
        $countries = !empty($data['Country']) ? array_map('trim', explode(',', $data['Country'])) : [];
        
        // Парсим языки
        $languages = !empty($data['Language']) ? array_map('trim', explode(',', $data['Language'])) : [];
        
        return [
            'imdb_id' => $data['imdbID'] ?? '',
            'title' => $data['Title'] ?? '',
            'year' => $data['Year'] ?? '',
            'rated' => $data['Rated'] ?? '',
            'released' => $this->formatDate($data['Released'] ?? ''),
            'runtime' => $this->parseRuntime($data['Runtime'] ?? ''),
            'genre' => $data['Genre'] ?? '',
            'genres' => $genres,
            'director' => $data['Director'] ?? '',
            'writer' => $data['Writer'] ?? '',
            'actors' => $data['Actors'] ?? '',
            'actors_array' => $actors,
            'plot' => $data['Plot'] ?? '',
            'language' => $data['Language'] ?? '',
            'languages' => $languages,
            'country' => $data['Country'] ?? '',
            'countries' => $countries,
            'awards' => $data['Awards'] ?? '',
            'poster' => ($data['Poster'] ?? '') !== 'N/A' ? $data['Poster'] : null,
            'imdb_rating' => ($data['imdbRating'] ?? '') !== 'N/A' ? floatval($data['imdbRating']) : null,
            'imdb_votes' => ($data['imdbVotes'] ?? '') !== 'N/A' ? str_replace(',', '', $data['imdbVotes']) : null,
            'metascore' => $metascore,
            'tomato_meter' => $tomatoMeter,
            'rotten_tomatoes_id' => $rottenTomatoesId,
            'metacritic_id' => $metacriticId ?? null,
            'type' => $data['Type'] ?? '',
            'dvd' => $this->formatDate($data['DVD'] ?? ''),
            'box_office' => $this->parseBoxOffice($data['BoxOffice'] ?? ''),
            'production' => $data['Production'] ?? '',
            'website' => $data['Website'] ?? '',
            'total_seasons' => $data['totalSeasons'] ?? null
        ];
    }
    
    public function getByTitle($title) {
        $url = "https://www.omdbapi.com/?apikey={$this->apiKey}&t=" . urlencode($title) . '&plot=short';
        
        $data = $this->makeRequest($url);
        
        if (!$data || ($data['Response'] ?? '') !== 'True') {
            return null;
        }
        
        return $this->getByImdbId($data['imdbID'] ?? '');
    }
    
    private function parseRuntime($runtime) {
        if (preg_match('/(\d+)\s*min/', $runtime, $matches)) {
            return intval($matches[1]);
        }
        return $runtime;
    }
    
    private function parseBoxOffice($boxOffice) {
        if ($boxOffice === 'N/A' || empty($boxOffice)) {
            return null;
        }
        
        // Удаляем символы валюты и пробелы
        $boxOffice = str_replace(['$', ',', ' '], '', $boxOffice);
        
        if (is_numeric($boxOffice)) {
            return number_format(floatval($boxOffice), 0, '.', ',') . ' $';
        }
        
        return $boxOffice;
    }
    
    private function formatDate($dateString) {
        if ($dateString === 'N/A' || empty($dateString)) {
            return null;
        }
        
        try {
            $date = new DateTime($dateString);
            return $date->format('Y-m-d');
        } catch (Exception $e) {
            return $dateString;
        }
    }
    
    private function makeRequest($url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
    }
}
?>