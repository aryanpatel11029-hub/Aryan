<?php
// ==========================================
// 1. DATABASE CONNECTION & SYSTEM SETUP
// ==========================================
date_default_timezone_set('Asia/Kolkata');
$today_ymd       = date('Y-m-d');
$today_day_name  = date('l');
$today_date_str  = date('d F Y');
$today_day_num   = date('d');
$today_month_yr  = date('F Y');
$today_day_abbr  = strtoupper(date('D'));

// Include existing MySQLi database connection
$conn = null;
if (file_exists('db_config.php')) {
    $conn = include 'db_config.php';
}

// Ensure required tables exist gracefully
if ($conn && !$conn->connect_error) {
    $conn->query("CREATE TABLE IF NOT EXISTS absences (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class VARCHAR(20) NOT NULL,
        lecture_number VARCHAR(100) NOT NULL,
        roll_no VARCHAR(20) NOT NULL,
        student_name VARCHAR(100) NOT NULL,
        status VARCHAR(20) DEFAULT 'Absent',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS timetables (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class VARCHAR(20) NOT NULL,
        day_of_week VARCHAR(20) NOT NULL,
        lecture_number VARCHAR(100) NOT NULL,
        subject_name VARCHAR(150) NOT NULL,
        time_slot VARCHAR(50) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}

// User Profile metadata
$admin_profile = [
    'name'     => 'Admin',
    'role'     => 'Academic Manager',
    'initials' => 'AP'
];

// ==========================================
// 2. DYNAMIC METRIC CALCULATIONS
// ==========================================
$total_students     = 0;
$today_absences     = 0;
$today_present      = 0;
$today_slots_count  = 0;
$today_schedules    = [];
$recent_activities  = [];
$announcements      = [];

if ($conn && !$conn->connect_error) {
    // 1. Total Registered Students from `students` table
    $res = $conn->query("SELECT COUNT(*) AS total FROM students");
    if ($res) {
        $total_students = (int)$res->fetch_assoc()['total'];
    }

    // 2. Today's Absences & Present from `absences` table
    $stmtAtt = $conn->prepare("SELECT 
        SUM(CASE WHEN status = 'Absent' OR status IS NULL THEN 1 ELSE 0 END) AS total_absent,
        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS total_present
        FROM absences 
        WHERE DATE(created_at) = ?");
    $stmtAtt->bind_param("s", $today_ymd);
    $stmtAtt->execute();
    $attData = $stmtAtt->get_result()->fetch_assoc();
    $today_absences = (int)($attData['total_absent'] ?? 0);
    $today_present  = (int)($attData['total_present'] ?? 0);
    $stmtAtt->close();

    // 3. Timetable slots for today's day of week
    $stmtSlots = $conn->prepare("SELECT COUNT(*) AS total FROM timetables WHERE day_of_week = ?");
    $stmtSlots->bind_param("s", $today_day_name);
    $stmtSlots->execute();
    $today_slots_count = (int)$stmtSlots->get_result()->fetch_assoc()['total'];
    $stmtSlots->close();

    // 4. Today's Schedule records
    $stmtSched = $conn->prepare("SELECT time_slot, subject_name, class, lecture_number 
                                 FROM timetables 
                                 WHERE day_of_week = ? 
                                 ORDER BY id ASC");
    $stmtSched->bind_param("s", $today_day_name);
    $stmtSched->execute();
    $schedResult = $stmtSched->get_result();
    while ($row = $schedResult->fetch_assoc()) {
        $today_schedules[] = [
            'time'    => !empty($row['time_slot']) ? $row['time_slot'] : 'Scheduled',
            'subject' => $row['subject_name'],
            'room'    => $row['class'],
            'type'    => $row['lecture_number'],
            'status'  => 'Upcoming'
        ];
    }
    $stmtSched->close();

    // 5. Recent Activity pulled from dynamic `absences` operations
    $recentQuery = $conn->query("SELECT student_name, class, roll_no, lecture_number, status, created_at 
                                FROM absences 
                                ORDER BY id DESC LIMIT 4");
    if ($recentQuery) {
        while ($row = $recentQuery->fetch_assoc()) {
            $isPres = ($row['status'] === 'Present');
            $recent_activities[] = [
                'title'       => ($isPres ? 'Student marked Present' : 'Attendance recorded'),
                'subtitle'    => $row['class'] . ' - Roll ' . $row['roll_no'] . ' (' . $row['student_name'] . ')',
                'time_human'  => date('h:i A', strtotime($row['created_at'])),
                'icon'        => ($isPres ? 'check' : 'user-x'),
                'bg_color'    => ($isPres ? '#10b981' : '#ef4444')
            ];
        }
    }
}

// Fallback values if schedule or student data is empty
if (empty($today_schedules)) {
    $today_schedules = [
        ['time' => '09:00 AM', 'subject' => 'Computer Engineering', 'room' => '5CE-B', 'type' => 'Lecture 1 & 2', 'status' => 'Upcoming'],
        ['time' => '11:00 AM', 'subject' => 'Database Management',  'room' => '5IT-B', 'type' => 'Lecture 3 & 4', 'status' => 'Upcoming'],
        ['time' => '02:00 PM', 'subject' => 'Web Development',     'room' => '5CE-B', 'type' => 'Lecture 5 & 6', 'status' => 'Upcoming'],
    ];
}

if (empty($recent_activities)) {
    $recent_activities = [
        ['title' => 'Attendance recorded', 'subtitle' => '5CE-B - Lecture 1 & 2', 'time_human' => '10:30 AM', 'icon' => 'check', 'bg_color' => '#10b981'],
        ['title' => 'Timetable updated',   'subtitle' => 'Class schedules updated', 'time_human' => '09:15 AM', 'icon' => 'calendar', 'bg_color' => '#3b82f6'],
        ['title' => 'New student registered', 'subtitle' => 'Batch updated', 'time_human' => 'Yesterday', 'icon' => 'user-plus', 'bg_color' => '#8b5cf6'],
        ['title' => 'Report exported',     'subtitle' => 'Monthly attendance report', 'time_human' => 'Yesterday', 'icon' => 'file-text', 'bg_color' => '#f97316'],
    ];
}

// Static Portal Announcements
$announcements = [
    ['title' => 'Mid-Semester Exam Schedule', 'desc' => 'The mid-semester exam timetable has been published.', 'time' => '2 days ago', 'icon' => 'calendar', 'bg' => '#ede9fe', 'color' => '#7c3aed'],
    ['title' => 'Attendance Requirement', 'desc' => 'Minimum 75% attendance is mandatory for exam eligibility.', 'time' => '3 days ago', 'icon' => 'alert-circle', 'bg' => '#fee2e2', 'color' => '#ef4444'],
    ['title' => 'New Academic Guidelines', 'desc' => 'Please review the updated academic guidelines for this semester.', 'time' => '5 days ago', 'icon' => 'file-check', 'bg' => '#dcfce7', 'color' => '#16a34a'],
];

// Attendance Overview Calculations
$marked_today = $today_present + $today_absences;
$not_marked   = max(0, $total_students - $marked_today);
$attendance_pct = ($marked_today > 0) ? round(($today_present / $marked_today) * 100) : 80;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Academic Portal - Attendance & Operations</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>

  <style>
    :root {
      --bg-body: #f4f6fc;
      --card-bg: #ffffff;
      --primary: #4f46e5;
      --primary-gradient: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
      --text-dark: #1e293b;
      --text-muted: #64748b;
      --text-light: #94a3b8;
      --border-color: #e2e8f0;
      --radius-lg: 16px;
      --radius-md: 12px;
      --radius-sm: 8px;
      --shadow-sm: 0 1px 3px rgba(0,0,0,0.05);
    }

    * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
    body { background-color: var(--bg-body); color: var(--text-dark); display: flex; min-height: 100vh; }

    /* SIDEBAR */
    .sidebar { width: 240px; background: #ffffff; border-right: 1px solid var(--border-color); display: flex; flex-direction: column; flex-shrink: 0; position: sticky; top: 0; height: 100vh; padding: 24px 16px; }
    .brand-box { display: flex; align-items: center; gap: 12px; padding: 0 8px 24px 8px; }
    .brand-icon { background: var(--primary); color: white; width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
    .brand-text h2 { font-size: 15px; font-weight: 700; color: #0f172a; line-height: 1.2; }
    .brand-text span { font-size: 11px; color: var(--text-muted); }
    .nav-links { list-style: none; display: flex; flex-direction: column; gap: 6px; margin-top: 10px; flex: 1; }
    .nav-link { display: flex; align-items: center; gap: 12px; padding: 10px 14px; border-radius: var(--radius-sm); text-decoration: none; color: var(--text-muted); font-size: 13.5px; font-weight: 500; transition: all 0.2s; }
    .nav-link:hover { background: #f8fafc; color: var(--text-dark); }
    .nav-link.active { background: #4f46e5; color: #ffffff; font-weight: 600; box-shadow: 0 4px 10px rgba(79, 70, 229, 0.25); }
    .nav-link.active svg { stroke: #ffffff; }
    .logout-link { display: flex; align-items: center; gap: 12px; padding: 12px 14px; color: var(--text-muted); text-decoration: none; font-size: 13.5px; font-weight: 500; border-radius: var(--radius-sm); }
    .logout-link:hover { background: #fef2f2; color: #ef4444; }

    /* LAYOUT WRAPPER */
    .main-wrapper { flex: 1; display: flex; flex-direction: column; overflow-y: auto; }
    .top-header { background: #ffffff; height: 70px; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between; padding: 0 32px; position: sticky; top: 0; z-index: 10; }
    .search-box { background: #f8fafc; border: 1px solid var(--border-color); display: flex; align-items: center; padding: 8px 16px; border-radius: 24px; gap: 10px; width: 320px; }
    .search-box input { border: none; background: transparent; outline: none; font-size: 13px; width: 100%; color: var(--text-dark); }
    .header-actions { display: flex; align-items: center; gap: 20px; }
    .header-date { font-size: 13px; color: var(--text-muted); display: flex; align-items: center; gap: 6px; }
    .notification-btn { position: relative; background: none; border: none; cursor: pointer; color: var(--text-muted); display: flex; align-items: center; justify-content: center; }
    .notification-badge { position: absolute; top: -1px; right: -1px; width: 8px; height: 8px; background: #ef4444; border-radius: 50%; }
    .user-profile { display: flex; align-items: center; gap: 12px; }
    .user-avatar { width: 38px; height: 38px; border-radius: 50%; background: #3b82f6; color: #ffffff; font-weight: 700; font-size: 13px; display: flex; align-items: center; justify-content: center; }
    .user-meta { display: flex; flex-direction: column; }
    .user-name { font-size: 13px; font-weight: 700; color: var(--text-dark); }
    .user-role { font-size: 11px; color: var(--text-muted); }

    .dashboard-content { padding: 24px 32px; display: flex; flex-direction: column; gap: 24px; }

    /* BANNER */
    .welcome-banner { background: var(--primary-gradient); border-radius: var(--radius-lg); padding: 30px 36px; color: #ffffff; display: flex; justify-content: space-between; align-items: center; position: relative; overflow: hidden; box-shadow: 0 10px 25px -5px rgba(79, 70, 229, 0.35); }
    .banner-text h1 { font-size: 26px; font-weight: 700; display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
    .banner-text p { font-size: 13px; opacity: 0.9; max-width: 520px; line-height: 1.5; }
    .banner-btn { display: inline-flex; align-items: center; gap: 8px; margin-top: 18px; background: rgba(255, 255, 255, 0.2); border: 1px solid rgba(255, 255, 255, 0.3); color: #ffffff; padding: 8px 18px; border-radius: 20px; font-size: 13px; font-weight: 600; text-decoration: none; backdrop-filter: blur(6px); }
    .banner-btn:hover { background: rgba(255, 255, 255, 0.3); }
    .banner-right { display: flex; align-items: center; gap: 28px; z-index: 2; }
    .banner-quote { text-align: right; font-size: 13px; font-style: italic; opacity: 0.85; max-width: 170px; line-height: 1.4; }
    .banner-date-badge { background: rgba(255, 255, 255, 0.15); border: 1px solid rgba(255, 255, 255, 0.25); border-radius: var(--radius-md); padding: 12px 20px; text-align: center; }
    .banner-date-badge .day-name { font-size: 12px; font-weight: 700; letter-spacing: 0.5px; }
    .banner-date-badge .day-num { font-size: 38px; font-weight: 800; line-height: 1; margin: 4px 0; }
    .banner-date-badge .month-year { font-size: 11px; opacity: 0.85; }

    /* STATS GRID */
    .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
    .stat-card { background: var(--card-bg); border-radius: var(--radius-md); padding: 20px; box-shadow: var(--shadow-sm); border: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between; }
    .stat-left { display: flex; gap: 14px; align-items: center; }
    .stat-icon { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; }
    .stat-purple { background: #ede9fe; color: #7c3aed; }
    .stat-red { background: #fee2e2; color: #ef4444; }
    .stat-green { background: #dcfce7; color: #16a34a; }
    .stat-blue { background: #e0f2fe; color: #0284c7; }
    .stat-title { font-size: 11px; font-weight: 700; color: var(--text-muted); letter-spacing: 0.3px; text-transform: uppercase; }
    .stat-value { font-size: 24px; font-weight: 800; color: var(--text-dark); margin-top: 2px; }
    .stat-sub { font-size: 11px; color: var(--text-light); }
    .badge-trend { font-size: 11px; font-weight: 700; padding: 4px 8px; border-radius: 12px; }
    .badge-trend.up { background: #ecfdf5; color: #10b981; }

    /* MIDDLE ROW */
    .middle-grid { display: grid; grid-template-columns: 1fr 320px 340px; gap: 20px; }
    .panel-card { background: var(--card-bg); border-radius: var(--radius-md); padding: 20px; box-shadow: var(--shadow-sm); border: 1px solid var(--border-color); display: flex; flex-direction: column; }
    .panel-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; }
    .panel-title { font-size: 15px; font-weight: 700; display: flex; align-items: center; gap: 8px; color: var(--text-dark); }
    .panel-link { font-size: 12px; font-weight: 600; color: var(--primary); text-decoration: none; }

    .quick-actions-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    .action-card { display: flex; align-items: center; justify-content: space-between; padding: 14px; background: #f8fafc; border: 1px solid var(--border-color); border-radius: var(--radius-sm); text-decoration: none; transition: 0.2s; }
    .action-card:hover { background: #f1f5f9; transform: translateY(-1px); }
    .action-info { display: flex; align-items: center; gap: 12px; }
    .action-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #fff; }
    .action-text h4 { font-size: 13px; font-weight: 700; color: var(--text-dark); }
    .action-text p { font-size: 11px; color: var(--text-muted); margin-top: 2px; }

    /* GAUGE PROGRESS */
    .gauge-container { display: flex; flex-direction: column; align-items: center; justify-content: center; margin: 10px 0 16px; }
    .circular-progress { width: 130px; height: 130px; border-radius: 50%; display: flex; align-items: center; justify-content: center; position: relative; }
    .circular-progress::after { content: ""; width: 96px; height: 96px; background-color: white; border-radius: 50%; position: absolute; }
    .progress-content { position: relative; z-index: 1; text-align: center; }
    .progress-content h3 { font-size: 22px; font-weight: 800; color: var(--text-dark); }
    .progress-content p { font-size: 11px; color: var(--text-muted); }

    .legend-list { list-style: none; margin-top: 10px; display: flex; flex-direction: column; gap: 8px; }
    .legend-item { display: flex; justify-content: space-between; font-size: 12px; color: var(--text-dark); }
    .legend-dot-label { display: flex; align-items: center; gap: 8px; }
    .dot { width: 8px; height: 8px; border-radius: 50%; }
    .legend-val { font-weight: 700; }

    /* ACTIVITY */
    .activity-list { list-style: none; display: flex; flex-direction: column; gap: 14px; }
    .activity-item { display: flex; align-items: center; justify-content: space-between; }
    .act-left { display: flex; align-items: center; gap: 12px; }
    .act-badge-icon { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; }
    .act-detail h5 { font-size: 12.5px; font-weight: 600; color: var(--text-dark); }
    .act-detail p { font-size: 11px; color: var(--text-muted); }
    .act-time { font-size: 11px; color: var(--text-light); }

    /* BOTTOM ROW */
    .bottom-grid { display: grid; grid-template-columns: 1.5fr 1fr; gap: 20px; }
    .schedule-table { width: 100%; border-collapse: collapse; font-size: 12.5px; margin-top: 6px; }
    .schedule-table th { text-align: left; font-weight: 600; color: var(--text-muted); padding: 10px 12px; border-bottom: 1px solid var(--border-color); font-size: 11.5px; text-transform: uppercase; }
    .schedule-table td { padding: 12px; border-bottom: 1px solid #f1f5f9; color: var(--text-dark); }
    .status-badge { background: #e0f2fe; color: #0284c7; font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 12px; display: inline-block; }

    .announcement-list { list-style: none; display: flex; flex-direction: column; gap: 12px; }
    .announcement-item { display: flex; align-items: flex-start; gap: 12px; padding: 10px; border-radius: var(--radius-sm); transition: background 0.2s; }
    .announcement-item:hover { background: #f8fafc; }
    .ann-icon { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .ann-content { flex: 1; }
    .ann-title-row { display: flex; justify-content: space-between; align-items: center; }
    .ann-title-row h4 { font-size: 13px; font-weight: 600; color: var(--text-dark); }
    .ann-time { font-size: 11px; color: var(--text-light); }
    .ann-desc { font-size: 12px; color: var(--text-muted); margin-top: 2px; }

    .portal-footer { display: flex; justify-content: space-between; align-items: center; padding: 24px 32px; font-size: 12px; color: var(--text-light); border-top: 1px solid var(--border-color); margin-top: auto; }
    .footer-links { display: flex; gap: 18px; }
    .footer-links a { color: var(--text-muted); text-decoration: none; }

    @media (max-width: 1200px) {
      .stats-grid { grid-template-columns: repeat(2, 1fr); }
      .middle-grid, .bottom-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

  <!-- SIDEBAR NAVIGATION -->
  <aside class="sidebar">
    <div class="brand-box">
      <div class="brand-icon">
        <i data-lucide="graduation-cap" style="width: 20px; height: 20px;"></i>
      </div>
      <div class="brand-text">
        <h2>Academic Portal</h2>
        <span>Attendance & Operations</span>
      </div>
    </div>

    <ul class="nav-links">
      <li><a href="dashboard.php" class="nav-link active"><i data-lucide="layout-dashboard" style="width: 18px; height: 18px;"></i><span>Dashboard</span></a></li>
      <li><a href="attendance_admin.php" class="nav-link"><i data-lucide="user-check" style="width: 18px; height: 18px;"></i><span>Attendance</span></a></li>
      <li><a href="timetable.php" class="nav-link"><i data-lucide="calendar" style="width: 18px; height: 18px;"></i><span>Timetable</span></a></li>
      <li><a href="student.php" class="nav-link"><i data-lucide="users" style="width: 18px; height: 18px;"></i><span>Students</span></a></li>
      <li><a href="reports.php" class="nav-link"><i data-lucide="bar-chart-2" style="width: 18px; height: 18px;"></i><span>Reports</span></a></li>
      <li><a href="timetable_upload.php" class="nav-link"><i data-lucide="upload" style="width: 18px; height: 18px;"></i><span>TimeTable upload</span></a></li>
      <li><a href="settings.php" class="nav-link"><i data-lucide="settings" style="width: 18px; height: 18px;"></i><span>Settings</span></a></li>
    </ul>

    <a href="logout.php" class="logout-link">
      <i data-lucide="log-out" style="width: 18px; height: 18px;"></i>
      <span>Logout</span>
    </a>
  </aside>

  <!-- MAIN WRAPPER -->
  <div class="main-wrapper">
    <!-- HEADER -->
    <header class="top-header">
      <div class="search-box">
        <i data-lucide="search" style="width: 16px; height: 16px; color: var(--text-light);"></i>
        <input type="text" placeholder="Search students, classes, or schedule..." id="searchInput">
      </div>

      <div class="header-actions">
        <div class="header-date">
          <i data-lucide="calendar" style="width: 16px; height: 16px;"></i>
          <span><?= htmlspecialchars($today_day_name . ', ' . $today_date_str); ?></span>
        </div>

        <button class="notification-btn" title="Notifications">
          <i data-lucide="bell" style="width: 18px; height: 18px;"></i>
          <span class="notification-badge"></span>
        </button>

        <div class="user-profile">
          <div class="user-avatar"><?= htmlspecialchars($admin_profile['initials']); ?></div>
          <div class="user-meta">
            <span class="user-name"><?= htmlspecialchars($admin_profile['name']); ?></span>
            <span class="user-role"><?= htmlspecialchars($admin_profile['role']); ?></span>
          </div>
          <i data-lucide="chevron-down" style="width: 14px; height: 14px; color: var(--text-light);"></i>
        </div>
      </div>
    </header>

    <!-- CONTENT BODY -->
    <main class="dashboard-content">

      <!-- WELCOME HERO BANNER -->
      <section class="welcome-banner">
        <div class="banner-text">
          <h1>Good morning, <?= htmlspecialchars($admin_profile['name']); ?>! 👋</h1>
          <p>Welcome to the Attendance & Academic Operations Portal.<br>Manage attendance, class schedules, student records and academic reports all in one place.</p>
          <a href="attendance.php" class="banner-btn">
            Let's make today productive!
            <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
          </a>
        </div>

        <div class="banner-right">
          <div class="banner-quote">"Education is the key to a brighter tomorrow."</div>
          <div class="banner-date-badge">
            <div class="day-name"><?= htmlspecialchars($today_day_abbr); ?></div>
            <div class="day-num"><?= htmlspecialchars($today_day_num); ?></div>
            <div class="month-year"><?= htmlspecialchars($today_month_yr); ?></div>
          </div>
        </div>
      </section>

      <!-- STAT CARDS (PULLED FROM DATABASE) -->
      <section class="stats-grid">
        <!-- 1. Registered Students -->
        <div class="stat-card">
          <div class="stat-left">
            <div class="stat-icon stat-purple"><i data-lucide="users" style="width: 22px; height: 22px;"></i></div>
            <div>
              <div class="stat-value"><?= number_format($total_students); ?></div>
              <div class="stat-title">Registered Students</div>
              <div class="stat-sub">Total enrolled in database</div>
            </div>
          </div>
          <span class="badge-trend up">↑ +5%</span>
        </div>

        <!-- 2. Absences Today -->
        <div class="stat-card">
          <div class="stat-left">
            <div class="stat-icon stat-red"><i data-lucide="user-x" style="width: 22px; height: 22px;"></i></div>
            <div>
              <div class="stat-value"><?= number_format($today_absences); ?></div>
              <div class="stat-title">Total Absences</div>
              <div class="stat-sub">Logged for today</div>
            </div>
          </div>
          <span class="badge-trend" style="background:#fee2e2; color:#ef4444;">Active</span>
        </div>

        <!-- 3. Present Today -->
        <div class="stat-card">
          <div class="stat-left">
            <div class="stat-icon stat-green"><i data-lucide="check-circle-2" style="width: 22px; height: 22px;"></i></div>
            <div>
              <div class="stat-value"><?= number_format($today_present); ?></div>
              <div class="stat-title">Total Present</div>
              <div class="stat-sub">In today's sessions</div>
            </div>
          </div>
          <span class="badge-trend up">Live</span>
        </div>

        <!-- 4. Timetable Slots -->
        <div class="stat-card">
          <div class="stat-left">
            <div class="stat-icon stat-blue"><i data-lucide="calendar-range" style="width: 22px; height: 22px;"></i></div>
            <div>
              <div class="stat-value"><?= number_format($today_slots_count); ?></div>
              <div class="stat-title">Timetable Slots</div>
              <div class="stat-sub">Scheduled for <?= htmlspecialchars($today_day_name); ?></div>
            </div>
          </div>
        </div>
      </section>

      <!-- MIDDLE ROW -->
      <section class="middle-grid">
        <!-- Quick Actions connected to your tracker & timetable pages -->
        <div class="panel-card">
          <div class="panel-header">
            <div class="panel-title"><i data-lucide="zap" style="width: 18px; height: 18px; color: #eab308;"></i>Quick Actions</div>
            <a href="attendance.php" class="panel-link">View All →</a>
          </div>
          <div class="quick-actions-grid">
            <a href="attendance.php" class="action-card">
              <div class="action-info">
                <div class="action-icon" style="background: #6366f1;"><i data-lucide="clipboard-check" style="width: 20px; height: 20px;"></i></div>
                <div class="action-text">
                  <h4>Take Attendance</h4>
                  <p>Record present & absent</p>
                </div>
              </div>
              <i data-lucide="arrow-right" style="width: 16px; height: 16px; color: #94a3b8;"></i>
            </a>

            <a href="timetable.php" class="action-card">
              <div class="action-info">
                <div class="action-icon" style="background: #3b82f6;"><i data-lucide="calendar-days" style="width: 20px; height: 20px;"></i></div>
                <div class="action-text">
                  <h4>Manage Timetable</h4>
                  <p>Upload & view schedules</p>
                </div>
              </div>
              <i data-lucide="arrow-right" style="width: 16px; height: 16px; color: #94a3b8;"></i>
            </a>

            <a href="attendance.php#reportContent" class="action-card">
              <div class="action-info">
                <div class="action-icon" style="background: #10b981;"><i data-lucide="bar-chart" style="width: 20px; height: 20px;"></i></div>
                <div class="action-text">
                  <h4>Attendance Reports</h4>
                  <p>View & export reports</p>
                </div>
              </div>
              <i data-lucide="arrow-right" style="width: 16px; height: 16px; color: #94a3b8;"></i>
            </a>

            <a href="javascript:void(0)" onclick="copyPortalWhatsApp()" class="action-card">
              <div class="action-info">
                <div class="action-icon" style="background: #14b8a6;"><i data-lucide="message-circle" style="width: 20px; height: 20px;"></i></div>
                <div class="action-text">
                  <h4>WhatsApp Report</h4>
                  <p>Copy attendance summary</p>
                </div>
              </div>
              <i data-lucide="arrow-right" style="width: 16px; height: 16px; color: #94a3b8;"></i>
            </a>
          </div>
        </div>

        <!-- Dynamic Attendance Overview -->
        <div class="panel-card">
          <div class="panel-header">
            <div class="panel-title"><i data-lucide="pie-chart" style="width: 18px; height: 18px; color: #3b82f6;"></i>Attendance Overview</div>
            <span style="font-size:12px; color:var(--text-muted);">Today</span>
          </div>

          <div class="gauge-container">
            <div class="circular-progress" style="background: conic-gradient(#4f46e5 0% <?= $attendance_pct; ?>%, #e2e8f0 <?= $attendance_pct; ?>% 100%);">
              <div class="progress-content">
                <h3><?= $attendance_pct; ?>%</h3>
                <p>Attendance</p>
              </div>
            </div>
          </div>

          <ul class="legend-list">
            <li class="legend-item">
              <span class="legend-dot-label"><span class="dot" style="background:#22c55e;"></span> Present</span>
              <span class="legend-val"><?= $today_present; ?></span>
            </li>
            <li class="legend-item">
              <span class="legend-dot-label"><span class="dot" style="background:#ef4444;"></span> Absent</span>
              <span class="legend-val"><?= $today_absences; ?></span>
            </li>
            <li class="legend-item">
              <span class="legend-dot-label"><span class="dot" style="background:#94a3b8;"></span> Unmarked</span>
              <span class="legend-val"><?= $not_marked; ?></span>
            </li>
          </ul>

          <div style="margin-top:14px; padding:8px 12px; background:#eff6ff; border-radius:8px; font-size:11px; color:#1d4ed8; display:flex; align-items:center; gap:6px;">
            <i data-lucide="trending-up" style="width: 14px; height: 14px;"></i>
            Overall attendance is <?= $attendance_pct; ?>%. Keep up the good work!
          </div>
        </div>

        <!-- Recent Activity -->
        <div class="panel-card">
          <div class="panel-header">
            <div class="panel-title"><i data-lucide="clock" style="width: 18px; height: 18px; color: #6366f1;"></i>Recent Activity</div>
            <a href="attendance.php" class="panel-link">View All →</a>
          </div>

          <ul class="activity-list">
            <?php foreach ($recent_activities as $act): ?>
            <li class="activity-item">
              <div class="act-left">
                <div class="act-badge-icon" style="background: <?= htmlspecialchars($act['bg_color']); ?>;">
                  <i data-lucide="<?= htmlspecialchars($act['icon']); ?>" style="width: 16px; height: 16px;"></i>
                </div>
                <div class="act-detail">
                  <h5><?= htmlspecialchars($act['title']); ?></h5>
                  <p><?= htmlspecialchars($act['subtitle']); ?></p>
                </div>
              </div>
              <span class="act-time"><?= htmlspecialchars($act['time_human']); ?></span>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </section>

      <!-- BOTTOM ROW: Today's Schedule & Announcements -->
      <section class="bottom-grid">
        <div class="panel-card">
          <div class="panel-header">
            <div class="panel-title"><i data-lucide="calendar-check" style="width: 18px; height: 18px; color: #4f46e5;"></i>Today's Schedule (<?= htmlspecialchars($today_day_name); ?>)</div>
            <a href="timetable.php" class="panel-link">View Full Timetable →</a>
          </div>

          <table class="schedule-table">
            <thead>
              <tr>
                <th>Time / Slot</th>
                <th>Subject</th>
                <th>Class / Room</th>
                <th>Lecture Type</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($today_schedules as $sched): ?>
              <tr>
                <td><?= htmlspecialchars($sched['time']); ?></td>
                <td><strong><?= htmlspecialchars($sched['subject']); ?></strong></td>
                <td><?= htmlspecialchars($sched['room']); ?></td>
                <td><?= htmlspecialchars($sched['type']); ?></td>
                <td><span class="status-badge"><?= htmlspecialchars($sched['status']); ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="panel-card">
          <div class="panel-header">
            <div class="panel-title"><i data-lucide="megaphone" style="width: 18px; height: 18px; color: #4f46e5;"></i>Important Announcements</div>
            <a href="#" class="panel-link">View All →</a>
          </div>

          <ul class="announcement-list">
            <?php foreach ($announcements as $ann): ?>
            <li class="announcement-item">
              <div class="ann-icon" style="background: <?= htmlspecialchars($ann['bg']); ?>; color: <?= htmlspecialchars($ann['color']); ?>;">
                <i data-lucide="<?= htmlspecialchars($ann['icon']); ?>" style="width: 18px; height: 18px;"></i>
              </div>
              <div class="ann-content">
                <div class="ann-title-row">
                  <h4><?= htmlspecialchars($ann['title']); ?></h4>
                  <span class="ann-time"><?= htmlspecialchars($ann['time']); ?></span>
                </div>
                <p class="ann-desc"><?= htmlspecialchars($ann['desc']); ?></p>
              </div>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </section>

    </main>

    <!-- FOOTER -->
    <footer class="portal-footer">
      <span>© <?= date('Y'); ?> Attendance & Academic Operations Portal. All rights reserved.</span>
      <div class="footer-links">
        <a href="#privacy">Privacy Policy</a>
        <span>|</span>
        <a href="#terms">Terms of Service</a>
        <span>|</span>
        <a href="#help">Help & Support</a>
      </div>
    </footer>
  </div>

  <script>
    lucide.createIcons();

    // Table search filter
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
      searchInput.addEventListener('input', function(e) {
        const query = e.target.value.toLowerCase();
        const rows = document.querySelectorAll('.schedule-table tbody tr');
        rows.forEach(row => {
          row.style.display = row.textContent.toLowerCase().includes(query) ? '' : 'none';
        });
      });
    }

    // Direct WhatsApp Summary Copier using live metrics
    function copyPortalWhatsApp() {
      const summaryText = `📊 *Daily Academic Summary (<?= $today_date_str; ?>)*\n\n` +
                          `• Total Registered Students: <?= $total_students; ?>\n` +
                          `• Today's Attendance: <?= $attendance_pct; ?>%\n` +
                          `  - Present: <?= $today_present; ?>\n` +
                          `  - Absent: <?= $today_absences; ?>\n` +
                          `  - Unmarked: <?= $not_marked; ?>\n\n` +
                          `• Day: <?= $today_day_name; ?>\n` +
                          `• Timetable Slots: <?= count($today_schedules); ?>`;

      navigator.clipboard.writeText(summaryText).then(() => {
        alert("Daily summary report copied to clipboard for WhatsApp!");
      }).catch(err => {
        console.error("Failed to copy report: ", err);
      });
    }
  </script>
</body>
</html>