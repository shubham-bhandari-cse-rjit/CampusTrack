<?php
require_once "../db.php";
require_once "student_helpers.php";

$student_id = require_student_auth();
ensure_complaint_schema($conn);

$complaint_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$is_detail_view = ($complaint_id !== false && $complaint_id !== null && $complaint_id > 0);

$complaint = null;
$remarks = [];
$complaints = [];
$filtered_complaints = [];
$counts = ["total" => 0, "pending" => 0, "seen" => 0, "completed" => 0];
$active_filter = "all";

if ($is_detail_view) {
    $complaint = fetch_student_complaint_by_id($conn, $complaint_id, $student_id);
    if ($complaint !== null) {
        $remarks = fetch_complaint_remarks($conn, $complaint_id);
    }
} else {
    $complaints = fetch_student_complaints($conn, $student_id);
    $counts = summarize_student_complaint_counts($complaints);

    $requested_filter = strtolower(trim((string) ($_GET["status"] ?? "all")));
    if (in_array($requested_filter, ["all", "pending", "seen", "completed"], true)) {
        $active_filter = $requested_filter;
    }

    foreach ($complaints as $row) {
        $status_key = strtolower(normalize_complaint_status($row["status"] ?? ""));
        $bucket = match ($status_key) {
            "seen", "in progress" => "seen",
            "completed", "resolved" => "completed",
            default => "pending",
        };
        if ($active_filter === "all" || $active_filter === $bucket) {
            $filtered_complaints[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_detail_view ? "Complaint Details | " : "My Complaints | "; ?>CampusTrack</title>
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>

    <div class="sidebar">
        <h2>CampusTrack</h2>

        <a href="dashboard.php">Dashboard</a>
        <a href="submit_complaint.php">Submit Complaint</a>
        <a href="my_complaints.php" class="active">My Complaints</a>

        <a href="../logout.php" class="logout">Logout</a>
    </div>

    <div class="main-content">

        <div class="topbar">
            <h2><?php echo $is_detail_view ? "Complaint Status &amp; Details" : "My Complaints"; ?></h2>
            <span>Student</span>
        </div>

        <?php if ($is_detail_view) { ?>

            <?php if ($complaint === null) { ?>
                <div class="panel">
                    <div class="panel-header">
                        <h3>Complaint Not Found</h3>
                        <a class="btn-secondary" href="my_complaints.php">&larr; Back to My Complaints</a>
                    </div>
                    <p class="empty">This complaint does not exist or does not belong to your account.</p>
                </div>
            <?php } else {
                $status = normalize_complaint_status($complaint["status"] ?? "");
                $badge_class = status_badge_class($status);
                $seen_label = student_seen_label($status);
                $status_lower = strtolower($status);
                $is_seen_or_more = in_array($status_lower, ["seen", "in progress", "completed", "resolved"], true);
                $is_completed = in_array($status_lower, ["completed", "resolved"], true);
                $photo_url = resolve_complaint_photo_url($complaint["photo"] ?? null);
                $assigned_display = !empty($complaint["assigned_to_name"])
                    ? (($complaint["assigned_to_type"] ?? "") === "hod" ? "HOD: " : "") . $complaint["assigned_to_name"]
                    : ($complaint["department_name"] ?? "Department Queue");
            ?>
                <div class="panel">
                    <div class="panel-header">
                        <div>
                            <div class="meta-label">Complaint #<?php echo (int) $complaint["id"]; ?></div>
                            <h3><?php echo htmlspecialchars($complaint["title"]); ?></h3>
                        </div>
                        <div>
                            <span class="badge <?php echo $badge_class; ?>">
                                <?php echo htmlspecialchars($status); ?>
                            </span>
                            <a class="btn-secondary" style="margin-left: 8px;" href="my_complaints.php">&larr; All Complaints</a>
                        </div>
                    </div>

                    <p class="panel-subtitle"><?php echo htmlspecialchars($seen_label); ?></p>

                    <div class="tracker-steps">
                        <div class="tracker-step done">
                            <strong>1. Pending</strong>
                            <span>Submitted and routed for review</span>
                        </div>
                        <div class="tracker-step <?php echo $is_seen_or_more ? "done" : ""; ?>">
                            <strong>2. Seen</strong>
                            <span><?php echo $is_seen_or_more ? "HOD has seen this complaint" : "Waiting for HOD to review"; ?></span>
                        </div>
                        <div class="tracker-step <?php echo $is_completed ? "completed" : ""; ?>">
                            <strong>3. Completed</strong>
                            <span><?php echo $is_completed ? "Marked completed by HOD" : "Not completed yet"; ?></span>
                        </div>
                    </div>

                    <div class="meta-grid">
                        <div class="meta-item">
                            <div class="meta-label">Category</div>
                            <div class="meta-value"><?php echo htmlspecialchars($complaint["category"]); ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Assigned To</div>
                            <div class="meta-value"><?php echo htmlspecialchars($assigned_display); ?></div>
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
                            <p class="empty">Attached image file is unavailable.</p>
                        <?php } ?>
                    <?php } ?>
                </div>

                <div class="panel">
                    <div class="panel-header">
                        <h3>HOD Remarks (<?php echo count($remarks); ?>)</h3>
                    </div>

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
                        <p class="empty">No remarks from the HOD yet.</p>
                    <?php } ?>
                </div>
            <?php } ?>

        <?php } else { ?>

            <div class="panel">
                <div class="panel-header">
                    <div>
                        <h3>Submitted Complaints</h3>
                        <p class="panel-subtitle">See whether your HOD has reviewed or completed each complaint</p>
                    </div>
                    <div class="filter-tabs">
                        <a class="filter-tab <?php echo $active_filter === "all" ? "active" : ""; ?>" href="my_complaints.php">
                            All (<?php echo $counts["total"]; ?>)
                        </a>
                        <a class="filter-tab <?php echo $active_filter === "pending" ? "active" : ""; ?>" href="my_complaints.php?status=pending">
                            Pending (<?php echo $counts["pending"]; ?>)
                        </a>
                        <a class="filter-tab <?php echo $active_filter === "seen" ? "active" : ""; ?>" href="my_complaints.php?status=seen">
                            Seen (<?php echo $counts["seen"]; ?>)
                        </a>
                        <a class="filter-tab <?php echo $active_filter === "completed" ? "active" : ""; ?>" href="my_complaints.php?status=completed">
                            Completed (<?php echo $counts["completed"]; ?>)
                        </a>
                    </div>
                </div>

                <?php if (count($filtered_complaints) > 0) { ?>
                    <table>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Latest Remark</th>
                            <th>Date</th>
                            <th>Details</th>
                        </tr>

                        <?php foreach ($filtered_complaints as $row) {
                            $cid = (int) $row["id"];
                            $status = normalize_complaint_status($row["status"] ?? "");
                            $badge_class = status_badge_class($status);
                            $seen_label = student_seen_label($status);
                            $latest_remark = trim((string) ($row["latest_remark"] ?? ""));
                            $remark_count = (int) ($row["remark_count"] ?? 0);
                            $detail_url = "my_complaints.php?id=" . $cid;
                        ?>
                            <tr>
                                <td>#<?php echo $cid; ?></td>
                                <td>
                                    <a class="complaint-link" href="<?php echo htmlspecialchars($detail_url); ?>">
                                        <?php echo htmlspecialchars($row["title"]); ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($row["category"]); ?></td>
                                <td><?php echo htmlspecialchars($row["location"]); ?></td>
                                <td>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo htmlspecialchars($status); ?>
                                    </span>
                                    <span class="seen-note"><?php echo htmlspecialchars($seen_label); ?></span>
                                </td>
                                <td>
                                    <?php if ($latest_remark !== "") {
                                        $snippet = truncate_text($latest_remark, 70);
                                    ?>
                                        <div class="remark-snippet">
                                            <?php echo htmlspecialchars($snippet); ?>
                                            <span class="remark-meta-small">
                                                <?php echo $remark_count . ($remark_count === 1 ? " remark" : " remarks"); ?>
                                            </span>
                                        </div>
                                    <?php } else { ?>
                                        <span class="seen-note">No remarks yet</span>
                                    <?php } ?>
                                </td>
                                <td><?php echo htmlspecialchars(format_display_datetime($row["created_at"] ?? null)); ?></td>
                                <td>
                                    <a class="btn-secondary" href="<?php echo htmlspecialchars($detail_url); ?>">View</a>
                                </td>
                            </tr>
                        <?php } ?>
                    </table>
                <?php } else { ?>
                    <p class="empty">No complaints found for this filter.</p>
                <?php } ?>
            </div>

        <?php } ?>

    </div>

</body>
</html>
<?php
$conn->close();
?>
