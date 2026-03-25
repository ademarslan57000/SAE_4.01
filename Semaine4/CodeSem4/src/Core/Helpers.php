<?php
function getBatimentMap(array $batiments): array
{
    $map = [];
    foreach ($batiments as $bat) {
        if (is_array($bat) && isset($bat['id_bat'])) {
            $map[(int) $bat['id_bat']] = $bat['nom_bat'];
        } elseif (is_object($bat) && method_exists($bat, 'getIdBat')) {
            $map[(int) $bat->getIdBat()] = $bat->getNomBat();
        }
    }
    return $map;
}

function parseSalleName(string $name): array
{
    $raw = trim($name);
    $normalized = preg_replace('/\s+/', ' ', $raw);

    if (preg_match('/^Amphi\s*([A-Za-z0-9]*)$/i', $normalized, $m)) {
        $suffix = strtoupper(trim($m[1]));
        if ($suffix === '') {
            return ['type' => 0, 'subType' => 'A', 'number' => null];
        }
        if (ctype_digit($suffix)) {
            return ['type' => 0, 'subType' => 'N', 'number' => (int) $suffix];
        }
        return ['type' => 0, 'subType' => 'L', 'letter' => $suffix];
    }

    if (preg_match('/^([A-Za-z])\s*([0-9]+)$/i', $normalized, $m)) {
        return ['type' => 1, 'letter' => strtoupper($m[1]), 'number' => (int) $m[2]];
    }

    if (preg_match('/^([A-Za-z])$/i', $normalized, $m)) {
        return ['type' => 1, 'letter' => strtoupper($m[1]), 'number' => 0];
    }

    return ['type' => 2, 'key' => strtoupper($normalized)];
}

function compareSalleNames(string $a, string $b): int
{
    $pA = parseSalleName($a);
    $pB = parseSalleName($b);

    if ($pA['type'] < $pB['type']) {
        return -1;
    }
    if ($pA['type'] > $pB['type']) {
        return 1;
    }

    if ($pA['type'] === 0) {
        if (($pA['subType'] ?? '') !== ($pB['subType'] ?? '')) {
            return strcmp($pA['subType'] ?? '', $pB['subType'] ?? '');
        }

        if (isset($pA['number']) && isset($pB['number'])) {
            return $pA['number'] <=> $pB['number'];
        }

        if (isset($pA['letter']) && isset($pB['letter'])) {
            return strcmp($pA['letter'], $pB['letter']);
        }

        return strcmp(strtoupper($a), strtoupper($b));
    }

    if ($pA['type'] === 1) {
        if ($pA['letter'] !== $pB['letter']) {
            return strcmp($pA['letter'], $pB['letter']);
        }
        return ($pA['number'] ?? 0) <=> ($pB['number'] ?? 0);
    }

    return strcmp(strtoupper($a), strtoupper($b));
}

function sortSalles(array &$salles, array $batiments): void
{
    $batMap = getBatimentMap($batiments);

    usort($salles, function ($a, $b) use ($batMap) {
        $batA = '';
        $batB = '';
        $nomA = '';
        $nomB = '';

        if (is_object($a) && method_exists($a, 'getIdBat')) {
            $batA = $batMap[(int) $a->getIdBat()] ?? '';
            $nomA = method_exists($a, 'getNomSalle') ? $a->getNomSalle() : '';
        } elseif (is_array($a)) {
            $batA = $batMap[(int) $a['id_bat']] ?? '';
            $nomA = $a['nom_salle'] ?? '';
        }

        if (is_object($b) && method_exists($b, 'getIdBat')) {
            $batB = $batMap[(int) $b->getIdBat()] ?? '';
            $nomB = method_exists($b, 'getNomSalle') ? $b->getNomSalle() : '';
        } elseif (is_array($b)) {
            $batB = $batMap[(int) $b['id_bat']] ?? '';
            $nomB = $b['nom_salle'] ?? '';
        }

        $cmp = strcasecmp($batA, $batB);
        if ($cmp !== 0) {
            return $cmp;
        }

        return compareSalleNames($nomA, $nomB);
    });
}
?>