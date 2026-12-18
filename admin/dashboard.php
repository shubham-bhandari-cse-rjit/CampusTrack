<?php
require_once "../db.php";
require_once "../includes/complaint_helpers.php";

ensure_session_started();
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit();
}

$admin_id = (int) $_SESSION["user_id"];
$csrf_token = get_csrf_token();
ensure_complaint_schema($conn);

$message = $_SESSION["admin_dash_message"] ?? "";
$message_type = $_SESSION["admin_dash_type"] ?? "";
unset($_SESSION["admin_dash_message"], $_SESSION["admin_dash_type"]);

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_complaint"])) {
    $complaint_id = (int) ($_POST["complaint_id"] ?? 0);
    $new_status = trim((string) ($_POST["status"] ?? ""));
    $remark_text = trim((string) ($_POST["remark"] ?? ""));

    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {
        $_SESSION["admin_dash_message"] = "Invalid security token. Please refresh and try again.";
        $_SESSION["admin_dash_type"] = "error";
    } elseif ($complaint_id > 0 && in_array($new_status, allowed_hod_statuses(), true)) {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare(
                "UPDATE complaints
                 SET status = ?, assigned_to = COALESCE(assigned_to, ?)
                 WHERE id = ?"
            );
            if (!$stmt) {
                throw new RuntimeException("Failed to prepare status update.");
            }
            $stmt->bind_param("sii", $new_status, $admin_id, $complaint_id);
            $stmt->execute();
            $stmt->close();

            if ($remark_text !== "") {
                $remark_stmt = $conn->prepare(
                    "INSERT INTO complaint_remarks (complaint_id, user_id, remark, status_snapshot)
                     VALUES (?, ?, ?, ?)"
                );
                if (!$remark_stmt) {
                    throw new RuntimeException("Failed to prepare remark insert.");
                }
                $remark_stmt->bind_param("iiss", $complaint_id, $admin_id, $remark_text, $new_status);
                $remark_stmt->execute();
                $remark_stmt->close();
            }

            $conn->commit();
            $_SESSION["admin_dash_message"] = "Complaint #$complaint_id updated to $new_status" . ($remark_text !== "" ? " with remark." : ".");
            $_SESSION["admin_dash_type"] = "success";
        } catch (Throwable $e) {
            $conn->rollback();
            $_SESSION["admin_dash_message"] = "Failed to update complaint.";
            $_SESSION["admin_dash_type"] = "error";
        }
    } else {
        $_SESSION["admin_dash_message"] = "Invalid complaint or status selected.";
        $_SESSION["admin_dash_type"] = "error";
    }

    header("Location: dashboard.php");
    exit();
}

$sql = "SELECT
            c.id,
            c.title,
            c.category,
            c.location,
            COALESCE(NULLIF(c.status, ''), 'Pending') AS status,
            c.created_at,
            d.department_name,
            u.full_name AS student_name,
            assignee.full_name AS assigned_to_name
        FROM complaints c
        INNER JOIN users u ON c.student_id = u.id
        LEFT JOIN departments d ON c.department_id = d.id
        LEFT JOIN users assignee ON c.assigned_to = assignee.id
        ORDER BY c.created_at DESC";

$result = $conn->query($sql);
$complaints = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $complaints[] = $row;
    }
    $result->free();
}
$counts = summarize_complaint_counts($complaints);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CampusTrack</title>
    <link rel="stylesheet" href="../hod/style.css">
</head>
<body>

<div class="container">

    <div class="header">
        <div>
            <h2>Admin Dashboard</h2>
            <p class="header-subtitle">Welcome, <?php echo htmlspecialchars($_SESSION["name"] ?? "Admin"); ?> &mdash; All campus &amp; department complaints</p>
        </div>
        <div class="header-actions">
            <a class="logout" href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Complaints</div>
            <div class="stat-value"><?php echo $counts["total"]; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Pending</div>
            <div class="stat-value"><?php echo $counts["pending"]; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Seen</div>
            <div class="stat-value"><?php echo $counts["seen"]; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Completed</div>
            <div class="stat-value"><?php echo $counts["completed"]; ?></div>
        </div>
    </div>

    <div class="card">
        <h3>Campus Complaints Queue</h3>

        <?php if ($message !== "") { ?>
            <div class="alert alert-<?php echo $message_type === "success" ? "success" : "error"; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php } ?>

        <?php if (count($complaints) > 0) { ?>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Student</th>
                    <th>Title</th>
                    <th>Department</th>
                    <th>Assigned To</th>
                    <th>Status</th>
                    <th>Update &amp; Remark</th>
                    <th>Date</th>
                </tr>
                <?php foreach ($complaints as $row) {
                    $cid = (int) $row["id"];
                    $status = normalize_complaint_status($row["status"] ?? "");
                ?>
                    <tr>
                        <td>#<?php echo $cid; ?></td>
                        <td><?php echo htmlspecialchars($row["student_name"]); ?></td>
                        <td><?php echo htmlspecialchars($row["title"]); ?></td>
                        <td><?php echo htmlspecialchars($row["department_name"] ?? $row["category"]); ?></td>
                        <td><?php echo htmlspecialchars($row["assigned_to_name"] ?? "Unassigned"); ?></td>
                        <td>
                            <span class="badge <?php echo status_badge_class($status); ?>">
                                <?php echo htmlspecialchars($status); ?>
                            </span>
                        </td>
                        <td>
                            <form class="status-form" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="complaint_id" value="<?php echo $cid; ?>">
                                <select name="status">
                                    <?php foreach (allowed_hod_statuses() as $allowed_status) { ?>
                                        <option value="<?php echo htmlspecialchars($allowed_status); ?>" <?php echo ($status === $allowed_status) ? "selected" : ""; ?>>
                                            <?php echo htmlspecialchars($allowed_status); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                                <input type="text" name="remark" placeholder="Optional remark" style="padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 5px; font-size: 13px; width: 150px;">
                                <button type="submit" name="update_complaint">Save</button>
                            </form>
                        </td>
                        <td><?php echo htmlspecialchars(format_display_datetime($row["created_at"] ?? null)); ?></td>
                    </tr>
                <?php } ?>
            </table>
        <?php } else { ?>
            <p class="empty">No complaints found.</p>
        <?php } ?>
    </div>

</div>

</body>
</html>
<?php
$conn->close();
?>
