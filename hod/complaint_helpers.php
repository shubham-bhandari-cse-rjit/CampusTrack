<?php

/**
 * HOD-specific authentication, schema wrapper, and status update helpers.
 */

require_once __DIR__ . "/../includes/complaint_helpers.php";

/**
 * Ensure the current session belongs to an authenticated HOD user.
 *
 * @return int Authenticated HOD user ID.
 */
function require_hod_auth(): int
{
    ensure_session_started();

    if (
        !isset($_SESSION["user_id"]) ||
        ($_SESSION["role"] ?? "") !== "faculty" ||
        ($_SESSION["faculty_type"] ?? "") !== "hod" ||
        !is_valid_faculty_college_email((string) ($_SESSION["email"] ?? ""))
    ) {
        header("Location: ../login.php");
        exit();
    }

    return (int) $_SESSION["user_id"];
}

/**
 * Normalize empty/null complaint status to Pending.
 */
function normalize_hod_status(?string $status): string
{
    return normalize_complaint_status($status);
}

/**
 * Ensure schema compatibility for HOD complaint features.
 */
function ensure_hod_complaint_schema(mysqli $conn): void
{
    ensure_complaint_schema($conn);
}

/**
 * Update complaint status for a complaint assigned to the given HOD.
 */
function update_hod_complaint_status(mysqli $conn, int $complaint_id, int $hod_id, string $new_status): bool
{
    if ($complaint_id <= 0 || !in_array($new_status, allowed_hod_statuses(), true)) {
        return false;
    }

    $stmt = $conn->prepare("UPDATE complaints SET status = ? WHERE id = ? AND assigned_to = ?");
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("sii", $new_status, $complaint_id, $hod_id);
    $ok = $stmt->execute() && $stmt->affected_rows >= 0;
    $stmt->close();

    return $ok;
}
