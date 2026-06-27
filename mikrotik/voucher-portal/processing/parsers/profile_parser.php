<?php
function parseNamedRows($raw): array
{
    $items = [];
    $current = [];

    if (!is_array($raw)) {
        return [];
    }

    foreach ($raw as $row) {
        if (is_array($row)) {
            if (!empty($row['name']) || !empty($row['profile'])) {
                $items[] = $row;
            }
            continue;
        }

        if (!is_string($row)) {
            continue;
        }

        $value = trim($row);

        if ($value === '' || $value === '!re' || $value === '!done' || $value === '!trap') {
            if ($value === '!re' && !empty($current)) {
                if (!empty($current['name']) || !empty($current['profile'])) {
                    $items[] = $current;
                }
                $current = [];
            }
            continue;
        }

        if (strpos($value, '=') === 0) {
            $value = substr($value, 1);
        }

        $parts = explode('=', $value, 2);
        if (count($parts) === 2) {
            $key = trim($parts[0]);
            $val = trim($parts[1]);
            $current[$key] = $val;
        }
    }

    if (!empty($current) && (!empty($current['name']) || !empty($current['profile']))) {
        $items[] = $current;
    }

    return $items;
}

function parseProfiles($raw): array
{
    return parseNamedRows($raw);
}

function parseLimitations($raw): array
{
    return parseNamedRows($raw);
}
