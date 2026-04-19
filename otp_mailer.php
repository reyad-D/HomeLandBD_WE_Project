<?php
// ============================================================
//  otp_mailer.php  –  OTP generation & email sending helper
//  Uses PHP's built-in mail() function (free / no library needed)
//  Requires your server's sendmail / SMTP to be configured.
//  On XAMPP Windows: configure php.ini [mail function] or use
//  a local mail relay like hMailServer / Papercut.
// ============================================================

/**
 * Generate a 6-digit OTP, store it in the users table, and email it.
 *
 * @param  int    $userId  The user's id
 * @param  string $email   Recipient email
 * @param  string $name    Recipient first name
 * @param  string $purpose 'register' | 'login'
 * @return bool   true on mail success, false on failure
 */
function sendOtp(int $userId, string $email, string $name, string $purpose = 'login'): bool {
    // 1. Generate a 6-digit code
    $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    // 2. Store in DB with 10-minute expiry
    $expires = date('Y-m-d H:i:s', time() + 600);
    db()->prepare("UPDATE users SET otp_code=?, otp_expires_at=? WHERE id=?")
        ->execute([$otp, $expires, $userId]);

    // 3. Build email
    $subject = 'HomeLandBD – Your Verification Code';
    $actionText = $purpose === 'register' ? 'verify your email address' : 'complete your login';

    $body = "Hello {$name},\r\n\r\n"
          . "Your HomeLandBD verification code to {$actionText} is:\r\n\r\n"
          . "  {$otp}\r\n\r\n"
          . "This code expires in 10 minutes.\r\n\r\n"
          . "If you did not request this, please ignore this email.\r\n\r\n"
          . "— HomeLandBD Team";

    $headers  = "From: HomeLandBD <no-reply@homelandbd.com>\r\n";
    $headers .= "Reply-To: no-reply@homelandbd.com\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    // 4. Send
    return mail($email, $subject, $body, $headers);
}

/**
 * Verify the OTP entered by the user.
 *
 * @param  int    $userId
 * @param  string $entered  The code the user typed
 * @return bool
 */
function verifyOtp(int $userId, string $entered): bool {
    $stmt = db()->prepare(
        "SELECT otp_code, otp_expires_at FROM users WHERE id=? AND otp_code IS NOT NULL"
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if (!$row) return false;
    if ($row['otp_code'] !== trim($entered)) return false;
    if (strtotime($row['otp_expires_at']) < time()) return false;

    // Clear the OTP after successful verification
    db()->prepare("UPDATE users SET otp_code=NULL, otp_expires_at=NULL WHERE id=?")
        ->execute([$userId]);

    return true;
}
