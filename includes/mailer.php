<?php

/**
 * Lightweight Core PHP SMTP mailer for sending verification OTP emails
 * without external package dependencies.
 */

/**
 * Load SMTP configuration from config.local.php if present.
 *
 * @return array<string, mixed>|null
 */
function load_smtp_config(): ?array
{
    $config_file = __DIR__ . "/../config.local.php";
    if (!is_file($config_file)) {
        return null;
    }

    $config = require $config_file;
    if (!is_array($config) || empty($config["smtp"]) || !is_array($config["smtp"])) {
        return null;
    }

    return $config["smtp"];
}

/**
 * Read a complete (possibly multi-line) SMTP response and return [code, message].
 *
 * @param resource $socket
 * @return array{0: int, 1: string}
 */
function smtp_read_response($socket): array
{
    $data = "";
    $code = 0;

    while (($line = fgets($socket, 2048)) !== false) {
        $data .= $line;
        if (preg_match('/^(\d{3})([ -])/', $line, $matches)) {
            $code = (int) $matches[1];
            if ($matches[2] === " ") {
                break;
            }
        } else {
            break;
        }
    }

    return [$code, trim($data)];
}

/**
 * Send an SMTP command and assert the expected response code(s).
 *
 * @param resource $socket
 * @param int[] $expected_codes
 */
function smtp_send_command($socket, string $command, array $expected_codes): void
{
    fwrite($socket, $command . "\r\n");
    [$code, $response] = smtp_read_response($socket);
    if (!in_array($code, $expected_codes, true)) {
        throw new RuntimeException("SMTP error ($code): $response");
    }
}

/**
 * Send a 6-digit OTP email via configured SMTP server.
 */
function send_otp_email(string $to_email, string $recipient_name, string $otp_code, ?string &$error = null): bool
{
    $smtp = load_smtp_config();
    if ($smtp === null) {
        $error = "SMTP is not configured. Copy config.example.php to config.local.php and add your mail settings.";
        return false;
    }

    $host = trim((string) ($smtp["host"] ?? ""));
    $port = (int) ($smtp["port"] ?? 587);
    $encryption = strtolower(trim((string) ($smtp["encryption"] ?? "tls")));
    $username = trim((string) ($smtp["username"] ?? ""));
    $password = (string) ($smtp["password"] ?? "");
    $from_email = trim((string) ($smtp["from_email"] ?? $username));
    $from_name = trim((string) ($smtp["from_name"] ?? "CampusTrack"));

    if (
        $host === "" ||
        $port <= 0 ||
        $username === "" ||
        $password === "" ||
        $username === "your-email@gmail.com" ||
        $password === "your-app-password" ||
        filter_var($from_email, FILTER_VALIDATE_EMAIL) === false
    ) {
        $error = "SMTP credentials in config.local.php are incomplete.";
        return false;
    }

    $remote = ($encryption === "ssl" ? "ssl://" : "tcp://") . $host . ":" . $port;
    $socket = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT);
    if (!$socket) {
        error_log("CampusTrack SMTP connect error ($errno): $errstr");
        $error = "Could not connect to mail server. Please check SMTP host/port.";
        return false;
    }

    stream_set_timeout($socket, 15);

    try {
        [$greet_code, $greet_msg] = smtp_read_response($socket);
        if ($greet_code !== 220) {
            throw new RuntimeException("Unexpected SMTP greeting ($greet_code): $greet_msg");
        }

        $ehlo_host = $_SERVER["SERVER_NAME"] ?? "localhost";
        smtp_send_command($socket, "EHLO " . preg_replace('/[^A-Za-z0-9.-]/', '', $ehlo_host), [250]);

        if ($encryption === "tls") {
            smtp_send_command($socket, "STARTTLS", [220]);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException("Failed to negotiate TLS encryption with SMTP server.");
            }
            smtp_send_command($socket, "EHLO " . preg_replace('/[^A-Za-z0-9.-]/', '', $ehlo_host), [250]);
        }

        smtp_send_command($socket, "AUTH LOGIN", [334]);
        smtp_send_command($socket, base64_encode($username), [334]);
        smtp_send_command($socket, base64_encode($password), [235]);

        smtp_send_command($socket, "MAIL FROM:<" . $from_email . ">", [250]);
        smtp_send_command($socket, "RCPT TO:<" . $to_email . ">", [250, 251]);
        smtp_send_command($socket, "DATA", [354]);

        $safe_name = str_replace(["\r", "\n"], "", $recipient_name);
        $safe_from_name = str_replace(["\r", "\n"], "", $from_name);
        $subject = "CampusTrack Email Verification OTP";

        $body = "Hello " . $safe_name . ",\r\n\r\n"
            . "Your CampusTrack verification code is: " . $otp_code . "\r\n\r\n"
            . "This code is valid for 10 minutes. Do not share it with anyone.\r\n\r\n"
            . "If you did not request this, you can safely ignore this email.\r\n";

        $headers = [
            "Date: " . date("r"),
            "From: " . $safe_from_name . " <" . $from_email . ">",
            "To: " . $safe_name . " <" . $to_email . ">",
            "Subject: " . $subject,
            "MIME-Version: 1.0",
            "Content-Type: text/plain; charset=UTF-8",
            "Content-Transfer-Encoding: 8bit",
        ];

        $raw_message = implode("\r\n", $headers) . "\r\n\r\n" . $body;
        // Dot-stuff lines starting with '.' per RFC 5321
        $raw_message = preg_replace('/^\./m', '..', $raw_message);

        fwrite($socket, $raw_message . "\r\n.\r\n");
        [$data_code, $data_msg] = smtp_read_response($socket);
        if ($data_code !== 250) {
            throw new RuntimeException("SMTP message rejected ($data_code): $data_msg");
        }

        @fwrite($socket, "QUIT\r\n");
        fclose($socket);
        return true;
    } catch (Throwable $e) {
        error_log("CampusTrack SMTP send failed: " . $e->getMessage());
        @fclose($socket);
        $error = "Failed to send verification email. Please verify your SMTP configuration.";
        return false;
    }
}
