<?php
// api/Wikidata.php
class Wikidata {
    public function getEntity($wikidataId) {
        // Очищаем ID
        $wikidataId = 'Q' . preg_replace('/[^0-9]/', '', $wikidataId);
        
        $url = "https://www.wikidata.org/wiki/Special:EntityData/{$wikidataId}.json";
        
        $data = $this->makeRequest($url);
        
        if (!$data || empty($data['entities'][$wikidataId])) {
            return null;
        }
        
        $entity = $data['entities'][$wikidataId];
        $ids = $this->extractIds($entity);
        
        $labels = [];
        if (!empty($entity['labels'])) {
            if (!empty($entity['labels']['en']['value'])) {
                $labels['en'] = $entity['labels']['en']['value'];
            }
            if (!empty($entity['labels']['ru']['value'])) {
                $labels['ru'] = $entity['labels']['ru']['value'];
            }
        }
        
        $descriptions = [];
        if (!empty($entity['descriptions'])) {
            if (!empty($entity['descriptions']['en']['value'])) {
                $descriptions['en'] = $entity['descriptions']['en']['value'];
            }
            if (!empty($entity['descriptions']['ru']['value'])) {
                $descriptions['ru'] = $entity['descriptions']['ru']['value'];
            }
        }
        
        return [
            'id' => $wikidataId,
            'labels' => $labels,
            'descriptions' => $descriptions,
            'imdb_id' => $ids['imdb'] ?? null,
            'kinopoisk_id' => $ids['kinopoisk'] ?? null,
            'rotten_tomatoes_id' => $ids['rotten_tomatoes'] ?? null,
            'tmdb_id' => $ids['tmdb'] ?? null,
            'metacritic_id' => $ids['metacritic'] ?? null,
            'film_affinity_id' => $ids['film_affinity'] ?? null,
            'all_ids' => $ids
        ];
    }
    
    public function searchId($title, $year = '') {
        $searchQuery = $title;
        if (!empty($year)) {
            $searchQuery .= ' (' . $year . ')';
        }
        
        $url = "https://www.wikidata.org/w/api.php?action=wbsearchentities&search=" . 
               urlencode($searchQuery) . "&language=ru&format=json&limit=5&type=item";
        
        $data = $this->makeRequest($url);
        
        if (!empty($data['search'])) {
            foreach ($data['search'] as $result) {
                if (isset($result['id'])) {
                    return $result['id'];
                }
            }
        }
        
        return null;
    }
    
    private function extractIds($entity) {
        $ids = [];
        $propertyMap = [
            'P345' => 'imdb',          // IMDb ID
            'P2605' => 'kinopoisk',    // Kinopoisk film ID
            'P1258' => 'rotten_tomatoes', // Rotten Tomatoes ID
            'P4947' => 'tmdb',         // TMDB ID
            'P1712' => 'metacritic',   // Metacritic ID
            'P1953' => 'film_affinity' // FilmAffinity ID
        ];
        
        if (!empty($entity['claims'])) {
            foreach ($propertyMap as $property => $type) {
                if (!empty($entity['claims'][$property][0]['mainsnak']['datavalue']['value'])) {
                    $ids[$type] = $entity['claims'][$property][0]['mainsnak']['datavalue']['value'];
                }
            }
        }
        
        return $ids;
    }
    
    private function makeRequest($url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_USERAGENT, 'MovieSearchProUltimate/1.0');
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
    }
}
?>