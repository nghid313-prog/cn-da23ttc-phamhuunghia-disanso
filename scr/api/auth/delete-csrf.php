<?php
require_once __DIR__ . '/../helpers/delete_guard.php';
setCorsHeaders();
requireMethod('GET');
$user = requireSuperAdmin();
header('Cache-Control: no-store');
jsonOk(['csrf_token'=>deleteCsrfToken((int)$user['id'])]);
