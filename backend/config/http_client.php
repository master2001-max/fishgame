<?php
/**
 * Shared External HTTP JSON Client Helper
 * File: backend/config/http_client.php
 * 
 * Demonstrates:
 * - Low Coupling & High Cohesion (Theme A): Reusable REST GET client shared by API proxies.
 * - Interoperability (Theme C): Standard cURL + stream fallback for external JSON APIs.
 */

/**
 * Fetches JSON from one or more candidate URLs using cURL with file_get_contents fallback.
 *
 * @param array|string $urls Single URL or list of fallback URLs
 * @param int $timeoutSeconds Request timeout in seconds
 * @return array|null Decoded JSON associative array or null on failure
 */
function fetchExternalJson($urls, $timeoutSeconds = 6) {
    $urlList = is_array($urls) ? $urls : [$urls];

    // Primary strategy: PHP cURL HTTP GET
    if (function_exists('curl_init')) {
        foreach ($urlList as $url) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeoutSeconds);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_USERAGENT, 'FishCatcher-Client/2.0 (CIS045-3 Student Project)');

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($response && $httpCode === 200) {
                $decoded = json_decode($response, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }
    }

    // Secondary strategy: PHP stream context
    foreach ($urlList as $url) {
        $context = stream_context_create([
            'http' => [
                'timeout' => $timeoutSeconds,
                'header'  => "User-Agent: FishCatcher-Client/2.0\r\n"
            ]
        ]);
        $response = @file_get_contents($url, false, $context);
        if ($response) {
            $decoded = json_decode($response, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
    }

    return null;
}
?>
