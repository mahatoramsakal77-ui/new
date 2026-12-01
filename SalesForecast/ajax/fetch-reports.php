<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

header("Content-Type: application/json; charset=UTF-8");

$search = trim((string)($_GET['search'] ?? ''));
$search = substr($search, 0, 100);

if (!preg_match('/^[A-Za-z0-9 ._\-]*$/', $search)) {
    $search = '';
}

$sql = "
    SELECT r.report_id, r.report_name, r.report_type, r.created_at,
           u.full_name
    FROM reports r
    LEFT JOIN users u ON r.generated_by = u.user_id
";

$conditions = [];
if ($search !== '') {
    $safeSearch = mysqli_real_escape_string($conn, $search);
    $conditions[] = "(r.report_name LIKE '%$safeSearch%' OR r.report_type LIKE '%$safeSearch%' OR u.full_name LIKE '%$safeSearch%')";
}
if (isStaff()) $conditions[] = "r.generated_by=" . (int)currentUserId();
if ($conditions) $sql .= " WHERE " . implode(" AND ", $conditions);
$sql .= " ORDER BY r.report_id DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo json_encode([
        "table" => "<tr><td colspan='5' style='text-align:center;padding:24px;'>Unable to load report history. Please try again.</td></tr>",
        "error" => true
    ]);
    exit;
}

$output = "";

if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $reportId = (int)$row['report_id'];
        $reportName = htmlspecialchars($row['report_name'] ?? 'Untitled Report', ENT_QUOTES, 'UTF-8');
        $reportType = htmlspecialchars($row['report_type'] ?? 'Report', ENT_QUOTES, 'UTF-8');
        $generatedBy = htmlspecialchars($row['full_name'] ?? 'Admin User', ENT_QUOTES, 'UTF-8');
        $createdAt = $row['created_at'] ?? '';
        $generatedOn = $createdAt ? date("d M, Y h:i A", strtotime($createdAt)) : 'N/A';

        $output .= "
        <tr>
            <td>{$reportName}</td>
            <td><span class='report-type-tag'>{$reportType}</span></td>
            <td>{$generatedOn}</td>
            <td>{$generatedBy}</td>
            <td>
                <a href='../ajax/download-report.php?id={$reportId}' class='download-btn' title='Download Report' aria-label='Download Report'>
                    <i class='bi bi-download'></i>
                </a>
                <button type='button' class='delete-report-btn' data-report-id='{$reportId}' title='Delete Report' aria-label='Delete Report'>
                    <i class='bi bi-trash'></i>
                </button>
            </td>
        </tr>";
    }
} else {
    $message = $search !== '' ? "No matching reports found." : "No reports generated yet.";
    $message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    $output = "<tr><td colspan='5' style='text-align:center;padding:24px;'>{$message}</td></tr>";
}

echo json_encode(["table" => $output, "error" => false]);

?>
