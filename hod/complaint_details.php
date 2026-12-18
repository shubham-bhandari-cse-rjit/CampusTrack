<?php
require_once "../db.php";
require_once "complaint_helpers.php";

$hod_id = require_hod_auth();
$csrf_token = get_csrf_token();
ensure_hod_complaint_schema($conn);

$complaint_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$complaint_id || $complaint_id <= 0) {
    $complaint_id = filter_input(INPUT_POST, "complaint_id", FILTER_VALIDATE_INT) ?: 0;
}

$flash_message = $_SESSION["hod_flash_message"] ?? "";
$flash_type = $_SESSION["hod_flash_type"] ?? "";
unset($_SESSION["hod_flash_message"], $_SESSION["hod_flash_type"]);

$complaint = null;
if ($complaint_id > 0) {
    $detail_sql = "SELECT
                       c.id,
                       c.title,
                       c.category,
                       c.description,
                       c.location,
                       c.photo,
                       COALESCE(NULLIF(c.status, ''), 'Pending') AS status,
                       c.created_at,
                       d.department_name,
                       u.full_name AS student_name,
                       u.email AS student_email,
                       u.enrollment_number,
                       u.semester,
                       COALESCE(b.branch_code, u.branch) AS branch_code,
                       b.branch_name
                   FROM complaints c
                   INNER JOIN users u ON c.student_id = u.id
                   LEFT JOIN departments d ON c.department_id = d.id
                   LEFT JOIN branches b ON u.branch_id = b.id
                   WHERE c.id = ? AND c.assigned_to = ?
                   LIMIT 1";

    $detail_stmt = $conn->prepare($detail_sql);
    if ($detail_stmt) {
        $detail_stmt->bind_param("ii", $complaint_id, $hod_id);
        $detail_stmt->execute();
        $detail_res = $detail_stmt->get_result();
        $complaint = $detail_res->fetch_assoc() ?: null;
        $detail_stmt->close();
    }
}

// Handle status update & remark submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && $complaint !== null) {
    $submitted_token = $_POST["csrf_token"] ?? "";
    $new_status = trim((string) ($_POST["status"] ?? ""));
    $remark_text = trim((string) ($_POST["remark"] ?? ""));
    $current_status = normalize_hod_status($complaint["status"] ?? "");

    if (!verify_csrf_token($submitted_token)) {
        $_SESSION["hod_flash_message"] = "Invalid security token. Please try again.";
        $_SESSION["hod_flash_type"] = "error";
    } elseif (!in_array($new_status, allowed_hod_statuses(), true)) {
        $_SESSION["hod_flash_message"] = "Please select a valid status (Pending, Seen, or Completed).";
        $_SESSION["hod_flash_type"] = "error";
    } elseif ($remark_text === "" && $new_status === $current_status) {
        $_SESSION["hod_flash_message"] = "Please add a remark or choose a new status to save.";
        $_SESSION["hod_flash_type"] = "error";
    } else {
        $status_changed = ($new_status !== $current_status);
        $has_remark = ($remark_text !== "");

        $conn->begin_transaction();
        try {
            if ($status_changed && !update_hod_complaint_status($conn, $complaint_id, $hod_id, $new_status)) {
                throw new RuntimeException("Unable to update complaint status.");
            }

            if ($has_remark) {
                $remark_stmt = $conn->prepare(
                    "INSERT INTO complaint_remarks (complaint_id, user_id, remark, status_snapshot)
                     VALUES (?, ?, ?, ?)"
                );
                if (!$remark_stmt) {
                    throw new RuntimeException("Unable to prepare remark query.");
                }
                $remark_stmt->bind_param("iiss", $complaint_id, $hod_id, $remark_text, $new_status);
                if (!$remark_stmt->execute()) {
                    $remark_stmt->close();
                    throw new RuntimeException("Unable to save remark.");
                }
                $remark_stmt->close();
            }

            $conn->commit();

            if ($status_changed && $has_remark) {
                $_SESSION["hod_flash_message"] = "Status updated to $new_status and remark added.";
            } elseif ($status_changed) {
                $_SESSION["hod_flash_message"] = "Complaint status updated to $new_status.";
            } else {
                $_SESSION["hod_flash_message"] = "Remark added successfully.";
            }
            $_SESSION["hod_flash_type"] = "success";
        } catch (Throwable $e) {
            $conn->rollback();
            $_SESSION["hod_flash_message"] = "Could not save update. Please try again.";
            $_SESSION["hod_flash_type"] = "error";
        }
    }

    header("Location: complaint_details.php?id=" . $complaint_id);
    exit();
}

$remarks = $complaint !== null ? fetch_complaint_remarks($conn, $complaint_id) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $complaint ? "Complaint #" . (int) $complaint["id"] . " - " : ""; ?>HOD Complaint Details - CampusTrack</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">

    <div class="header">
        <div>
            <h2>Complaint Details</h2>
            <p class="header-subtitle">Review complaint information, post remarks, and update status</p>
        </div>
        <div class="header-actions">
            <a class="btn btn-outline-light" href="dashboard.php">&larr; Back to Dashboard</a>
            <a class="logout" href="../logout.php">Logout</a>
        </div>
    </div>

    <?php if ($flash_message !== "") { ?>
        <div class="card" style="padding: 0; background: transparent; box-shadow: none;">
            <div class="alert alert-<?php echo $flash_type === "success" ? "success" : "error"; ?>" style="margin-bottom: 0;">
                <?php echo htmlspecialchars($flash_message); ?>
            </div>
        </div>
    <?php } ?>

    <?php if ($complaint === null) { ?>
        <div class="card">
            <h3>Complaint Not Found</h3>
            <p class="empty">The requested complaint does not exist or is not assigned to your account.</p>
            <a class="btn btn-primary" href="dashboard.php">Return to HOD Dashboard</a>
        </div>
    <?php } else {
        $status = normalize_hod_status($complaint["status"] ?? "");
        $badge_class = status_badge_class($status);
        $photo_url = resolve_complaint_photo_url($complaint["photo"] ?? null);
        $branch_display = trim((string) ($complaint["branch_code"] ?? ""));
        if (!empty($complaint["branch_name"])) {
            $branch_display = $branch_display !== ""
                ? $branch_display . " (" . $complaint["branch_name"] . ")"
                : $complaint["branch_name"];
        }
    ?>
        <div class="detail-layout">
            <div>
                <div class="card">
                    <div class="detail-header-row">
                        <div>
                            <div class="meta-label">Complaint #<?php echo (int) $complaint["id"]; ?></div>
                            <h3 class="detail-title"><?php echo htmlspecialchars($complaint["title"]); ?></h3>
                        </div>
                        <span class="badge <?php echo $badge_class; ?>">
                            <?php echo htmlspecialchars($status); ?>
                        </span>
                    </div>

                    <div class="meta-grid">
                        <div class="meta-item">
                            <div class="meta-label">Category</div>
                            <div class="meta-value"><?php echo htmlspecialchars($complaint["category"]); ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Department</div>
                            <div class="meta-value"><?php echo htmlspecialchars($complaint["department_name"] ?? "Academic"); ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Location / Room</div>
                            <div class="meta-value"><?php echo htmlspecialchars($complaint["location"]); ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Submitted On</div>
                            <div class="meta-value"><?php echo htmlspecialchars(format_display_datetime($complaint["created_at"] ?? null)); ?></div>
                        </div>
                    </div>

                    <div class="section-label">Complaint Description</div>
                    <div class="description-box">
                        <?php echo nl2br(htmlspecialchars($complaint["description"])); ?>
                    </div>

                    <?php if (!empty($complaint["photo"])) { ?>
                        <div class="section-label">Attached Evidence</div>
                        <?php if ($photo_url !== null) { ?>
                            <div class="photo-preview">
                                <img src="<?php echo htmlspecialchars($photo_url); ?>" alt="Complaint attachment">
                                <a class="photo-link" href="<?php echo htmlspecialchars($photo_url); ?>" target="_blank" rel="noopener noreferrer">Open full image</a>
                            </div>
                        <?php } else { ?>
                            <p class="empty">An attachment was recorded for this complaint, but the image file is unavailable.</p>
                        <?php } ?>
                    <?php } ?>
                </div>

                <div class="card">
                    <h3>Remarks History (<?php echo count($remarks); ?>)</h3>

                    <?php if (count($remarks) > 0) { ?>
                        <div class="remarks-list">
                            <?php foreach ($remarks as $remark_item) {
                                $snapshot = trim((string) ($remark_item["status_snapshot"] ?? ""));
                            ?>
                                <div class="remark-item">
                                    <div class="remark-item-header">
                                        <span class="remark-author"><?php echo htmlspecialchars($remark_item["author_name"]); ?></span>
                                        <div class="remark-meta">
                                            <?php if ($snapshot !== "") { ?>
                                                <span class="badge <?php echo status_badge_class($snapshot); ?>">
                                                    <?php echo htmlspecialchars($snapshot); ?>
                                                </span>
                                            <?php } ?>
                                            <span><?php echo htmlspecialchars(format_display_datetime($remark_item["created_at"] ?? null)); ?></span>
                                        </div>
                                    </div>
                                    <div class="remark-body">
                                        <?php echo nl2br(htmlspecialchars($remark_item["remark"])); ?>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    <?php } else { ?>
                        <p class="empty">No remarks have been added yet.</p>
                    <?php } ?>
                </div>
            </div>

            <div>
                <div class="card">
                    <h3>Student Information</h3>
                    <div class="meta-grid" style="grid-template-columns: 1fr; margin-bottom: 0;">
                        <div class="meta-item">
                            <div class="meta-label">Student Name</div>
                            <div class="meta-value"><?php echo htmlspecialchars($complaint["student_name"]); ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Enrollment Number</div>
                            <div class="meta-value"><?php echo htmlspecialchars($complaint["enrollment_number"] ?? "N/A"); ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Branch</div>
                            <div class="meta-value"><?php echo htmlspecialchars($branch_display !== "" ? $branch_display : "N/A"); ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Semester</div>
                            <div class="meta-value"><?php echo htmlspecialchars($complaint["semester"] ?? "N/A"); ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Email</div>
                            <div class="meta-value"><?php echo htmlspecialchars($complaint["student_email"]); ?></div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <h3>Update Status &amp; Add Remark</h3>
                    <form method="POST" action="complaint_details.php?id=<?php echo (int) $complaint["id"]; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        <input type="hidden" name="complaint_id" value="<?php echo (int) $complaint["id"]; ?>">

                        <div class="form-group">
                            <label for="status">Complaint Status</label>
                            <select name="status" id="status" required>
                                <?php foreach (allowed_hod_statuses() as $allowed_status) { ?>
                                    <option value="<?php echo htmlspecialchars($allowed_status); ?>" <?php echo ($status === $allowed_status) ? "selected" : ""; ?>>
                                        <?php echo htmlspecialchars($allowed_status); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="remark">Add Remark</label>
                            <textarea name="remark" id="remark" placeholder="Write inspection notes, instructions, or resolution remarks..."></textarea>
                            <div class="form-hint">You can update the status, add a remark, or do both together.</div>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 11px 14px; font-size: 14px;">
                            Save Status &amp; Remark
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php } ?>

</div>

</body>
</html>
<?php
$conn->close();
?>
