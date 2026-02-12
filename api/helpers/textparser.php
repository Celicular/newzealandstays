<?php

/**
 * Property Listing Text Parser
 * Converts raw property listing text to structured JSON data
 */

class PropertyTextParser
{
    private const SECTION_STOPS = [
        "amenities",
        "house rules",
        "damage and incidentals",
        "cancellation",
        "important information",
        "we should mention",
        "frequently asked questions",
        "see all rooms and beds details"
    ];

    /**
     * Clean text lines - split by \n and trim
     */
    private static function cleanLines($text)
    {
        $lines = explode("\n", $text);
        $cleaned = [];
        
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (!empty($trimmed)) {
                $cleaned[] = $trimmed;
            }
        }
        
        return $cleaned;
    }

    /**
     * Find index of a value in array (case-insensitive for section stops)
     */
    private static function findIndex($lines, $value)
    {
        foreach ($lines as $index => $line) {
            if (strcasecmp(trim($line), $value) === 0) {
                return $index;
            }
        }
        return null;
    }

    /**
     * Parse "About this property" section
     */
    private static function parseAboutThisProperty($lines)
    {
        $start = self::findIndex($lines, "About this property");
        if ($start === null) {
            return null;
        }

        if (!isset($lines[$start + 1])) {
            return null;
        }

        $headline = $lines[$start + 1];
        $body = [];
        $i = $start + 2;

        while ($i < count($lines)) {
            $currentLine = strtolower($lines[$i]);
            
            if (in_array($currentLine, self::SECTION_STOPS)) {
                break;
            }
            
            $body[] = $lines[$i];
            $i++;
        }

        return [
            "headline" => $headline,
            "description" => implode("\n\n", $body)
        ];
    }

    /**
     * Parse "Rooms & beds" section
     */
    private static function parseRoomsAndBeds($lines)
    {
        $start = self::findIndex($lines, "Rooms & beds");
        if ($start === null) {
            return null;
        }

        $summary = null;
        $beds = [];
        $bathrooms = [];
        $spaces = [];

        $i = $start + 1;
        if ($i < count($lines)) {
            $summary = $lines[$i];
            $i++;
        }

        $mode = "beds";

        while ($i < count($lines)) {
            $line = $lines[$i];
            $lineLower = strtolower($line);

            if (in_array($lineLower, self::SECTION_STOPS) || $lineLower === "about this property") {
                break;
            }

            if (substr($lineLower, -10) === "bathrooms") {
                $mode = "bathrooms";
                $i++;
                continue;
            }

            if ($lineLower === "spaces") {
                $mode = "spaces";
                $i++;
                continue;
            }

            if ($mode === "beds") {
                if (preg_match("/^Bed\d+/i", $line)) {
                    $beds[] = [
                        "room" => $line,
                        "bed" => isset($lines[$i + 1]) ? $lines[$i + 1] : null
                    ];
                    $i += 2;
                    continue;
                }
            }

            if ($mode === "bathrooms") {
                if (is_numeric($line) && isset($lines[$i + 1])) {
                    $bathrooms[] = [
                        "index" => (int)$line,
                        "features" => $lines[$i + 1]
                    ];
                    $i += 2;
                    continue;
                }
            }

            if ($mode === "spaces") {
                $spaces[] = $line;
                $i++;
                continue;
            }

            $i++;
        }

        return [
            "summary" => $summary,
            "beds" => $beds,
            "bathrooms" => $bathrooms,
            "spaces" => $spaces
        ];
    }

    /**
     * Parse the entire listing text
     */
    public static function parseListing($text)
    {
        $lines = self::cleanLines($text);
        
        if (count($lines) < 2) {
            return null;
        }

        $data = [];

        // Title & subtitle
        $data["title"] = $lines[0];
        $data["subtitle"] = $lines[1];

        // Highlights
        $hiStart = self::findIndex($lines, "Highlights for your 2-night trip");
        $highlights = [];
        
        if ($hiStart !== null) {
            $i = $hiStart + 1;
            while ($i + 1 < count($lines)) {
                if (stripos($lines[$i], "Discover nearby landmarks") === 0) {
                    break;
                }
                $highlights[] = [
                    "title" => $lines[$i],
                    "description" => $lines[$i + 1]
                ];
                $i += 2;
            }
        }
        $data["highlights"] = $highlights;

        // Property overview
        $blob = implode(" ", $lines);
        
        $propertyOverview = [];
        
        if (preg_match("/(\d+)\s+bedrooms/i", $blob, $matches)) {
            $propertyOverview["bedrooms"] = (int)$matches[1];
        }
        
        if (preg_match("/(\d+)\s+bathrooms/i", $blob, $matches)) {
            $propertyOverview["bathrooms"] = (int)$matches[1];
        }
        
        if (preg_match("/Sleeps\s+(\d+)/i", $blob, $matches)) {
            $propertyOverview["sleeps"] = (int)$matches[1];
        }
        
        if (preg_match("/([\d.]+)\s+sq ft/i", $blob, $matches)) {
            $propertyOverview["area_sq_ft"] = (float)$matches[1];
        }
        
        $data["property_overview"] = $propertyOverview;

        // Landmarks
        $lmStart = self::findIndex($lines, "Discover nearby landmarks");
        $landmarks = [];
        
        if ($lmStart !== null) {
            $i = $lmStart + 1;
            while ($i + 2 < count($lines)) {
                if (stripos($lines[$i], "See all") === 0) {
                    break;
                }
                
                $hasCategory = preg_match("/(Place|Airport)/i", $lines[$i + 1]);
                $hasDistance = preg_match("/(walk|drive)/i", $lines[$i + 2]);
                
                if ($hasCategory && $hasDistance) {
                    $landmarks[] = [
                        "name" => $lines[$i],
                        "category" => $lines[$i + 1],
                        "distance" => $lines[$i + 2]
                    ];
                    $i += 3;
                } else {
                    $i += 1;
                }
            }
        }

        $data["location"] = [
            "primary" => !empty($landmarks) ? $landmarks[0]["name"] : null,
            "nearby_places" => $landmarks
        ];

        // Rooms & beds
        $roomsAndBeds = self::parseRoomsAndBeds($lines);
        if ($roomsAndBeds) {
            $data["rooms_and_beds"] = $roomsAndBeds;
        }

        // About this property
        $about = self::parseAboutThisProperty($lines);
        if ($about) {
            $data["about_this_property"] = $about;
        }

        // Cancellation
        $cancelStart = self::findIndex($lines, "Cancellation");
        $cancellation = [];
        
        if ($cancelStart !== null) {
            $i = $cancelStart + 1;
            while ($i < count($lines)) {
                if (strtolower($lines[$i]) === "important information") {
                    break;
                }
                $cancellation[] = $lines[$i];
                $i++;
            }
        }
        $data["cancellation"] = $cancellation;

        // Important information
        $infoStart = self::findIndex($lines, "Important information");
        $info = [];
        
        if ($infoStart !== null) {
            $i = $infoStart + 1;
            if ($i < count($lines) && strtolower($lines[$i]) === "you need to know") {
                $i++;
            }
            while ($i < count($lines)) {
                if (strtolower($lines[$i]) === "frequently asked questions") {
                    break;
                }
                $info[] = $lines[$i];
                $i++;
            }
        }
        $data["important_information"] = $info;

        // FAQs
        $faqStart = self::findIndex($lines, "Frequently asked questions");
        $faqs = [];
        
        if ($faqStart !== null) {
            $i = $faqStart + 1;
            while ($i + 1 < count($lines)) {
                $faqs[] = [
                    "question" => $lines[$i],
                    "answer" => $lines[$i + 1]
                ];
                $i += 2;
            }
        }
        $data["faqs"] = $faqs;

        return $data;
    }
}

?>
