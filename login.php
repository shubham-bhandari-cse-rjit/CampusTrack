

<?php
require_once "db.php";
require_once "includes/complaint_helpers.php";
require_once "includes/otp_helpers.php";

ensure_session_started();
ensure_otp_schema($conn);
$csrf_token = get_csrf_token();
$success = $_SESSION["login_flash_success"] ?? "";
unset($_SESSION["login_flash_success"]);
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["login"])) {

    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {
        $error = "Invalid request. Please refresh the page and try again.";
    } else {
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Enter a valid college email address!";
        } else {
            $sql = "SELECT id, full_name, email, password, role, faculty_type, is_verified
                    FROM users
                    WHERE email = ?
                    LIMIT 1";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows == 1) {

                $user = $result->fetch_assoc();

                if (password_verify($password, $user["password"])) {

                    if ($user["role"] === "student" && !is_valid_student_college_email((string) $user["email"])) {

                        $error = "Students can only log in with an authorized RJIT college email (e.g., 0902cs241173@rjit.ac.in).";

                    } elseif ($user["role"] === "faculty" && !is_valid_faculty_college_email((string) $user["email"])) {

                        $error = "Faculty/HOD can only log in with an authorized RJIT name email (e.g., name@rjit.ac.in).";

                    } elseif ((int) ($user["is_verified"] ?? 0) !== 1) {

                        $user_id = (int) $user["id"];
                        $_SESSION["pending_verify_user_id"] = $user_id;
                        $_SESSION["pending_verify_email"] = (string) $user["email"];

                        if (generate_and_send_user_otp($conn, $user_id, (string) $user["email"], (string) $user["full_name"], $otp_error, true)) {
                            $_SESSION["otp_flash_message"] = "Please verify your email first. A 6-digit OTP was sent to " . $user["email"] . ".";
                        } else {
                            $_SESSION["otp_flash_error"] = "Your email is not verified yet. " . ($otp_error ?: "Please request a new OTP.");
                        }

                        $stmt->close();
                        header("Location: verify_otp.php");
                        exit();

                    } else {

                        session_regenerate_id(true);

                        $_SESSION["user_id"] = $user["id"];
                        $_SESSION["name"] = $user["full_name"];
                        $_SESSION["email"] = $user["email"];
                        $_SESSION["role"] = $user["role"];
                        $_SESSION["faculty_type"] = $user["faculty_type"];

                        if ($user["role"] == "student") {

                            header("Location: student/dashboard.php");
                            exit;

                        } elseif ($user["role"] == "faculty" &&
                                  $user["faculty_type"] == "hod") {

                            header("Location: hod/dashboard.php");
                            exit;

                        } elseif ($user["role"] == "faculty") {

                            header("Location: faculty/dashboard.php");
                            exit;

                        } elseif ($user["role"] == "admin") {

                            header("Location: admin/dashboard.php");
                            exit;

                        } else {

                            $error = "Invalid account role!";
                        }
                    }

                } else {

                    $error = "Incorrect email or password!";
                }

            } else {

                $error = "Account not found!";
            }

            $stmt->close();
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusTrack Login</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f0f4f8;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .login-box {
            background: white;
            padding: 40px;
            width: 400px;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.1);
        }

        h1, h2 {
            text-align: center;
            color: #1e293b;
        }

        p {
            text-align: center;
            color: #64748b;
        }

        label {
            display: block;
            margin-top: 20px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 13px;
            margin-top: 8px;
            box-sizing: border-box;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
        }

        button {
            width: 100%;
            padding: 14px;
            margin-top: 25px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background: #1d4ed8;
        }

        .error {
            color: red;
            background: #fee2e2;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 12px;
        }

        .success {
            color: #166534;
            background: #dcfce7;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 12px;
        }

        a {
            color: #2563eb;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="login-box">

    <h1>🅲 CampusTrack</h1>

    <h2>Welcome Back!</h2>

    <p>Login to track and manage campus issues</p>

    <?php if ($success != ""): ?>
        <div class="success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <?php if ($error != ""): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">

        <label>College Email</label>
        <input type="email" name="email"
               placeholder="Enter your college email" required>

        <label>Password</label>
        <input type="password" name="password"
               placeholder="Enter your password" required>

        <button type="submit" name="login">Login</button>

    </form>

    <p>Don't have an account?
        <a href="register.php">Create Account</a>
    </p>

    <p><a href="index.html">Back to Home</a></p>

</div>

</body>
</html>
