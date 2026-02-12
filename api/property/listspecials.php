<?php
require_once '../config.php';

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

/**
 * Determine current season
 */
$season       = getCurrentSeason();
$seasonColumn = "seasonal_pricing_{$season}";
$limit        = 6;
$type         = isset($_GET['type']) ? strtolower($_GET['type']) : null;

try {
    $conn = getDBConnection();
    if (!$conn) {
        throw new Exception('Database unavailable');
    }

    $properties = [];

    /**
     * STEP 1: Fetch seasonal properties
     */
    $sql = "
        SELECT
            p.id,
            p.title,
            p.description,
            p.property_type,
            p.created_at,

            pp.base_price AS original_price,
            pe.$seasonColumn AS seasonal_price,

            pi.id AS image_id,
            pi.image_url,
            pi.alt_text

        FROM properties p
        INNER JOIN property_extras pe ON pe.property_id = p.id
        INNER JOIN property_pricing pp ON pp.property_id = p.id

        LEFT JOIN property_images pi
            ON pi.property_id = p.id
           AND pi.id = (
                SELECT pi2.id
                FROM property_images pi2
                WHERE pi2.property_id = p.id
                ORDER BY pi2.is_primary DESC, pi2.image_order ASC
                LIMIT 1
           )

        WHERE
            p.is_disabled = 0
            AND pe.$seasonColumn IS NOT NULL";
    
    // Add geographic filter for New Zealand if type is specified
    if ($type === 'nz') {
        $sql .= " AND EXISTS (
            SELECT 1 FROM property_details pd 
            WHERE pd.property_id = p.id
            AND pd.location_latitude BETWEEN -47.3 AND -34.4 
            AND pd.location_longitude BETWEEN 166.4 AND 178.6
        )";
    }
    
    $sql .= " ORDER BY p.created_at DESC
        LIMIT ?
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        // 🔁 SWAP if seasonal > original
        if ((float)$row['seasonal_price'] > (float)$row['original_price']) {
            $tmp = $row['original_price'];
            $row['original_price'] = $row['seasonal_price'];
            $row['seasonal_price'] = $tmp;
        }

        $row['season']  = $season;
        $row['_source'] = 'seasonal';

        $row['image'] = $row['image_id'] ? [
            'id'        => (int) $row['image_id'],
            'image_url' => $row['image_url'],
            'alt_text'  => $row['alt_text']
        ] : null;

        unset($row['image_id'], $row['image_url'], $row['alt_text']);

        $properties[] = $row;
    }

    $stmt->close();

    /**
     * STEP 2: Add fillers if needed
     */
    $currentCount = count($properties);

    if ($currentCount < $limit) {
        $needed = $limit - $currentCount;
        $excludeIds = array_column($properties, 'id');

        $placeholders = $excludeIds
            ? implode(',', array_fill(0, count($excludeIds), '?'))
            : '';

        $sql = "
            SELECT
                p.id,
                p.title,
                p.description,
                p.property_type,
                p.created_at,

                pp.base_price AS original_price,

                pi.id AS image_id,
                pi.image_url,
                pi.alt_text

            FROM properties p
            INNER JOIN property_pricing pp ON pp.property_id = p.id

            LEFT JOIN property_images pi
                ON pi.property_id = p.id
               AND pi.id = (
                    SELECT pi2.id
                    FROM property_images pi2
                    WHERE pi2.property_id = p.id
                    ORDER BY pi2.is_primary DESC, pi2.image_order ASC
                    LIMIT 1
               )

            WHERE
                p.is_disabled = 0
                " . ($excludeIds ? "AND p.id NOT IN ($placeholders)" : "");
        
        // Add geographic filter for New Zealand if type is specified
        if ($type === 'nz') {
            $sql .= " AND EXISTS (
                SELECT 1 FROM property_details pd 
                WHERE pd.property_id = p.id
                AND pd.location_latitude BETWEEN -47.3 AND -34.4 
                AND pd.location_longitude BETWEEN 166.4 AND 178.6
            )";
        }
        
        $sql .= " ORDER BY p.created_at DESC
            LIMIT ?
        ";

        $types  = str_repeat('i', count($excludeIds)) . 'i';
        $params = [...$excludeIds, $needed];

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {

            $row['season']         = null;
            $row['seasonal_price'] = (float) $row['original_price'];
            $row['_source']        = 'filler';

            $row['image'] = $row['image_id'] ? [
                'id'        => (int) $row['image_id'],
                'image_url' => $row['image_url'],
                'alt_text'  => $row['alt_text']
            ] : null;

            unset($row['image_id'], $row['image_url'], $row['alt_text']);

            $properties[] = $row;
        }

        $stmt->close();
    }

    /**
     * STEP 3: ORDER RESULTS
     */
    usort($properties, function ($a, $b) {

        $priority = function ($p) {
            if ($p['_source'] === 'filler') {
                return 3;
            }
            if ($p['seasonal_price'] < $p['original_price']) {
                return 1;
            }
            return 2;
        };

        $pa = $priority($a);
        $pb = $priority($b);

        if ($pa !== $pb) {
            return $pa <=> $pb;
        }

        return strtotime($b['created_at']) <=> strtotime($a['created_at']);
    });

    sendJSON([
        'success' => true,
        'season'  => $season,
        'count'   => count($properties),
        'data'    => $properties
    ]);

} catch (Exception $e) {
    sendJSON([
        'success' => false,
        'message' => 'Failed to load seasonal listings'
    ]);
}
