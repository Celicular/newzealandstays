<?php

class PropertyIntentSearchEngine
{
    private string $propertyDir;
    private array $schema;
    private int $limit;

    public function __construct(
        string $propertyDir,
        string $schemaFile,
        int $limit = 6
    ) {
        $this->propertyDir = rtrim($propertyDir, '/');
        $this->schema      = json_decode(file_get_contents($schemaFile), true);
        $this->limit       = $limit;
    }

    /* =====================================================
       PUBLIC SEARCH (WITH FALLBACKS)
       ===================================================== */

    public function search(string $query): array
    {
        $query = strtolower($query);
        $intents = $this->extractIntents($query);

        // Tiered search
        $tiers = [
            ['pets' => true,  'state' => true],
            ['pets' => true,  'state' => false],
            ['pets' => false, 'state' => false],
        ];

        $results = [];

        foreach ($tiers as $tier) {
            foreach (glob($this->propertyDir . '/*.json') as $file) {
                $p = json_decode(file_get_contents($file), true);
                if (!$p) continue;

                if (!$this->passesFilters($p, $intents, $tier)) {
                    continue;
                }

                $score = $this->scoreProperty($p, $intents, $query);

                if ($score > 0) {
                    $results[$p['id']] = $score; // avoid duplicates
                }
            }

            if (count($results) >= $this->limit) {
                break;
            }
        }

        // FINAL fallback: just rank everything
        if (count($results) < $this->limit) {
            foreach (glob($this->propertyDir . '/*.json') as $file) {
                $p = json_decode(file_get_contents($file), true);
                if (!$p) continue;

                if (!isset($results[$p['id']])) {
                    $results[$p['id']] = max(
                        1,
                        $this->scoreProperty($p, $intents, $query)
                    );
                }
            }
        }

        arsort($results);

        return array_slice(array_keys($results), 0, $this->limit);
    }

    /* =====================================================
       INTENT EXTRACTION
       ===================================================== */

    private function extractIntents(string $query): array
    {
        return [
            'amenities' => array_values(array_filter(
                $this->schema['amenities'],
                fn($a) => str_contains($query, $a)
            )),
            'rules' => str_contains($query, 'pet') ? ['pets_allowed'] : [],
            'extras' => array_values(array_filter(
                $this->schema['extras'],
                fn($e) => str_contains($query, str_replace('_', ' ', $e))
            )),
            'property_types' => array_values(array_filter(
                $this->schema['property_types'],
                fn($pt) => str_contains($query, $pt)
            )),
            'locations' => [
                'states' => array_values(array_filter(
                    $this->schema['locations']['states'],
                    fn($s) => str_contains($query, $s)
                ))
            ]
        ];
    }

    /* =====================================================
       FILTERS WITH RELAXATION
       ===================================================== */

    private function passesFilters(array $p, array $i, array $tier): bool
    {
        // Pets (optional)
        if ($tier['pets'] && in_array('pets_allowed', $i['rules'], true)) {
            if (empty($p['rules']['predefined']['pets_allowed'])) {
                return false;
            }
        }

        // State (optional)
        if ($tier['state'] && !empty($i['locations']['states'])) {
            $address = strtolower($p['details']['location_address'] ?? '');
            foreach ($i['locations']['states'] as $state) {
                if (str_contains($address, $state)) {
                    return true;
                }
            }
            return false;
        }

        return true;
    }

    /* =====================================================
       SCORING (VERY FORGIVING)
       ===================================================== */

    private function scoreProperty(array $p, array $i, string $query): int
    {
        $score = 0;

        $amenities = array_map(
            fn($a) => strtolower($a['name']),
            $p['amenities'] ?? []
        );

        foreach ($i['amenities'] as $intentAmenity) {
            foreach ($amenities as $a) {
                if (str_contains($a, $intentAmenity)) {
                    $score += 4;
                    break;
                }
            }
        }

        if (!empty($i['extras']) && !empty($p['extras']['near_beach'])) {
            $score += 5;
        }

        if (str_contains(strtolower($p['description'] ?? ''), 'beach')) {
            $score += 2;
        }

        if (!empty($i['property_types']) &&
            strtolower($p['property_type']) === $i['property_types'][0]
        ) {
            $score += 3;
        }

        return $score;
    }
}
