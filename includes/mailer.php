<?php
/**
 * SMTP Mailer — sends emails via Gmail SMTP using raw sockets
 * No external libraries needed.
 */

function smtpSend($to, $subject, $htmlBody) {
    $host = MAIL_HOST;
    $port = MAIL_PORT;
    $user = MAIL_USER;
    $pass = MAIL_PASS;
    $fromName = MAIL_FROM_NAME;
    
    // Connect to SMTP server
    $socket = @fsockopen('tls://' . $host, 465, $errno, $errstr, 10);
    if (!$socket) {
        // Try STARTTLS on port 587
        $socket = @fsockopen($host, $port, $errno, $errstr, 10);
        if (!$socket) {
            error_log("SMTP connect failed: $errstr ($errno)");
            return false;
        }
        fgets($socket, 512); // read greeting
        fwrite($socket, "EHLO autopost\r\n"); fgets($socket, 512);
        fwrite($socket, "STARTTLS\r\n"); fgets($socket, 512);
        stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT);
        fwrite($socket, "EHLO autopost\r\n"); 
        // Read all EHLO responses
        stream_set_timeout($socket, 2);
        while ($line = fgets($socket, 512)) {
            if (substr($line, 3, 1) === ' ') break;
        }
    } else {
        fgets($socket, 512); // read greeting
        fwrite($socket, "EHLO autopost\r\n");
        stream_set_timeout($socket, 2);
        while ($line = fgets($socket, 512)) {
            if (substr($line, 3, 1) === ' ') break;
        }
    }
    
    // AUTH LOGIN
    fwrite($socket, "AUTH LOGIN\r\n");
    fgets($socket, 512);
    fwrite($socket, base64_encode($user) . "\r\n");
    fgets($socket, 512);
    fwrite($socket, base64_encode($pass) . "\r\n");
    $authResponse = fgets($socket, 512);
    
    if (substr($authResponse, 0, 3) !== '235') {
        error_log("SMTP auth failed: $authResponse");
        fclose($socket);
        return false;
    }
    
    // MAIL FROM
    fwrite($socket, "MAIL FROM:<$user>\r\n");
    fgets($socket, 512);
    
    // RCPT TO
    fwrite($socket, "RCPT TO:<$to>\r\n");
    fgets($socket, 512);
    
    // DATA
    fwrite($socket, "DATA\r\n");
    fgets($socket, 512);
    
    // Build message
    $boundary = md5(uniqid(time()));
    $headers = "From: $fromName <$user>\r\n";
    $headers .= "To: $to\r\n";
    $headers .= "Subject: $subject\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "Date: " . date('r') . "\r\n";
    $headers .= "\r\n";
    
    fwrite($socket, $headers);
    fwrite($socket, $htmlBody . "\r\n");
    fwrite($socket, ".\r\n");
    $result = fgets($socket, 512);
    
    fwrite($socket, "QUIT\r\n");
    fclose($socket);
    
    return substr($result, 0, 3) === '250';
}

/**
 * Send OTP login code
 */
function sendOTPEmail($email, $username, $otp) {
    $html = '
    <div style="font-family:Arial,sans-serif;max-width:500px;margin:0 auto;background:#1a1a2e;color:#e0e0e0;border-radius:12px;overflow:hidden;">
        <div style="background:linear-gradient(135deg,#6366f1,#8b5cf6);padding:30px;text-align:center;">
            <h1 style="margin:0;font-size:24px;color:#fff;">AutoPost</h1>
            <p style="margin:8px 0 0;color:rgba(255,255,255,0.8);font-size:14px;">Kode Login OTP</p>
        </div>
        <div style="padding:30px;">
            <p style="margin:0 0 16px;">Halo <strong>' . htmlspecialchars($username) . '</strong>,</p>
            <p style="margin:0 0 24px;color:#aaa;">Gunakan kode berikut untuk login ke AutoPost:</p>
            <div style="text-align:center;margin:24px 0;">
                <div style="display:inline-block;background:#0d0d1a;border:2px solid #6366f1;border-radius:12px;padding:20px 40px;letter-spacing:12px;font-size:36px;font-weight:800;color:#fff;">' . $otp . '</div>
            </div>
            <p style="text-align:center;color:#f59e0b;font-size:13px;font-weight:500;">Kode berlaku 5 menit</p>
            <p style="margin:20px 0 0;color:#666;font-size:11px;">Jika Anda tidak meminta kode ini, abaikan email ini. Jangan berikan kode OTP kepada siapapun.</p>
        </div>
    </div>';
    
    return smtpSend($email, 'Kode Login OTP - AutoPost', $html);
}

/**
 * Send OTP via WhatsApp using Fonnte API
 */
function sendWhatsAppOTP($phone, $username, $otp) {
    if (!defined('FONNTE_TOKEN') || empty(FONNTE_TOKEN)) {
        return false;
    }
    
    // Format phone for international (replace leading 0 with 62)
    $target = $phone;
    if (substr($target, 0, 1) === '0') {
        $target = '62' . substr($target, 1);
    }
    
    $message = "🔐 *Kode Login AutoPost*\n\n"
        . "Halo *{$username}* 👋,\n"
        . "Kode OTP Anda:\n\n"
        . "🔑 *{$otp}*\n\n"
        . "⏰ Berlaku 5 menit.\n"
        . "⚠️ Jangan berikan kode ini kepada siapapun.\n\n"
        . "🤖 _— AutoPost Bot_";

    $ch = curl_init('https://api.fonnte.com/send');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'target' => $target,
            'message' => $message,
        ],
        CURLOPT_HTTPHEADER => [
            'Authorization: ' . FONNTE_TOKEN,
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $result = json_decode($response, true);
        return !empty($result['status']);
    }
    
    return false;
}
