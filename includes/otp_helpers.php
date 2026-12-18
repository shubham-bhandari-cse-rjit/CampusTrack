<?php

/**
 * Email OTP schema setup, generation, rate limiting, and verification helpers.
 */

require_once __DIR__ . "/mailer.php";

/**
 * Ensure users.is_verified / verified_at and email_otps table exist
 * even on databases imported before OTP support was added.
 */
function ensure_otp_schema(mysqli $conn): void
{
    $col_res = $conn->query("SHOW COLUMNS FROM `users` LIKE 'is_verified'");
    if ($col_res && $col_res->num_rows === 0) {
        $conn->query(
            "ALTER TABLE `users`
             ADD COLUMN `is_verified` tinyint(1) NOT NULL DEFAULT 1,
             ADD COLUMN `verified_at` timestamp NULL DEFAULT NULL"
        );
    }
    if ($col_res) {
        $col_res->free();
    }

    $conn->query(
        "CREATE TABLE IF NOT EXISTS `email_otps` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `otp_hash` varchar(255) NOT NULL,
            `expires_at` datetime NOT NULL,
            `attempts` int(11) NOT NULL DEFAULT 0,
            `created_at` timestamp NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_email_otps_user` (`user_id`),
            CONSTRAINT `fk_email_otps_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );
}

/**
 * Generate a 6-digit OTP, store its hash with a 10-minute expiry, and email it to the user.
 */
function generate_and_send_user_otp(
    mysqli $conn,
    int $user_id,
    string $email,
    string $full_name,
    ?string &$error = null,
    bool $enforce_cooldown = true
): bool {
    if ($enforce_cooldown) {
        $cooldown_stmt = $conn->prepare(
            "SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) AS elapsed
             FROM email_otps
             WHERE user_id = ?
             ORDER BY id DESC
             LIMIT 1"
        );
        if ($cooldown_stmt) {
            $cooldown_stmt->bind_param("i", $user_id);
            $cooldown_stmt->execute();
            $res = $cooldown_stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                $elapsed = (int) ($row["elapsed"] ?? 60);
                if ($elapsed >= 0 && $elapsed < 60) {
                    $wait = 60 - $elapsed;
                    $error = "Please wait {$wait} seconds before requesting another OTP.";
                    $cooldown_stmt->close();
                    return false;
                }
            }
            $cooldown_stmt->close();
        }
    }

    $otp_code = (string) random_int(100000, 999999);
    $otp_hash = password_hash($otp_code, PASSWORD_DEFAULT);

    $del_stmt = $conn->prepare("DELETE FROM email_otps WHERE user_id = ?");
    if ($del_stmt) {
        $del_stmt->bind_param("i", $user_id);
        $del_stmt->execute();
        $del_stmt->close();
    }

    $ins_stmt = $conn->prepare(
        "INSERT INTO email_otps (user_id, otp_hash, expires_at)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))"
    );
    if (!$ins_stmt) {
        $error = "Could not create verification code.";
        return false;
    }
    $ins_stmt->bind_param("is", $user_id, $otp_hash);
    $ins_stmt->execute();
    $otp_id = $conn->insert_id;
    $ins_stmt->close();

    if (!send_otp_email($email, $full_name, $otp_code, $mail_error)) {
        $cleanup = $conn->prepare("DELETE FROM email_otps WHERE id = ?");
        if ($cleanup) {
            $cleanup->bind_param("i", $otp_id);
            $cleanup->execute();
            $cleanup->close();
        }
        $error = $mail_error ?: "Could not send verification email.";
        return false;
    }

    return true;
}

/**
 * Verify a 6-digit OTP submitted by the user and mark the user account verified.
 */
function verify_user_otp(mysqli $conn, int $user_id, string $submitted_otp, ?string &$error = null): bool
{
    $submitted_otp = trim($submitted_otp);
    if (preg_match('/^\d{6}$/', $submitted_otp) !== 1) {
        $error = "Enter a valid 6-digit OTP.";
        return false;
    }

    $stmt = $conn->prepare(
        "SELECT id, otp_hash, attempts, (NOW() > expires_at) AS is_expired
         FROM email_otps
         WHERE user_id = ?
         ORDER BY id DESC
         LIMIT 1"
    );
    if (!$stmt) {
        $error = "Unable to verify OTP right now.";
        return false;
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        $error = "No active OTP found. Please click Resend OTP.";
        return false;
    }

    $max_attempts = 5;
    $attempts = (int) $row["attempts"];
    if ($attempts >= $max_attempts) {
        $error = "Too many incorrect attempts. Please request a new OTP.";
        return false;
    }

    if ((int) $row["is_expired"] === 1) {
        $error = "OTP has expired. Please request a new OTP.";
        return false;
    }

    if (!password_verify($submitted_otp, (string) $row["otp_hash"])) {
        $upd = $conn->prepare("UPDATE email_otps SET attempts = attempts + 1 WHERE id = ?");
        if ($upd) {
            $otp_row_id = (int) $row["id"];
            $upd->bind_param("i", $otp_row_id);
            $upd->execute();
            $upd->close();
        }
        $remaining = $max_attempts - ($attempts + 1);
        $error = $remaining > 0
            ? "Incorrect OTP. {$remaining} attempt(s) remaining."
            : "Too many incorrect attempts. Please request a new OTP.";
        return false;
    }

    $conn->begin_transaction();
    try {
        $verify_stmt = $conn->prepare("UPDATE users SET is_verified = 1, verified_at = NOW() WHERE id = ?");
        $verify_stmt->bind_param("i", $user_id);
        $verify_stmt->execute();
        $verify_stmt->close();

        $del_stmt = $conn->prepare("DELETE FROM email_otps WHERE user_id = ?");
        $del_stmt->bind_param("i", $user_id);
        $del_stmt->execute();
        $del_stmt->close();

        $conn->commit();
        return true;
    } catch (Throwable $e) {
        $conn->rollback();
        $error = "Could not complete verification. Please try again.";
        return false;
    }
}
