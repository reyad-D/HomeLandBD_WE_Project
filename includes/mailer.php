<?php
// includes/mailer.php – sends email without any library.
//
// MAIL_DRIVER in .env:
//   smtp – talk to an SMTP server (Gmail, Brevo, Mailtrap...). Needs SMTP_HOST/PORT/USER/PASS.
//   mail – PHP's mail() (works only where the server has sendmail; NOT on InfinityFree or plain XAMPP)
//   log  – don't send; write the message to storage/mail.log (default when nothing is configured)
//
// Gmail: SMTP_HOST=smtp.gmail.com, SMTP_PORT=587, SMTP_SECURE=tls, SMTP_USER=you@gmail.com,
//        SMTP_PASS=<16-letter App Password> (Google account → Security → 2-Step Verification → App passwords)

function mail_driver(): string {
    $d = strtolower((string)env('MAIL_DRIVER', ''));
    if (in_array($d, ['smtp', 'mail', 'log'], true)) return $d;
    return env('SMTP_HOST') ? 'smtp' : 'log';
}

/** True when real email can leave the server. */
function mail_configured(): bool {
    return mail_driver() !== 'log';
}

function mail_from(): array {
    $addr = (string)env('MAIL_FROM', (string)env('SMTP_USER', 'no-reply@homelandbd.local'));
    return [$addr, (string)env('MAIL_FROM_NAME', 'HomeLandBD')];
}

/** CA certificate file for TLS checks. XAMPP on Windows often has none configured, but ships one. */
function ca_bundle(): ?string {
    foreach ([env('CA_BUNDLE'), env('CURL_CA_BUNDLE'), ini_get('openssl.cafile') ?: null, ini_get('curl.cainfo') ?: null,
              'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt', 'C:\\xampp\\php\\extras\\ssl\\cacert.pem'] as $f) {
        if ($f && is_file($f)) return $f;
    }
    return null;   // let PHP use the system store (Linux hosts such as InfinityFree)
}

/** Domain this site sends as: the sender address's domain (e.g. gmail.com), never "localhost". */
function mail_domain(): string {
    [$from] = mail_from();
    $d = strtolower(substr(strrchr($from, '@') ?: '', 1));
    return preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $d) ? $d : 'homelandbd.local';
}

/** Name we greet the SMTP server with: the real site host on a live server, otherwise the sender's domain. */
function smtp_helo_name(): string {
    $h = strtolower(parse_url(abs_url(), PHP_URL_HOST) ?: '');
    $local = $h === '' || $h === 'localhost' || filter_var($h, FILTER_VALIDATE_IP) || !str_contains($h, '.');
    return $local ? mail_domain() : $h;
}

function storage_path(string $file = ''): string {
    $dir = __DIR__ . '/../storage';
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    return $dir . ($file !== '' ? '/' . $file : '');
}

/** Sends a plain-text email. Returns true on success; failures are logged, never shown to visitors. */
function send_mail(string $to, string $subject, string $text): bool {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $subject = trim(preg_replace('/[\r\n]+/', ' ', $subject));      // no header injection
    try {
        return match (mail_driver()) {
            'smtp'  => smtp_send($to, $subject, $text),
            'mail'  => php_mail_send($to, $subject, $text),
            default => log_mail($to, $subject, $text),
        };
    } catch (Throwable $e) {
        error_log('Mail to ' . $to . ' failed: ' . $e->getMessage());
        return false;
    }
}

function log_mail(string $to, string $subject, string $text): bool {
    $entry = '[' . date('Y-m-d H:i:s') . "] To: $to\nSubject: $subject\n\n$text\n" . str_repeat('-', 60) . "\n";
    return file_put_contents(storage_path('mail.log'), $entry, FILE_APPEND | LOCK_EX) !== false;
}

function mail_headers(string $to, string $subject): string {
    [$from, $name] = mail_from();
    $host = mail_domain();
    return implode("\r\n", [
        'Date: ' . date('r'),
        'From: ' . mb_encode_mimeheader($name, 'UTF-8') . " <$from>",
        "To: <$to>",
        'Subject: ' . mb_encode_mimeheader($subject, 'UTF-8'),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '.' . time() . '@' . $host . '>',
        'Reply-To: ' . mail_from()[0],
        'X-Auto-Response-Suppress: All',
        'Auto-Submitted: auto-generated',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ]);
}

function php_mail_send(string $to, string $subject, string $text): bool {
    [$from, $name] = mail_from();
    $headers = 'From: ' . mb_encode_mimeheader($name, 'UTF-8') . " <$from>\r\nMIME-Version: 1.0\r\n"
             . "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64";
    return mail($to, mb_encode_mimeheader($subject, 'UTF-8'), chunk_split(base64_encode($text)), $headers);
}

function smtp_send(string $to, string $subject, string $text): bool {
    $host   = (string)env('SMTP_HOST');
    $port   = (int)env('SMTP_PORT', '587');
    $secure = strtolower((string)env('SMTP_SECURE', $port === 465 ? 'ssl' : 'tls'));   // ssl | tls | none
    $user   = (string)env('SMTP_USER', '');
    $pass   = (string)env('SMTP_PASS', '');
    [$from] = mail_from();

    $ssl = ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true, 'peer_name' => $host];
    if ($ca = ca_bundle()) $ssl['cafile'] = $ca;
    $ctx = stream_context_create(['ssl' => $ssl]);
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) throw new RuntimeException("connect $remote: $errstr ($errno)");
    stream_set_timeout($fp, 20);

    $read = function () use ($fp): array {
        $data = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break;     // last line of a multi-line reply
        }
        return [(int)substr($data, 0, 3), $data];
    };
    // $label is what goes into error messages – never the command itself when it carries a login or the message
    $cmd = function (string $c, array $ok, ?string $label = null) use ($fp, $read): string {
        fwrite($fp, $c . "\r\n");
        [$code, $resp] = $read();
        if (!in_array($code, $ok, true)) {
            throw new RuntimeException('SMTP ' . ($label ?? strtok($c, ' :')) . ' → ' . (trim($resp) !== '' ? trim($resp) : 'connection closed'));
        }
        return $resp;
    };

    try {
        [$code, $greet] = $read();
        if ($code !== 220) throw new RuntimeException('greeting: ' . trim($greet));
        $ehlo = 'EHLO ' . smtp_helo_name();
        $caps = $cmd($ehlo, [250]);
        if ($secure === 'tls') {
            if (stripos($caps, 'STARTTLS') === false) throw new RuntimeException('server does not offer STARTTLS');
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT : 0))) {
                throw new RuntimeException('TLS handshake failed (certificate check). On XAMPP set CA_BUNDLE=C:\\xampp\\apache\\bin\\curl-ca-bundle.crt in .env');
            }
            $caps = $cmd($ehlo, [250]);
        }
        if ($user !== '') {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($user), [334], 'username');
            $cmd(base64_encode($pass), [235], 'password (check SMTP_USER / SMTP_PASS – Gmail needs an App Password)');
        }
        $cmd("MAIL FROM:<$from>", [250]);
        $cmd("RCPT TO:<$to>", [250, 251]);
        $cmd('DATA', [354]);
        $body = chunk_split(base64_encode($text), 76, "\r\n");
        $cmd(mail_headers($to, $subject) . "\r\n\r\n" . $body . "\r\n.", [250], 'message body');
        $cmd('QUIT', [221, 250]);
        return true;
    } finally {
        fclose($fp);
    }
}
