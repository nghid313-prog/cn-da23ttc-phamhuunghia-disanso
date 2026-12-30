<?php
/** The same ordered fields are rendered on the QR page and read aloud. */
function qrReadableText($value): string {
    $value = preg_replace('~https?://\S+~iu', ' ', (string)($value ?? ''));
    return trim((string)preg_replace('/\s+/u', ' ', $value));
}

function qrDescriptionBlocks($description): array {
    $description = trim((string)($description ?? ''));
    if ($description === '') return [];
    $blocks = [];
    foreach (preg_split('/\R\s*\R/u', $description) ?: [] as $paragraph) {
        $paragraph = trim($paragraph);
        if ($paragraph === '') continue;
        $lines = preg_split('/\R/u', $paragraph) ?: [];
        if (count($lines) > 1 && mb_strlen(trim($lines[0])) <= 80) {
            $blocks[] = ['kind' => 'heading', 'text' => trim(array_shift($lines))];
            $body = trim(implode("\n", $lines));
            if ($body !== '') $blocks[] = ['kind' => 'paragraph', 'text' => $body];
        } else {
            $blocks[] = ['kind' => 'paragraph', 'text' => $paragraph];
        }
    }
    return $blocks;
}

function qrSpokenParts(array $qr): array {
    $parts = [];
    foreach (['ten_tu_lieu', 'ten_ban_dia'] as $field) {
        $text = qrReadableText($qr[$field] ?? '');
        if ($text !== '') $parts[] = $text;
    }
    foreach ([
        'ten_dan_toc' => 'Dân tộc:',
        'ten_chu_de' => 'Chủ đề:',
        'dc_creator' => 'Tác giả:',
        'dc_date' => 'Thời gian:',
        'dc_coverage_spatial' => 'Địa điểm:',
    ] as $field => $label) {
        $text = qrReadableText($qr[$field] ?? '');
        if ($text !== '') $parts[] = $label . ' ' . $text;
    }
    foreach (qrDescriptionBlocks($qr['dc_description'] ?? '') as $block) {
        $text = qrReadableText($block['text']);
        if ($text !== '') $parts[] = $text;
    }
    return $parts;
}

function qrSpokenText(array $qr): string {
    return implode("\n", qrSpokenParts($qr));
}

function qrViewerFromCookie(PDO $pdo): ?array {
    $session = $_COOKIE['heritage_session'] ?? '';
    if (!is_string($session) || $session === '') return null;
    $stmt = $pdo->prepare("SELECT id, vai_tro, cap_fpic_duoc_phep FROM nguoi_dung
        WHERE api_token = ? AND trang_thai = 'active'
        AND (token_het_han IS NULL OR token_het_han > NOW()) LIMIT 1");
    $stmt->execute([$session]);
    return $stmt->fetch() ?: null;
}
