<?php
/**
 * DreamSheets - Locale & Currency API Endpoint
 * Handles asynchronous preference updates for language and country/region
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/locales.php';
require_once __DIR__ . '/../config/countries.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    echo json_encode([
        'success'      => true,
        'current_lang' => getCurrentLanguageData(),
        'current_country' => getCurrentCountryData(),
        'all_languages'   => array_values(getAvailableLanguages()),
        'all_countries'   => array_values(getAvailableCountries()),
        'translations'    => getTranslations()[getCurrentLanguage()] ?? []
    ]);
    exit;
}

if ($method === 'POST') {
    // Read JSON payload or standard POST
    $input = file_get_contents('php://input');
    $data = [];
    if (!empty($input)) {
        $json = json_decode($input, true);
        if (is_array($json)) {
            $data = $json;
        } else {
            // Fallback for unquoted key:value pairs
            if (preg_match('/["\']?language["\']?\s*:\s*["\']?([a-zA-Z]{2})["\']?/i', $input, $m)) {
                $data['language'] = $m[1];
            }
            if (preg_match('/["\']?country["\']?\s*:\s*["\']?([a-zA-Z]{2})["\']?/i', $input, $m)) {
                $data['country'] = $m[1];
            }
        }
    }
    if (empty($data)) {
        $data = array_merge($_GET, $_POST);
    }

    $action = $data['action'] ?? '';
    $updatedLang = false;
    $updatedCountry = false;

    if (isset($data['language'])) {
        $langCode = trim((string)$data['language']);
        $updatedLang = setCustomerLanguage($langCode);
    }

    if (isset($data['country'])) {
        $countryCode = strtoupper(trim((string)$data['country']));
        $updatedCountry = setCustomerCountry($countryCode);
    }

    $currLang = getCurrentLanguageData();
    $currCountry = getCurrentCountryData();
    $translations = getTranslations()[$currLang['code']] ?? getTranslations()['en'];

    echo json_encode([
        'success'         => true,
        'message'         => 'Preferences updated successfully',
        'current_lang'    => $currLang,
        'current_country' => $currCountry,
        'translations'    => $translations
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);
