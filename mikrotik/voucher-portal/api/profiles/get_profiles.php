<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../services/ProfileService.php';
require_once __DIR__ . '/../../services/LoggerService.php';

$endpoint = 'api/profiles/get_profiles.php';
LoggerService::logApiRequest($endpoint, $_GET);

function respondGetProfiles($payload, $httpStatus = 200)
{
    global $endpoint;
    http_response_code($httpStatus);
    LoggerService::logApiResponse($endpoint, $payload, $httpStatus);
    echo json_encode($payload);
    exit;
}

if (!isset($_SESSION['router_connected']) || $_SESSION['router_connected'] !== true) {
    respondGetProfiles([
        "status" => "error",
        "message" => "Router not connected"
    ], 401);
}

try {
    $service = new ProfileService();

    $profiles = $service->getProfiles();
    $limitations = $service->getLimitations();
    $profileLimitationLinks = $service->getProfileLimitationLinks();

    $limitationMap = [];
    foreach ($limitations as $limitation) {
        $name = $limitation['name'] ?? null;
        if ($name) {
            $limitationMap[strtolower($name)] = $limitation;
        }
    }

    foreach ($profiles as &$profile) {
        $profileName = $profile['name'] ?? '';
        $linkedName = $profile['profile-limitation'] ?? $profile['profile_limitation'] ?? $profile['limitation'] ?? null;

        if (!$linkedName) {
            foreach ($profileLimitationLinks as $link) {
                if (strtolower($link['profile'] ?? '') === strtolower($profileName)) {
                    $linkedName = $link['limitation'] ?? $link['name'] ?? null;
                    break;
                }
            }
        }

        if ($linkedName && isset($limitationMap[strtolower($linkedName)])) {
            $limitation = $limitationMap[strtolower($linkedName)];
            $transferLimit = $limitation['transfer-limit']
                ?? $limitation['transfer_limit']
                ?? $limitation['bytes-total']
                ?? $limitation['bytes_total']
                ?? null;
            $uptimeLimit = $limitation['uptime-limit']
                ?? $limitation['uptime_limit']
                ?? $limitation['uptime']
                ?? null;

            $profile['profile_limitation_name'] = $linkedName;
            $profile['profile_limitation_resolved'] = true;

            if (empty($profile['transfer-limit']) && !empty($transferLimit)) {
                $profile['transfer-limit'] = $transferLimit;
            }
            if (empty($profile['uptime-limit']) && !empty($uptimeLimit)) {
                $profile['uptime-limit'] = $uptimeLimit;
            }
            if (empty($profile['validity']) && !empty($limitation['validity'])) {
                $profile['validity'] = $limitation['validity'];
            }
            if (empty($profile['shared-users']) && !empty($limitation['shared-users'])) {
                $profile['shared-users'] = $limitation['shared-users'];
            }
        } else {
            $profile['profile_limitation_resolved'] = false;
        }
    }
    unset($profile);

    respondGetProfiles([
        "status" => "success",
        "data" => $profiles,
        "limitations" => $limitations,
        "profile_limitation_links" => $profileLimitationLinks
    ]);
} catch (Exception $e) {
    respondGetProfiles([
        "status" => "error",
        "message" => $e->getMessage()
    ], 500);
}
