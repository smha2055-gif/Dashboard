<?php
require_once __DIR__ . '/../libraries/routeros_api.php';
require_once __DIR__ . '/../processing/parsers/profile_parser.php';

class ProfileService
{
    private $API;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['router_ip']) || !isset($_SESSION['router_user'])) {
            throw new Exception("Router connection data is missing. Please sign in again.");
        }

        $this->API = new RouterosAPI();
        $this->API->debug = false;

        $connected = $this->API->connect(
            $_SESSION['router_ip'],
            $_SESSION['router_user'],
            $_SESSION['router_pass'] ?? ''
        );

        if (!$connected) {
            throw new Exception("Unable to connect to the router. Verify the connection details.");
        }
    }

    public function getProfiles(): array
    {
        $raw = $this->API->comm("/user-manager/profile/print");

        if ($raw === false || !is_array($raw)) {
            $fallback = $this->API->comm("/tool/user-manager/profile/print");
            return parseProfiles($fallback);
        }

        return parseProfiles($raw);
    }

    public function getLimitations(): array
    {
        $raw = $this->API->comm("/user-manager/limitation/print");

        if ($raw === false || !is_array($raw)) {
            $fallback = $this->API->comm("/tool/user-manager/limitation/print");
            return parseLimitations($fallback);
        }

        return parseLimitations($raw);
    }

    public function getProfileLimitationLinks(): array
    {
        $raw = $this->API->comm("/user-manager/profile-limitation/print");

        if ($raw === false || !is_array($raw)) {
            $fallback = $this->API->comm("/tool/user-manager/profile-limitation/print");
            return parseNamedRows($fallback);
        }

        return parseNamedRows($raw);
    }

    public function getProfileLimitation(string $profileName): array
    {
        $profiles = $this->getProfiles();

        $target = null;
        foreach ($profiles as $profile) {
            if (strtolower($profile['name'] ?? '') === strtolower($profileName)) {
                $target = $profile;
                break;
            }
        }

        if (!$target) {
            return [];
        }

        $limitationName = $target['profile-limitation'] ?? $target['profile_limitation'] ?? $target['limitation'] ?? null;

        if (!$limitationName) {
            foreach ($this->getProfileLimitationLinks() as $link) {
                if (strtolower($link['profile'] ?? '') === strtolower($profileName)) {
                    $limitationName = $link['limitation'] ?? $link['name'] ?? null;
                    break;
                }
            }
        }

        if (!$limitationName) {
            return [
                'profile' => $target,
                'limitation' => null,
                'resolved' => false,
            ];
        }

        $limitations = $this->getLimitations();

        foreach ($limitations as $limitation) {
            if (strtolower($limitation['name'] ?? '') === strtolower($limitationName)) {
                return [
                    'profile' => $target,
                    'limitation' => $limitation,
                    'resolved' => true,
                ];
            }
        }

        return [
            'profile' => $target,
            'limitation' => null,
            'resolved' => false,
            'linked_name' => $limitationName,
        ];
    }
}
