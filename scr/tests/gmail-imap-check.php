<?php
// Read-only Gmail IMAP probe used by gmail-live-check.js. Outputs only JSON status
// and the reset URL to its parent process; the parent never logs the URL.
$recipient = $argv[1] ?? '';
$user = (string)(getenv('SMTP_USERNAME') ?: '');
$password = (string)(getenv('SMTP_PASSWORD') ?: '');
if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) || $user === '' || $password === '') {
    echo json_encode(['status' => 'invalid_configuration']);
    exit;
}

function imapQuoted(string $value): string {
    return '"' . str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\\"', '', ''], $value) . '"';
}

function imapCommand($socket, string $tag, string $command): array {
    fwrite($socket, $tag . ' ' . $command . "\r\n");
    $lines = [];
    while (($line = fgets($socket, 8192)) !== false) {
        $lines[] = $line;
        if (str_starts_with($line, $tag . ' ')) {
            return [str_starts_with($line, $tag . ' OK'), $lines];
        }
    }
    return [false, $lines];
}

function imapFetchBody($socket, int $sequence): ?string {
    $tag = 'A105';
    fwrite($socket, $tag . ' FETCH ' . $sequence . " BODY.PEEK[]\r\n");
    $body = null;
    while (($line = fgets($socket, 8192)) !== false) {
        if (preg_match('/\{(\d+)\}\r?\n$/', $line, $match)) {
            $remaining = (int)$match[1];
            $body = '';
            while ($remaining > 0) {
                $part = fread($socket, min($remaining, 8192));
                if ($part === false || $part === '') return null;
                $body .= $part;
                $remaining -= strlen($part);
            }
        }
        if (str_starts_with($line, $tag . ' ')) break;
    }
    return $body;
}

$socket = @stream_socket_client('ssl://imap.gmail.com:993', $errno, $error, 10, STREAM_CLIENT_CONNECT);
if (!$socket) {
    echo json_encode(['status' => 'connection_failed']);
    exit;
}
stream_set_timeout($socket, 12);
try {
    $greeting = fgets($socket, 8192);
    if (!$greeting || !str_starts_with($greeting, '* OK')) {
        echo json_encode(['status' => 'greeting_failed']);
        exit;
    }
    [$ok] = imapCommand($socket, 'A101', 'LOGIN ' . imapQuoted($user) . ' ' . imapQuoted($password));
    if (!$ok) {
        echo json_encode(['status' => 'auth_failed']);
        exit;
    }
    foreach (['INBOX' => 'Inbox', '[Gmail]/Spam' => 'Spam'] as $mailbox => $label) {
        [$selected] = imapCommand($socket, 'A102', 'SELECT ' . imapQuoted($mailbox));
        if (!$selected) continue;
        [$searched, $lines] = imapCommand($socket, 'A103', 'SEARCH HEADER TO ' . imapQuoted($recipient));
        if (!$searched) continue;
        $matches = [];
        foreach ($lines as $line) {
            if (preg_match('/^\* SEARCH(?:\s+(.*))?\r?\n$/', $line, $m)) {
                $matches = isset($m[1]) ? array_filter(explode(' ', trim($m[1]))) : [];
            }
        }
        if (!$matches) continue;
        $body = imapFetchBody($socket, (int)end($matches));
        if ($body === null) continue;
        $parts = preg_split('/\r?\n\r?\n/', $body, 2);
        $content = $parts[1] ?? '';
        if (stripos($parts[0] ?? '', 'Content-Transfer-Encoding: base64') !== false) {
            $decoded = base64_decode(preg_replace('/\s+/', '', $content), true);
            if ($decoded !== false) $content = $decoded;
        }
        if (preg_match('~https?://[^\s<>"\']+/quen-mat-khau\.php\?token=[a-f0-9]{64}~i', $content, $m)) {
            echo json_encode(['status' => 'found', 'folder' => $label, 'url' => $m[0]]);
            exit;
        }
        echo json_encode(['status' => 'found_no_link', 'folder' => $label]);
        exit;
    }
    echo json_encode(['status' => 'not_found']);
} finally {
    fclose($socket);
}
