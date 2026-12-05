<?php
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function rupiah($value): string { return 'Rp ' . number_format((float)$value, 0, ',', '.'); }
function getFoods(PDO $pdo, string $where = '', array $params = []): array {
    $sql = 'SELECT * FROM v_makanan ' . $where . ' ORDER BY nama';
    $stmt = $pdo->prepare($sql); $stmt->execute($params); return $stmt->fetchAll();
}
function foodById(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare('SELECT * FROM v_makanan WHERE id = ?'); $stmt->execute([$id]);
    $food = $stmt->fetch(); return $food ?: null;
}
function splitTags(?string $value): array {
    if (!$value) return [];
    return array_values(array_filter(array_map('trim', explode(';', $value))));
}
function cosineSimilarity(array $a, array $b): float {
    $dot = 0.0; $normA = 0.0; $normB = 0.0;
    foreach ($a as $key => $weight) { $dot += $weight * ($b[$key] ?? 0); $normA += $weight * $weight; }
    foreach ($b as $weight) $normB += $weight * $weight;
    if ($normA == 0 || $normB == 0) return 0.0;
    return $dot / (sqrt($normA) * sqrt($normB));
}
function foodVector(array $food): array {
    $v = [];
    foreach (['kategori' => 3.0, 'bahan_utama' => 3.0, 'metode_masak' => 1.0] as $field => $weight) {
        $value = strtolower(trim((string)($food[$field] ?? '')));
        if ($value !== '') $v[$field . ':' . $value] = $weight;
    }
    foreach (splitTags($food['rasa'] ?? '') as $tag) $v['rasa:' . strtolower($tag)] = 2.0;
    foreach (splitTags($food['bahan'] ?? '') as $tag) $v['bahan:' . strtolower($tag)] = 1.5;
    return $v;
}
function recommendFoods(array $foods, array $preferences, int $limit = 12): array {
    $profile = [];
    foreach (['kategori' => 'kategori', 'bahan_utama' => 'bahan_utama', 'metode_masak' => 'metode_masak'] as $input => $field) {
        $value = trim((string)($preferences[$input] ?? ''));
        if ($value !== '') $profile[$field . ':' . strtolower($value)] = ($input === 'metode_masak' ? 1.0 : 3.0);
    }
    foreach (['rasa' => 2.0, 'bahan' => 1.5] as $input => $weight) {
        foreach ((array)($preferences[$input] ?? []) as $value) {
            $value = strtolower(trim((string)$value)); if ($value !== '') $profile[$input . ':' . $value] = $weight;
        }
    }
    $ranked = [];
    foreach ($foods as $food) {
        if (!empty($preferences['halal']) && (int)$food['halal'] !== 1) continue;
        if (!empty($preferences['vegetarian']) && (int)$food['vegetarian'] !== 1) continue;
        if (!empty($preferences['max_price']) && (int)$food['harga_estimasi'] > (int)$preferences['max_price']) continue;
        if (isset($preferences['max_spice']) && $preferences['max_spice'] !== '' && (int)$food['tingkat_pedas'] > (int)$preferences['max_spice']) continue;
        $score = cosineSimilarity($profile, foodVector($food));
        if ($score > 0) { $food['similarity'] = $score; $ranked[] = $food; }
    }
    usort($ranked, fn($a, $b) => $b['similarity'] <=> $a['similarity']);
    return array_slice($ranked, 0, $limit);
}
function explainMatch(array $food, array $preferences): array {
    $reasons = [];
    foreach (['kategori' => 'kategori', 'bahan_utama' => 'bahan utama', 'metode_masak' => 'metode masak'] as $input => $label) {
        if (!empty($preferences[$input]) && strcasecmp((string)$food[$input], (string)$preferences[$input]) === 0) $reasons[] = 'Sesuai dengan pilihan ' . $label;
    }
    foreach (['rasa' => 'rasa', 'bahan' => 'bahan'] as $input => $label) {
        $selected = array_map('strtolower', (array)($preferences[$input] ?? []));
        $available = array_map('strtolower', splitTags($food[$input] ?? ''));
        $common = array_intersect($selected, $available);
        if ($common) $reasons[] = 'Memiliki ' . $label . ': ' . implode(', ', $common);
    }
    return $reasons ?: ['Memiliki kemiripan atribut dengan preferensi yang dipilih'];
}
