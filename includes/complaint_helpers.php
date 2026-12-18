<?php

/**
 * Shared authentication, schema, CSRF, status, remarks, and upload helpers
 * used across both HOD and Student portals.
 */

/**
 * Ensure a session is active.
 */
function ensure_session_started(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

/**
 * Return (and lazily initialize) the session CSRF token.
 */
function get_csrf_token(): string
{
    ensure_session_started();
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

/**
 * Validate a submitted CSRF token against the session token.
 */
function verify_csrf_token(?string $submitted_token): bool
{
    ensure_session_started();
    if (!is_string($submitted_token) || $submitted_token === "" || empty($_SESSION["csrf_token"])) {
        return false;
    }

    return hash_equals($_SESSION["csrf_token"], $submitted_token);
}

/**
 * Allowed complaint statuses selectable by HODs.
 *
 * @return string[]
 */
function allowed_hod_statuses(): array
{
    return ["Pending", "Seen", "Completed"];
}

/**
 * Normalize empty/null complaint status to Pending.
 */
function normalize_complaint_status(?string $status): string
{
    $trimmed = trim((string) $status);
    return $trimmed !== "" ? $trimmed : "Pending";
}

/**
 * Map a complaint status to its CSS badge class.
 */
function status_badge_class(string $status): string
{
    return match (strtolower(trim($status))) {
        "seen", "in progress" => "badge-seen",
        "completed", "resolved" => "badge-completed",
        default => "badge-pending",
    };
}

/**
 * Return a student-friendly explanation of whether the HOD has seen the complaint.
 */
function student_seen_label(string $status): string
{
    return match (strtolower(trim($status))) {
        "seen", "in progress" => "HOD has seen this complaint",
        "completed", "resolved" => "Seen & completed by HOD",
        default => "Not seen by HOD yet",
    };
}

/**
 * Ensure complaint_remarks table and Pending/Seen/Completed enum values exist
 * even when running against an older imported database.
 */
function ensure_complaint_schema(mysqli $conn): void
{
    $conn->query(
        "CREATE TABLE IF NOT EXISTS `complaint_remarks` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `complaint_id` int(11) NOT NULL,
            `user_id` int(11) NOT NULL,
            `remark` text NOT NULL,
            `status_snapshot` varchar(30) DEFAULT NULL,
            `created_at` timestamp NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_complaint_remarks_complaint` (`complaint_id`),
            KEY `idx_complaint_remarks_user` (`user_id`),
            CONSTRAINT `fk_complaint_remarks_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_complaint_remarks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );

    $col_res = $conn->query("SHOW COLUMNS FROM `complaints` LIKE 'status'");
    if ($col_res && ($col = $col_res->fetch_assoc())) {
        $type = (string) ($col["Type"] ?? "");
        if (strpos($type, "'Seen'") === false || strpos($type, "'Completed'") === false) {
            $conn->query(
                "ALTER TABLE `complaints`
                 MODIFY COLUMN `status` enum('Pending','Seen','Completed','In Progress','Resolved') DEFAULT 'Pending'"
            );
        }
        $col_res->free();
    }
}

/**
 * Fetch all remarks for a complaint ordered newest first.
 *
 * @return array<int, array<string, mixed>>
 */
function fetch_complaint_remarks(mysqli $conn, int $complaint_id): array
{
    $remarks = [];
    $sql = "SELECT
                cr.id,
                cr.remark,
                cr.status_snapshot,
                cr.created_at,
                u.full_name AS author_name
            FROM complaint_remarks cr
            INNER JOIN users u ON cr.user_id = u.id
            WHERE cr.complaint_id = ?
            ORDER BY cr.created_at DESC, cr.id DESC";

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("i", $complaint_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $remarks[] = $row;
        }
        $stmt->close();
    }

    return $remarks;
}

/**
 * Resolve a stored complaint photo path to a safe relative URL from a subdirectory (e.g. hod/ or student/).
 */
function resolve_complaint_photo_url(?string $photo): ?string
{
    $photo = trim((string) $photo);
    if ($photo === "") {
        return null;
    }

    $normalized = ltrim(str_replace("\\", "/", $photo), "./");
    if (!str_starts_with($normalized, "uploads/")) {
        return null;
    }

    $project_root = dirname(__DIR__);
    $uploads_root = realpath($project_root . "/uploads");
    $resolved_file = realpath($project_root . "/" . $normalized);

    if ($uploads_root === false || $resolved_file === false) {
        return null;
    }

    if (!str_starts_with($resolved_file, $uploads_root . DIRECTORY_SEPARATOR) || !is_file($resolved_file)) {
        return null;
    }

    return "../" . $normalized;
}

/**
 * Count total, pending, seen, and completed complaints in a list of complaint rows.
 *
 * @param array<int, array<string, mixed>> $complaints
 * @return array{total: int, pending: int, seen: int, completed: int}
 */
function summarize_complaint_counts(array $complaints): array
{
    $counts = [
        "total" => 0,
        "pending" => 0,
        "seen" => 0,
        "completed" => 0,
    ];

    foreach ($complaints as $row) {
        $counts["total"]++;
        $status_key = strtolower(normalize_complaint_status($row["status"] ?? ""));
        if ($status_key === "seen" || $status_key === "in progress") {
            $counts["seen"]++;
        } elseif ($status_key === "completed" || $status_key === "resolved") {
            $counts["completed"]++;
        } else {
            $counts["pending"]++;
        }
    }

    return $counts;
}

/**
 * Truncate text cleanly for table previews.
 */
function truncate_text(string $text, int $limit = 70): string
{
    if (function_exists("mb_strimwidth")) {
        return mb_strimwidth($text, 0, $limit + 3, "...");
    }

    return strlen($text) > $limit ? substr($text, 0, $limit) . "..." : $text;
}

/**
 * Validate whether an email matches the authorized RJIT student email format
 * (e.g., 0902cs241173@rjit.ac.in).
 */
function is_valid_student_college_email(string $email): bool
{
    $normalized = strtolower(trim($email));
    return preg_match('/^0902[a-z]{2,6}[0-9]{4,8}@rjit\.ac\.in$/', $normalized) === 1;
}

/**
 * Validate whether an email matches the authorized RJIT teacher/faculty email format
 * (name-based local part + @rjit.ac.in, without student 0902 enrollment prefix).
 */
function is_valid_faculty_college_email(string $email): bool
{
    $normalized = strtolower(trim($email));
    if (filter_var($normalized, FILTER_VALIDATE_EMAIL) === false) {
        return false;
    }
    if (is_valid_student_college_email($normalized) || str_starts_with($normalized, "0902")) {
        return false;
    }

    return preg_match('/^[a-z][a-z0-9._-]*@rjit\.ac\.in$/', $normalized) === 1;
}

/**
 * Format a nullable database timestamp safely for display (avoids PHP 8.1+ strtotime(null) deprecation).
 */
function format_display_datetime(?string $datetime): string
{
    $value = trim((string) $datetime);
    if ($value === "") {
        return "N/A";
    }

    $timestamp = strtotime($value);
    return $timestamp !== false ? date("d M Y, h:i A", $timestamp) : "N/A";
}

