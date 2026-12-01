<?php
/**
 * External Web Service Interoperability Endpoint #2: Wikipedia Marine Encyclopedia API (Fishpedia)
 * File: backend/api/fish_info.php
 * 
 * Demonstrates:
 * - Theme C (Interoperability): Live HTTP GET + JSON communication with Wikipedia REST API v1.
 * - Theme A (Low Coupling & High Cohesion): Fetches real-world marine biology summaries, scientific
 *   descriptions, and high-resolution photographs for every fish species in Fish Catcher.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/http_client.php';
requireApiAuth();

$speciesId = strtolower(trim($_GET['species'] ?? 'clownfish'));

// Map game species IDs to Wikipedia article slugs & fallback summaries
$speciesCatalog = [
    'clownfish' => [
        'wiki'     => 'Clownfish',
        'fallback' => 'Clownfish (anemonefish) are vibrant tropical reef fish famous for their bright orange color with crisp white vertical stripes and symbiotic relationship with sea anemones.'
    ],
    'tang' => [
        'wiki'     => 'Paracanthurus_hepatus',
        'fallback' => 'Paracanthurus hepatus (Regal Blue Tang) is a vibrant royal-blue Indo-Pacific surgeonfish that inhabits sunlit coral reefs.'
    ],
    'barb' => [
        'wiki'     => 'Tiger_barb',
        'fallback' => 'Barbs are energetic golden-striped schooling fish known for agile swimming across tropical freshwater and coastal currents.'
    ],
    'redfin' => [
        'wiki'     => 'Northern_red_snapper',
        'fallback' => 'Red Snapper (Crimson Redfin) is a prized reef-dwelling marine ray-finned fish recognized for its brilliant crimson coloration.'
    ],
    'angelfish' => [
        'wiki'     => 'Marine_angelfish',
        'fallback' => 'Marine angelfish (Pomacanthidae) are striking deep-reef fish admired for their tall, graceful fins and dazzling colors.'
    ],
    'biolume' => [
        'wiki'     => 'Anglerfish',
        'fallback' => 'Deep-sea bioluminescent predators such as anglerfish produce glowing natural light in dark abyssal zones to attract prey.'
    ],
    'oracle' => [
        'wiki'     => 'Goldfish',
        'fallback' => 'The Legendary Golden Oracle of Conrad glows in bright gold! Catching this Special Fish triggers Dr. Marc Conrad’s live counting riddle for +200 Bonus Marks.'
    ],
];

if (!isset($speciesCatalog[$speciesId])) {
    sendJsonResponse(['success' => false, 'error' => 'Unknown fish species.'], 404);
}

$meta = $speciesCatalog[$speciesId];
$apiUrl = 'https://en.wikipedia.org/api/rest_v1/page/summary/' . rawurlencode($meta['wiki']);
$data = fetchExternalJson($apiUrl, 6);

if (is_array($data) && isset($data['extract']) && ($data['type'] ?? '') !== 'https://mediawiki.org/wiki/errors/not_found') {
    sendJsonResponse([
        'success'     => true,
        'isLive'      => true,
        'speciesId'   => $speciesId,
        'title'       => $data['title'] ?? $meta['wiki'],
        'description' => $data['description'] ?? 'Marine Species',
        'extract'     => $data['extract'],
        'imageUrl'    => $data['thumbnail']['source'] ?? null,
        'articleUrl'  => $data['content_urls']['desktop']['page'] ?? ('https://en.wikipedia.org/wiki/' . $meta['wiki']),
        'source'      => 'Wikipedia REST API (Wikimedia Foundation)',
    ]);
} else {
    sendJsonResponse([
        'success'     => true,
        'isLive'      => false,
        'speciesId'   => $speciesId,
        'title'       => str_replace('_', ' ', $meta['wiki']),
        'description' => 'Marine Encyclopedia (Cached)',
        'extract'     => $meta['fallback'],
        'imageUrl'    => null,
        'articleUrl'  => 'https://en.wikipedia.org/wiki/' . $meta['wiki'],
        'source'      => 'Fishpedia Local Cache',
    ]);
}
?>
