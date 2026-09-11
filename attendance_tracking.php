<?php
// Include your existing database connection file
$conn = include 'db_config.php';

// Automatically create the absences table if it doesn't exist yet
$tableQuery = "CREATE TABLE IF NOT EXISTS absences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class VARCHAR(20) NOT NULL,
    lecture_number VARCHAR(100) NOT NULL,
    roll_no VARCHAR(20) NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    status VARCHAR(20) DEFAULT 'Absent',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($tableQuery);

// Safe check: Add 'status' column if migrating from an older table version
$columnsCheck = $conn->query("SHOW COLUMNS FROM absences LIKE 'status'");
if ($columnsCheck->num_rows == 0) {
    $conn->query("ALTER TABLE absences ADD COLUMN status VARCHAR(20) DEFAULT 'Absent'");
}

// Handle Form Actions (Add / Delete / Clear)
$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $class = isset($_POST['class']) ? $_POST['class'] : '';
            $lectures = isset($_POST['lectures']) ? $_POST['lectures'] : [];
            $raw_roll_nos = isset($_POST['roll_nos']) ? trim($_POST['roll_nos']) : '';
            $status = isset($_POST['status']) ? $_POST['status'] : 'Absent';
            
            // Capture the selected date from the form input, fallback to today if empty
            $attendance_date = isset($_POST['attendance_date']) && !empty($_POST['attendance_date']) ? $_POST['attendance_date'] : date('Y-m-d');

            if (!empty($class) && !empty($lectures) && !empty($raw_roll_nos)) {
                $lecture_number = implode(', ', $lectures);

                // Split input by commas, spaces, or newlines to support multiple roll numbers
                $roll_array = preg_split('/[\s,]+/', $raw_roll_nos);
                $roll_array = array_filter(array_unique($roll_array)); // Remove duplicates and empty values

                $added_count = 0;
                $not_found = [];
                $already_marked = [];

                foreach ($roll_array as $roll_no) {
                    $roll_no = trim($roll_no);
                    if (empty($roll_no)) continue;

                    // Fetch student name from permanent database table
                    $stmt = $conn->prepare("SELECT name FROM students WHERE class = ? AND roll_no = ?");
                    $stmt->bind_param("ss", $class, $roll_no);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($row = $result->fetch_assoc()) {
                        $student_name = $row['name'];
                        $stmt->close();

                        // IF STATUS IS PRESENT: Remove any existing Absent entry for this student, class, lecture on the chosen date
                        if ($status === 'Present') {
                            $clearAbsentStmt = $conn->prepare("DELETE FROM absences WHERE class = ? AND lecture_number = ? AND roll_no = ? AND status = 'Absent' AND DATE(created_at) = ?");
                            $clearAbsentStmt->bind_param("ssss", $class, $lecture_number, $roll_no, $attendance_date);
                            $clearAbsentStmt->execute();
                            $clearAbsentStmt->close();
                        }

                        // Check if already marked on the selected date for these lectures with same status
                        $checkStmt = $conn->prepare("SELECT id FROM absences WHERE class = ? AND lecture_number = ? AND roll_no = ? AND status = ? AND DATE(created_at) = ?");
                        $checkStmt->bind_param("sssss", $class, $lecture_number, $roll_no, $status, $attendance_date);
                        $checkStmt->execute();
                        $checkResult = $checkStmt->get_result();

                        if ($checkResult->num_rows > 0) {
                            $already_marked[] = $roll_no;
                        } else {
                            $insertStmt = $conn->prepare("INSERT INTO absences (class, lecture_number, roll_no, student_name, status, created_at) VALUES (?, ?, ?, ?, ?, ?)");
                            $full_datetime = $attendance_date . ' ' . date('H:i:s');
                            $insertStmt->bind_param("ssssss", $class, $lecture_number, $roll_no, $student_name, $status, $full_datetime);
                            $insertStmt->execute();
                            $insertStmt->close();
                            $added_count++;
                        }
                        $checkStmt->close();
                    } else {
                        $not_found[] = $roll_no;
                        $stmt->close();
                    }
                }

                // Build feedback message
                $msg_parts = [];
                if ($added_count > 0) {
                    $msg_parts[] = "$added_count student(s) marked as $status for $attendance_date successfully.";
                }
                if (!empty($not_found)) {
                    $msg_parts[] = "Not found in class: " . implode(', ', $not_found);
                }
                if (!empty($already_marked)) {
                    $msg_parts[] = "Already marked as $status on $attendance_date: " . implode(', ', $already_marked);
                }
                $message = implode(' | ', $msg_parts);

                if ($added_count > 0 && empty($not_found) && empty($already_marked)) {
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit;
                }
            } else {
                $message = "Please select a class, status, date, at least one lecture, and enter roll number(s).";
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = intval($_POST['id']);
            $delStmt = $conn->prepare("DELETE FROM absences WHERE id = ?");
            $delStmt->bind_param("i", $id);
            $delStmt->execute();
            $delStmt->close();
            
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } elseif ($_POST['action'] === 'clear') {
            // FIXED: Explicitly run the delete query to clear all records from the database table
            $conn->query("DELETE FROM absences");
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
    }
}

// Fetch all recorded entries safely
$result = $conn->query("SELECT * FROM absences ORDER BY created_at DESC");
$recordList = [];
while ($row = $result->fetch_assoc()) {
    $recordList[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Tracker - Present & Absent System</title>
    <style>
        :root {
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --danger: #ef4444;
            --danger-hover: #dc2626;
            --success: #10b981;
            --success-hover: #059669;
            --bg: #f8fafc;
            --card-bg: #ffffff;
            --text: #1e293b;
            --border: #cbd5e1;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg);
            color: var(--text);
            margin: 0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }

        .container {
            width: 100%;
            max-width: 850px;
            background: var(--card-bg);
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
        }

        .header {
            text-align: center;
            margin-bottom: 25px;
        }

        .header h1 {
            margin: 0 0 5px 0;
            font-size: 24px;
            color: var(--primary);
        }

        .header p {
            margin: 0;
            color: #64748b;
            font-size: 14px;
        }

        .input-section {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 20px;
            background: #f1f5f9;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid var(--border);
        }

        .form-row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        select, input[type="text"], input[type="date"] {
            padding: 12px 14px;
            font-size: 15px;
            border: 1px solid var(--border);
            border-radius: 8px;
            outline: none;
            background: white;
            flex: 1;
            min-width: 150px;
        }

        .lectures-box {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
            background: white;
            padding: 10px 14px;
            border: 1px solid var(--border);
            border-radius: 8px;
        }

        .lectures-box label {
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        button {
            padding: 12px 20px;
            font-size: 15px;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
            width: 100%;
        }

        .btn-primary:hover {
            background-color: var(--primary-hover);
        }

        .alert {
            background-color: #fee2e2;
            color: #991b1b;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
            text-align: center;
        }

        .actions-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .actions-bar h3 {
            margin: 0;
            font-size: 18px;
        }

        .btn-secondary {
            background-color: var(--success);
            color: white;
            font-size: 14px;
            padding: 8px 14px;
        }

        .btn-secondary:hover {
            background-color: var(--success-hover);
        }

        .table-container {
            max-height: 320px;
            overflow-y: auto;
            border: 1px solid var(--border);
            border-radius: 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th, td {
            padding: 12px 14px;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
        }

        th {
            background-color: #f1f5f9;
            color: #475569;
            font-weight: 600;
            position: sticky;
            top: 0;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .badge-absent {
            background: #fee2e2;
            color: #991b1b;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }

        .badge-present {
            background: #d1fae5;
            color: #065f46;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }

        .delete-btn {
            background-color: var(--danger);
            color: white;
            padding: 5px 10px;
            font-size: 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
        }

        .delete-btn:hover {
            background-color: var(--danger-hover);
        }

        .empty-state {
            text-align: center;
            color: #94a3b8;
            padding: 20px;
        }

        .footer-stats {
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            color: #64748b;
        }

        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .report-box {
            font-family: monospace;
            background: #1e293b;
            color: #e2e8f0;
            padding: 20px;
            border-radius: 8px;
            white-space: pre-wrap;
            line-height: 1.5;
            font-size: 14px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>Attendance Tracker (Present & Absent)</h1>
        <p><?php echo date('l, F j, Y'); ?></p>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <!-- Input Form with Date Selection & Status Options -->
    <form method="POST" class="input-section">
        <input type="hidden" name="action" value="add">
        
        <div class="form-row">
            <select name="class" required>
                <option value="" disabled selected>Select Class</option>
                <option value="5CE-B">5CE-B</option>
                <option value="5IT-B">5IT-B</option>
            </select>

            <select name="status" required>
                <option value="Absent" selected>Absent</option>
                <option value="Present">Present</option>
            </select>

            <!-- Date Selection Input -->
            <input type="date" name="attendance_date" value="<?php echo date('Y-m-d'); ?>" required>

            <input type="text" name="roll_nos" placeholder="Enter Roll Nos (e.g. 12, 15, 20)..." required autocomplete="off" autofocus style="flex: 2;">
        </div>

        <div class="lectures-box">
            <strong>Select Lectures:</strong>
            <label><input type="checkbox" name="lectures[]" value="Lecture 1 & 2"> Lecture 1 & 2</label>
            <label><input type="checkbox" name="lectures[]" value="Lecture 3 & 4"> Lecture 3 & 4</label>
            <label><input type="checkbox" name="lectures[]" value="Lecture 5 & 6"> Lecture 5 & 6</label>
        </div>

        <button type="submit" class="btn-primary">Submit Attendance</button>
    </form>

    <!-- List Header & Share Option -->
    <div class="actions-bar">
        <h3>Recorded Attendance</h3>
        <button type="button" class="btn-secondary" onclick="copyAttendanceList()">Copy List for WhatsApp</button>
    </div>

    <!-- Table View -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th style="width: 40px;">#</th>
                    <th style="width: 80px;">Class</th>
                    <th style="width: 90px;">Status</th>
                    <th style="width: 100px;">Date</th>
                    <th style="width: 130px;">Lectures</th>
                    <th style="width: 60px;">Roll</th>
                    <th>Student Name</th>
                    <th style="text-align: right; width: 80px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recordList)): ?>
                    <tr><td colspan="8" class="empty-state">No attendance records recorded yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($recordList as $index => $row): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><span style="background: #e2e8f0; padding: 2px 6px; border-radius: 4px; font-size: 11px; font-weight: bold;"><?php echo htmlspecialchars($row['class']); ?></span></td>
                            <td>
                                <?php if (isset($row['status']) && $row['status'] === 'Present'): ?>
                                    <span class="badge-present">Present</span>
                                <?php else: ?>
                                    <span class="badge-absent">Absent</span>
                                <?php endif; ?>
                            </td>
                            <td><span style="font-size: 12px; color: #64748b;"><?php echo date('Y-m-d', strtotime($row['created_at'])); ?></span></td>
                            <td><span style="color: #4f46e5; font-weight: 600; font-size: 13px;"><?php echo htmlspecialchars($row['lecture_number']); ?></span></td>
                            <td><strong><?php echo htmlspecialchars($row['roll_no']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                            <td style="text-align: right;">
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" class="delete-btn">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Stats Footer -->
    <div class="footer-stats">
        <span>Total Records: <?php echo count($recordList); ?></span>
        <?php if (!empty($recordList)): ?>
            <!-- Clear All Form Action -->
            <form method="POST" onsubmit="return confirm('Are you sure you want to clear all records from the database?');" style="display:inline;">
                <input type="hidden" name="action" value="clear">
                <button type="submit" style="background:none; border:none; color: var(--danger); cursor:pointer; padding:0; font-size:14px;">Clear All</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Formatted Output Text Report Section with Only Absent Information -->
<div class="container">
    <div class="report-header">
        <div>
            <h2>Attendance Report View</h2>
            <p style="color: #64748b; font-size: 14px; margin: 0;">Summary showing counts and lists for absent students only:</p>
        </div>
        <button type="button" class="btn-secondary" onclick="copyReportText()">Copy Report</button>
    </div>

    <div class="report-box" id="reportContent"><?php
        $reportQuery = $conn->query("SELECT *, DATE(created_at) as att_date FROM absences WHERE status = 'Absent' OR status IS NULL ORDER BY att_date DESC, lecture_number, class, CAST(roll_no AS UNSIGNED) ASC");
        $reportData = [];
        if ($reportQuery) {
            while ($row = $reportQuery->fetch_assoc()) {
                $dateKey = $row['att_date'];
                $reportData[$dateKey][$row['lecture_number']][$row['class']][] = $row;
            }
        }

        if (empty($reportData)) {
            echo "No absent records to format yet.";
        } else {
            foreach ($reportData as $date => $lectures) {
                echo "📅 Date: " . htmlspecialchars($date) . "\n";
                foreach ($lectures as $lecture => $classes) {
                    echo "  === " . htmlspecialchars($lecture) . " ===\n";
                    foreach ($classes as $class => $students) {
                        echo "  Class: " . htmlspecialchars($class) . "\n";
                        foreach ($students as $s) {
                            echo "      - Roll " . $s['roll_no'] . ": " . $s['student_name'] . "\n";
                        }
                        echo "\n";
                    }
                }
            }
        }
    ?></div>
</div>

<script>
    function copyAttendanceList() {
        const records = [
            <?php foreach ($recordList as $row): ?>
                "<?php echo date('Y-m-d', strtotime($row['created_at'])) . ' | ' . $row['class'] . ' | ' . (isset($row['status']) ? $row['status'] : 'Absent') . ' | ' . $row['lecture_number'] . ' | Roll ' . $row['roll_no'] . ': ' . htmlspecialchars($row['student_name']); ?>",
            <?php endforeach; ?>
        ];

        if (records.length === 0) {
            alert('The list is empty. Nothing to copy.');
            return;
        }

        let text = `📋 Attendance List Report\n\n`;
        text += records.join('\n');

        navigator.clipboard.writeText(text).then(() => {
            alert('Attendance list copied to clipboard!');
        }).catch(err => {
            alert('Failed to copy text.');
        });
    }

    function copyReportText() {
        const reportText = document.getElementById('reportContent').innerText;
        if (!reportText || reportText.trim() === "No absent records to format yet.") {
            alert('There is no formatted report text to copy.');
            return;
        }

        navigator.clipboard.writeText(reportText).then(() => {
            alert('Formatted absent report copied to clipboard successfully!');
        }).catch(err => {
            alert('Failed to copy text.');
        });
    }
</script>

</body>
</html>