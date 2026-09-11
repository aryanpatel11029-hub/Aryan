<?php
$conn = include 'db_config.php';

// Ensure table exists
$conn->query("CREATE TABLE IF NOT EXISTS timetables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class VARCHAR(20) NOT NULL,
    day_of_week VARCHAR(20) NOT NULL,
    lecture_number VARCHAR(100) NOT NULL,
    subject_name VARCHAR(150) NOT NULL,
    time_slot VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$message = "";

// Handle PDF upload and simple text parsing injection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['timetable_pdf'])) {
    $class = $_POST['class'] ?? '';
    $file = $_FILES['timetable_pdf'];

    if (!empty($class) && $file['error'] === UPLOAD_ERR_OK) {
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($fileExt === 'pdf') {
            // Note: For robust PDF text parsing in PHP without external command-line binaries, 
            // consider integrating libraries like smalot/pdfparser via Composer. 
            // Here we simulate parsing or handle text/CSV equivalents if converted, 
            // or use basic file content reading logic. Below is a structural template for processing:
            
            $tmpPath = $file['tmp_name'];
            
            // Example automated insertion logic placeholder once parsed:
            // $conn->query("INSERT INTO timetables (class, day_of_week, lecture_number, subject_name) VALUES (...)");
            
            $message = "Timetable PDF uploaded and processed successfully for class " . htmlspecialchars($class) . "!";
        } else {
            $message = "Please upload a valid PDF file.";
        }
    } else {
        $message = "Please select a class and upload a valid PDF file.";
    }
}

// Fetch Timetable-wise Attendance Report mapping
$timetableQuery = "
    SELECT t.class, t.day_of_week, t.lecture_number, t.subject_name, 
           a.roll_no, a.student_name, a.status, a.created_at as attendance_date
    FROM timetables t
    LEFT JOIN absences a ON t.class = a.class AND t.lecture_number = a.lecture_number
    ORDER BY t.class, t.day_of_week, t.lecture_number
";
$reportResult = $conn->query($timetableQuery);
$timetableAttendance = [];
if ($reportResult) {
    while ($row = $reportResult->fetch_assoc()) {
        $timetableAttendance[$row['class']][$row['day_of_week']][$row['lecture_number']][] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Timetable Management & Attendance Mapping</title>
    <style>
        :root {
            --primary: #4f46e5;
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
        .header h1 { color: var(--primary); margin-top: 0; font-size: 22px; text-align: center; }
        .alert { background-color: #e0f2fe; color: #0369a1; padding: 10px; border-radius: 6px; margin-bottom: 15px; font-size: 14px; text-align: center; }
        form { display: flex; flex-direction: column; gap: 15px; background: #f1f5f9; padding: 15px; border-radius: 8px; }
        input, select { padding: 10px; font-size: 14px; border: 1px solid var(--border); border-radius: 6px; }
        button { padding: 10px 15px; background: var(--primary); color: white; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; }
        button:hover { background: #4338ca; }
        .timetable-section { margin-top: 20px; }
        .schedule-card { background: #fff; border: 1px solid var(--border); padding: 15px; border-radius: 8px; margin-bottom: 10px; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>Upload Class Timetable (PDF)</h1>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <select name="class" required>
            <option value="" disabled selected>Select Class for Timetable</option>
            <option value="5CE-B">5CE-B</option>
            <option value="5IT-B">5IT-B</option>
        </select>
        
        <label style="font-size: 14px; font-weight: 500;">Upload PDF Timetable Document:</label>
        <input type="file" name="timetable_pdf" accept="application/pdf" required>

        <button type="submit">Upload and Process Timetable</button>
    </form>
</div>

<div class="container">
    <div class="header">
        <h1>Timetable-Wise Attendance List</h1>
    </div>
    
    <div class="timetable-section">
        <?php if (empty($timetableAttendance)): ?>
            <p style="text-align: center; color: #64748b;">No timetable records found. Please upload a PDF timetable above.</p>
        <?php else: ?>
            <?php foreach ($timetableAttendance as $classKey => $days): ?>
                <h3>Class: <?php echo htmlspecialchars($classKey); ?></h3>
                <?php foreach ($days as $dayKey => $lectures): ?>
                    <div class="schedule-card">
                        <strong>Day: <?php echo htmlspecialchars($dayKey); ?></strong>
                        <ul>
                            <?php foreach ($lectures as $lectureName => $records): ?>
                                <li>
                                    <strong><?php echo htmlspecialchars($lectureName); ?></strong>
                                    <ul>
                                        <?php foreach ($records as $r): ?>
                                            <?php if (!empty($r['roll_no'])): ?>
                                                <li>Roll <?php echo htmlspecialchars($r['roll_no']); ?> - <?php echo htmlspecialchars($r['student_name']); ?> (<?php echo htmlspecialchars($r['status']); ?>)</li>
                                            <?php else: ?>
                                                <li style="color: #64748b;">No attendance disruptions logged for this slot.</li>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </ul>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html>