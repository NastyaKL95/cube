<?php
declare(strict_types=1);

/**
 * Sends a new-application notification to Telegram and/or email.
 *
 * @return array{sent: list<string>, errors: array<string, string>}
 */
function notify_new_application(array $app): array
{
    $lines = [
        'Новая заявка с сайта IT-Куб Чита',
        '',
        'Имя: ' . $app['name'],
        'Телефон: ' . $app['phone'],
        'Направление: ' . ($app['program'] ?: 'не выбрано'),
    ];
    if (!empty($app['message'])) {
        $lines[] = 'Комментарий: ' . $app['message'];
    }
    $lines[] = '';
    $lines[] = 'Открыть: ' . site_url('admin/applications.php?status=new');
    return notify_send(implode("\n", $lines), 'Новая заявка: ' . $app['name']);
}

/** @return array{sent: list<string>, errors: array<string, string>} */
function notify_send(string $text, string $subject): array
{
    $errors = [];
    $sent = [];

    $token = trim((string) setting('telegram_bot_token', ''));
    $chats = array_filter(array_map('trim', preg_split('/[\s,;]+/', (string) setting('telegram_chat_id', ''))));
    if ($token !== '' && $chats) {
        foreach ($chats as $chat) {
            $error = telegram_send($token, $chat, $text);
            if ($error !== null) {
                $errors['telegram'] = $error;
            }
        }
        if (!isset($errors['telegram'])) {
            $sent[] = 'Telegram';
        }
    }

    $emails = array_filter(array_map('trim', preg_split('/[\s,;]+/', (string) setting('notify_email', ''))), static fn(string $e): bool => (bool) filter_var($e, FILTER_VALIDATE_EMAIL));
    if ($emails) {
        $host = preg_replace('/[^A-Za-z0-9.\-]/', '', (string) parse_url(site_url(), PHP_URL_HOST)) ?: 'localhost';
        $headers = implode("\r\n", [
            'From: =?UTF-8?B?' . base64_encode('Сайт IT-Куб Чита') . '?= <noreply@' . $host . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ]);
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        if (!function_exists('mail') || !@mail(implode(', ', $emails), $encodedSubject, $text, $headers)) {
            $errors['email'] = 'Email: функция mail() на сервере не настроена или вернула ошибку.';
        } else {
            $sent[] = 'email (' . implode(', ', $emails) . ')';
        }
    }

    foreach ($errors as $channel => $message) {
        error_log("[itcube notify:$channel] $message");
    }
    return ['sent' => $sent, 'errors' => $errors];
}

function telegram_send(string $token, string $chatId, string $text): ?string
{
    if (!preg_match('/^\d+:[A-Za-z0-9_-]{20,}$/', $token)) {
        return 'Telegram: неверный формат токена бота.';
    }
    $url = 'https://api.telegram.org/bot' . $token . '/sendMessage';
    $payload = http_build_query(['chat_id' => $chatId, 'text' => $text, 'disable_web_page_preview' => 'true']);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
        ]);
        $body = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
    } else {
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => $payload,
            'timeout' => 5,
            'ignore_errors' => true,
        ]]);
        $body = @file_get_contents($url, false, $context);
        $error = $body === false ? 'нет соединения' : '';
    }

    if ($body === false || $body === '') {
        return 'Telegram недоступен: ' . ($error ?: 'нет ответа');
    }
    $json = json_decode((string) $body, true);
    if (!is_array($json) || empty($json['ok'])) {
        return 'Telegram ответил ошибкой: ' . (is_array($json) ? (string) ($json['description'] ?? 'неизвестно') : 'некорректный ответ');
    }
    return null;
}
