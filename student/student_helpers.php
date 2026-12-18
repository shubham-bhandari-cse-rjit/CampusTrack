<?php

/**
 * Student-specific authentication and complaint retrieval helpers.
 */

require_once __DIR__ . "/../includes/complaint_helpers.php";

/**
 * Ensure the current session belongs to an authenticated student user.
 *
 * @return int Authenticated student user ID.
 */
function require_student_auth(): int
{
    ensure_session_started();

    if (
        !isset($_SESSION["user_id"]) ||
        ($_SESSION["role"] ?? "") !== "student" ||
        !is_valid_student_college_email((string) ($_SESSION["email"] ?? ""))
    ) {
        header("Location: ../login.php");
        exit();
    }

    return (int) $_SESSION["user_id"];
}

/**
 * Fetch all complaints submitted by the student along with assigned authority and latest remark.
 *
 * @return array<int, array<string, mixed>>
 */
function fetch_student_complaints(mysqli $conn, int $student_id): array
{
    $sql = "SELECT
                c.id,
                c.title,
                c.category,
                c.description,
                c.location,
                c.photo,
                COALESCE(NULLIF(c.status, ''), 'Pending') AS status,
                c.created_at,
                d.department_name,
                assignee.full_name AS assigned_to_name,
                assignee.faculty_type AS assigned_to_type,
                (SELECT COUNT(*) FROM complaint_remarks cr WHERE cr.complaint_id = c.id) AS remark_count,
                (SELECT cr2.remark FROM complaint_remarks cr2 WHERE cr2.complaint_id = c.id ORDER BY cr2.created_at DESC, cr2.id DESC LIMIT 1) AS latest_remark,
                (SELECT cr3.created_at FROM complaint_remarks cr3 WHERE cr3.complaint_id = c.id ORDER BY cr3.created_at DESC, cr3.id DESC LIMIT 1) AS latest_remark_at
            FROM complaints c
            LEFT JOIN departments d ON c.department_id = d.id
            LEFT JOIN users assignee ON c.assigned_to = assignee.id
            WHERE c.student_id = ?
            ORDER BY c.created_at DESC, c.id DESC";

    $complaints = [];
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $complaints[] = $row;
        }
        $stmt->close();
    }

    return $complaints;
}

/**
 * Fetch a single complaint owned by the given student.
 *
 * @return array<string, mixed>|null
 */
function fetch_student_complaint_by_id(mysqli $conn, int $complaint_id, int $student_id): ?array
{
    if ($complaint_id <= 0) {
        return null;
    }

    $sql = "SELECT
                c.id,
                c.title,
                c.category,
                c.description,
                c.location,
                c.photo,
                COALESCE(NULLIF(c.status, ''), 'Pending') AS status,
                c.created_at,
                d.department_name,
                assignee.full_name AS assigned_to_name,
                assignee.faculty_type AS assigned_to_type
            FROM complaints c
            LEFT JOIN departments d ON c.department_id = d.id
            LEFT JOIN users assignee ON c.assigned_to = assignee.id
            WHERE c.id = ? AND c.student_id = ?
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param("ii", $complaint_id, $student_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $complaint = $res->fetch_assoc() ?: null;
    $stmt->close();

    return $complaint;
}

/**
 * Count total, pending, seen, and completed complaints in a result list.
 *
 * @param array<int, array<string, mixed>> $complaints
 * @return array{total: int, pending: int, seen: int, completed: int}
 */
function summarize_student_complaint_counts(array $complaints): array
{
    return summarize_complaint_counts($complaints);
}
