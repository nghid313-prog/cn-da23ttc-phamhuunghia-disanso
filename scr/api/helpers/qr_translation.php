<?php
require_once __DIR__ . '/qr_narration_text.php';

function qrEnglishMetadata($value): array {
    if (is_string($value)) $value = json_decode($value, true);
    return is_array($value) ? $value : [];
}

function qrLanguageContent(array $qr, string $language): array {
    $english = $language === 'en';
    $available = !$english || (trim((string)($qr['ten_tu_lieu_en'] ?? '')) !== '' &&
        trim((string)($qr['gioi_thieu_en'] ?? '')) !== '');
    if (!$available) return ['available' => false, 'title' => '', 'native' => '', 'metadata' => [], 'blocks' => [], 'text' => '', 'textHash' => ''];
    $metadata = [];
    $translations = qrEnglishMetadata($qr['qr_metadata_en'] ?? null);
    $labels = $english ? [
        'ten_dan_toc' => 'Ethnic group:', 'ten_chu_de' => 'Theme:', 'dc_creator' => 'Creator:',
        'dc_date' => 'Date:', 'dc_coverage_spatial' => 'Location:',
    ] : [
        'ten_dan_toc' => 'Dân tộc:', 'ten_chu_de' => 'Chủ đề:', 'dc_creator' => 'Tác giả:',
        'dc_date' => 'Thời gian:', 'dc_coverage_spatial' => 'Địa điểm:',
    ];
    foreach ($labels as $field => $label) {
        // Ethnic names are proper names. Other English metadata is shown only when translated.
        $value = $english && $field !== 'ten_dan_toc' ? ($translations[$field] ?? '') : ($qr[$field] ?? '');
        if (is_string($value) && trim($value) !== '') $metadata[] = ['label' => $label, 'value' => $value];
    }
    $title = $english ? $qr['ten_tu_lieu_en'] : $qr['ten_tu_lieu'];
    $native = $english ? ($translations['ten_ban_dia'] ?? '') : ($qr['ten_ban_dia'] ?? '');
    $blocks = qrDescriptionBlocks($english ? $qr['gioi_thieu_en'] : ($qr['dc_description'] ?? ''));
    if ($english) {
        $parts = [$title, $native];
        foreach ($metadata as $row) $parts[] = $row['label'] . ' ' . $row['value'];
        foreach ($blocks as $block) $parts[] = $block['text'];
        $text = implode("\n", array_values(array_filter(array_map('qrReadableText', $parts), static fn($v) => $v !== '')));
    } else {
        // Retain exactly the existing Vietnamese narration and cache hash.
        $text = qrSpokenText($qr);
    }
    return compact('available', 'title', 'native', 'metadata', 'blocks', 'text') + ['textHash' => hash('sha256', $text)];
}

function qrValidateEnglishFields(array &$body): void {
    if (array_key_exists('ten_tu_lieu_en', $body)) {
        if (!is_string($body['ten_tu_lieu_en']) || mb_strlen($body['ten_tu_lieu_en']) > 255)
            throw new InvalidArgumentException('Tiêu đề tiếng Anh phải là văn bản tối đa 255 ký tự.');
        $body['ten_tu_lieu_en'] = trim($body['ten_tu_lieu_en']);
    }
    if (array_key_exists('qr_metadata_en', $body)) {
        $value = $body['qr_metadata_en'];
        if (!is_array($value) || ($value && array_is_list($value)))
            throw new InvalidArgumentException('Thông tin QR tiếng Anh không hợp lệ.');
        $clean = [];
        foreach ($value as $key => $text) {
            if (!in_array($key, ['ten_ban_dia','ten_chu_de','dc_creator','dc_date','dc_coverage_spatial'], true) ||
                !is_string($text) || mb_strlen($text) > 255)
                throw new InvalidArgumentException('Thông tin QR tiếng Anh phải là văn bản tối đa 255 ký tự cho mỗi trường.');
            $clean[$key] = trim($text);
        }
        $body['qr_metadata_en'] = json_encode((object)$clean, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
