<?php
// Include your existing database connection file
$conn = include 'db_config.php';

// Fetch quick summary statistics from the database
$totalAbsencesQuery = $conn->query("SELECT COUNT(*) as count FROM absences WHERE status = 'Absent' OR status IS NULL");
$totalAbsences = $totalAbsencesQuery ? $totalAbsencesQuery->fetch_assoc()['count'] : 0;

$totalPresentQuery = $conn->query("SELECT COUNT(*) as count FROM absences WHERE status = 'Present'");
$totalPresent = $totalPresentQuery ? $totalPresentQuery->fetch_assoc()['count'] : 0;

$totalStudentsQuery = $conn->query("SELECT COUNT(*) as count FROM students");
$totalStudents = $totalStudentsQuery ? $totalStudentsQuery->fetch_assoc()['count'] : 0;

$totalTimetableQuery = $conn->query("SELECT COUNT(*) as count FROM information_schema.tables WHERE table_schema = 'attendance' AND table_name = 'timetables'");
$timetableSlots = 0;
if ($totalTimetableQuery && $totalTimetableQuery->fetch_assoc()['count'] > 0) {
    $slotRes = $conn->query("SELECT COUNT(*) as count FROM timetables");
    $timetableSlots = $slotRes ? $slotRes->fetch_assoc()['count'] : 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance & Timetable Portal</title>
    <style>
        :root {
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --success: #10b981;
            --danger: #ef4444;
            --bg: #f8fafc;
            --card-bg: #ffffff;
            --text: #1e293b;
            --muted: #64748b;
            --border: #e2e8f0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg);
            color: var(--text);
            margin: 0;
            padding: 30px 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }

        .portal-wrapper {
            width: 100%;
            max-width: 900px;
        }

        .hero-banner {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 35px 25px;
            text-align: center;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
        }

        .hero-banner h1 {
            margin: 0 0 10px 0;
            font-size: 26px;
            color: var(--primary);
        }

        .hero-banner p {
            margin: 0;
            color: var(--muted);
            font-size: 15px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.03);
        }

        .stat-number {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 13px;
            color: var(--muted);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .modules-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .action-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 25px;
            text-decoration: none;
            color: var(--text);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: all 0.2s ease-in-out;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.03);
        }

        .action-card:hover {
            border-color: var(--primary);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px -5px rgba(79, 70, 229, 0.1);
        }

        .card-icon {
            width: 45px;
            height: 45px;
            background: #eef2ff;
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 20px;
            margin-bottom: 15px;
        }

        .action-card h2 {
            margin: 0 0 10px 0;
            font-size: 19px;
            color: var(--text);
        }

        .action-card p {
            margin: 0 0 20px 0;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.5;
        }

        .card-link-btn {
            font-size: 14px;
            font-weight: 600;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 5px;
        }
    </style>
</head>
<body>

<div class="portal-wrapper">
    <div class="hero-banner">
        <h1>Attendance & Academic Operations Portal</h1>
        <p>Manage daily roll call sessions, timetable schedules, and export WhatsApp reports.</p>
    </div>

    <!-- Overview Counters -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number" style="color: var(--primary);"><?php echo $totalStudents; ?></div>
            <div class="stat-label">Registered Students</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color: var(--danger);"><?php echo $totalAbsences; ?></div>
            <div class="stat-label">Total Absences</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color: var(--success);"><?php echo $totalPresent; ?></div>
            <div class="stat-label">Total Present</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color: #0284c7;"><?php echo $timetableSlots; ?></div>
            <div class="stat-label">Timetable Slots</div>
        </div>
    </div>

    <!-- Navigation Modules -->
    <div class="modules-grid">
        <a href="attendance_tracking.php" class="action-card">
            <div>
                <div class="card-icon">📋</div>
                <h2>Attendance Tracker</h2>
                <p>Record student presence and absences by roll numbers for selected lecture slots, view records, and copy text reports for WhatsApp.</p>
            </div>
            <span class="card-link-btn">Open Attendance Tracker →</span>
        </a>

        <a href="timetable_upload.php" class="action-card">
            <div>
                <div class="card-icon">📅</div>
                <h2>Timetable & Mapping</h2>
                <p>Upload new class schedule PDFs, store schedule allocations in the database, and monitor timetable-wise student disruption lists.</p>
            </div>
            <span class="card-link-btn">Manage Timetables →</span>
        </a>
    </div>
</div>

</body>
</html>