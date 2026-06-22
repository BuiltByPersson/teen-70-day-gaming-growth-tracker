<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

/*
 * Optional match sync configuration.
 *
 * To enable the Valorant/HenrikDev sync:
 * 1. Copy this file to api/v1/config.php.
 * 2. Add your own HenrikDev API key and Riot identity.
 * 3. Keep api/v1/config.php private. It is ignored by git.
 *
 * Leave these values empty if you only want the manual tracker.
 */
define('HENRIK_API_KEY', '');
define('RIOT_NAME', 'PlayerName');
define('RIOT_TAG', 'TAG');
define('RIOT_REGION', 'eu');
