<?php
require_once __DIR__ . '/../config.php';

/**
 * Validate a Discord token and return user info
 */
function validateDiscordToken($token) {
    $response = discordApiRequest('GET', '/users/@me', null, $token);
    if (isset($response['id'])) {
        return [
            'valid' => true,
            'id' => $response['id'],
            'username' => $response['username'] ?? 'Unknown',
            'discriminator' => $response['discriminator'] ?? '0',
            'avatar' => $response['avatar'] ?? null,
            'global_name' => $response['global_name'] ?? $response['username'] ?? 'Unknown',
        ];
    }
    return ['valid' => false, 'error' => $response['message'] ?? 'Invalid token'];
}

/**
 * Send a message to a Discord channel
 */
function sendDiscordMessage($token, $channelId, $content) {
    $response = discordApiRequest('POST', "/channels/{$channelId}/messages", [
        'content' => $content,
    ], $token);

    if (isset($response['id'])) {
        return ['success' => true, 'message_id' => $response['id']];
    }
    return [
        'success' => false,
        'error' => $response['message'] ?? 'Failed to send message',
        'code' => $response['code'] ?? 0,
        'retry_after' => $response['retry_after'] ?? 0,
    ];
}

/**
 * Get Discord channel info
 */
function getDiscordChannel($token, $channelId) {
    return discordApiRequest('GET', "/channels/{$channelId}", null, $token);
}

/**
 * Get Discord guild (server) info
 */
function getDiscordGuild($token, $guildId) {
    return discordApiRequest('GET', "/guilds/{$guildId}", null, $token);
}

/**
 * Make a Discord API request
 */
function discordApiRequest($method, $endpoint, $data = null, $token = null) {
    $url = DISCORD_API_BASE . $endpoint;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array_filter([
        'Content-Type: application/json',
        $token ? "Authorization: {$token}" : null,
        'User-Agent: AutoPost/1.0',
    ]));

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    } elseif ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    }

    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        return ['error' => true, 'message' => 'cURL Error: ' . $error];
    }

    return json_decode($response, true) ?? ['error' => true, 'message' => 'Invalid response'];
}

/**
 * Get Discord avatar URL
 */
function getAvatarUrl($userId, $avatarHash, $size = 128) {
    if (!$avatarHash) {
        $defaultIndex = ($userId >> 22) % 6;
        return "https://cdn.discordapp.com/embed/avatars/{$defaultIndex}.png";
    }
    $ext = strpos($avatarHash, 'a_') === 0 ? 'gif' : 'png';
    return "https://cdn.discordapp.com/avatars/{$userId}/{$avatarHash}.{$ext}?size={$size}";
}
