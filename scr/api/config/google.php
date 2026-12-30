<?php
// OAuth Web Client ID is public. No Client Secret is used by Google Identity Services.
// Supply your own Google OAuth Client ID and origins via environment variables in .env.
define('GOOGLE_CLIENT_ID', (string)(getenv('GOOGLE_CLIENT_ID') ?: ''));
// Google login origins are separate from HERITAGE_SITE_URL, which controls QR links.
define('GOOGLE_LOCAL_ORIGIN', (string)(getenv('GOOGLE_LOCAL_ORIGIN') ?: 'http://localhost:8082'));
define('GOOGLE_HTTPS_ORIGIN', (string)(getenv('GOOGLE_HTTPS_ORIGIN') ?: ''));
