<?php
require_once "db.php";
require_once "includes/complaint_helpers.php";
require_once "includes/otp_helpers.php";

ensure_session_started();
ensure_otp_schema($conn);
$csrf_token = get_csrf_token();

$pending_user_id = (int) ($_SESSION["pending_verify_user_id"] ?? 0);
if ($pending_user_id <= 0) {
    header("Location: login.php");
    exit();
}

$user_stmt = $conn->prepare("SELECT id, full_name, email, is_verified FROM users WHERE id = ? LIMIT 1");
$user_stmt->bind_param("i", $pending_user_id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();

if (!$user || (int) $user["is_verified"] === 1) {
    unset($_SESSION["pending_verify_user_id"], $_SESSION["pending_verify_email"]);
    header("Location: login.php");
    exit();
}

$message = $_SESSION["otp_flash_message"] ?? "";
$error = $_SESSION["otp_flash_error"] ?? "";
unset($_SESSION["otp_flash_message"], $_SESSION["otp_flash_error"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {
        $_SESSION["otp_flash_error"] = "Invalid request. Please refresh and try again.";
    } elseif (isset($_POST["verify_otp"])) {
        $otp_input = trim((string) ($_POST["otp"] ?? ""));
        if (verify_user_otp($conn, $pending_user_id, $otp_input, $verify_error)) {
            unset($_SESSION["pending_verify_user_id"], $_SESSION["pending_verify_email"]);
            $_SESSION["login_flash_success"] = "Email verified successfully! You can now log in.";
            header("Location: login.php");
            exit();
        }
        $_SESSION["otp_flash_error"] = $verify_error ?: "OTP verification failed.";
    } elseif (isset($_POST["resend_otp"])) {
        if (generate_and_send_user_otp($conn, $pending_user_id, (string) $user["email"], (string) $user["full_name"], $send_error, true)) {
            $_SESSION["otp_flash_message"] = "A new 6-digit OTP has been sent to " . $user["email"] . ".";
        } else {
            $_SESSION["otp_flash_error"] = $send_error ?: "Could not resend OTP.";
        }
    }

    header("Location: verify_otp.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Email OTP - CampusTrack</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background: #f0f4f8;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .verify-box {
            background: #ffffff;
            padding: 36px;
            width: 100%;
            max-width: 420px;
            border-radius: 14px;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
        }
        h2 {
            margin: 0 0 8px;
            text-align: center;
            color: #1e293b;
        }
        .subtitle {
            margin: 0 0 20px;
            text-align: center;
            color: #64748b;
            font-size: 14px;
            line-height: 1.5;
        }
        .alert {
            padding: 11px 14px;
            border-radius: 7px;
            margin-bottom: 16px;
            font-size: 14px;
        }
        .alert-success {
            background: #dcfce7;
            color: #166534;
        }
        .alert-error {
            background: #fee2e2;
            color: #b91c1c;
        }
        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            color: #334155;
        }
        input[type="text"] {
            width: 100%;
            padding: 13px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 20px;
            letter-spacing: 6px;
            text-align: center;
        }
        button {
            width: 100%;
            padding: 13px;
            margin-top: 16px;
            border: none;
            border-radius: 7px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }
        .btn-primary {
            background: #2563eb;
            color: #ffffff;
        }
        .btn-primary:hover {
            background: #1d4ed8;
        }
        .btn-secondary {
            background: #e2e8f0;
            color: #1e293b;
        }
        .btn-secondary:hover {
            background: #cbd5e1;
        }
        .back {
            display: block;
            text-align: center;
            margin-top: 18px;
            color: #2563eb;
            text-decoration: none;
            font-size: 14px;
        }
    </style>
</head>
<body>

<div class="verify-box">
    <h2>Verify Your Email</h2>
    <p class="subtitle">
        Enter the 6-digit OTP sent to<br>
        <strong><?php echo htmlspecialchars((string) $user["email"]); ?></strong>
    </p>

    <?php if ($message !== ""): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        <label for="otp">6-Digit OTP</label>
        <input type="text" id="otp" name="otp" inputmode="numeric" pattern="\d{6}" maxlength="6" placeholder="000000" required>
        <button type="submit" name="verify_otp" class="btn-primary">Verify &amp; Continue</button>
    </form>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        <button type="submit" name="resend_otp" class="btn-secondary">Resend OTP</button>
    </form>

    <a class="back" href="login.php">Back to Login</a>
</div>

</body>
</html>
<?php
$conn->close();
?>
