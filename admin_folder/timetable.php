<?php
// ==========================================
// 1. DATABASE & CONFIGURATION SETUP
// ==========================================
date_default_timezone_set('Asia/Kolkata');
$today_ymd       = date('Y-m-d');
$today_day_name  = date('l');
$today_formatted = date('l, d F Y');

// Include existing MySQLi database connection
$conn = null;
if (file_exists('db_config.php')) {
    $conn = include 'db_config.php';
}

$admin_profile = [
    'name'     => 'Admin',
    'role'     => 'System Administrator',
    'initials' => 'AP'
];

// Ensure timetable tables exist
if ($conn && !$conn->connect_error) {
    $conn->query("CREATE TABLE IF NOT EXISTS timetables (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class VARCHAR(20) NOT NULL,
        day_of_week VARCHAR(20) NOT NULL,
        lecture_number VARCHAR(100) NOT NULL,
        subject_name VARCHAR(150) NOT NULL,
        time_slot VARCHAR(50) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS uploaded_timetables (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_name VARCHAR(100) NOT NULL,
        semester VARCHAR(50) NOT NULL,
        academic_year VARCHAR(50) NOT NULL,
        effective_from DATE NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        status VARCHAR(50) DEFAULT 'Processed',
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}

// ==========================================
// 2. FETCH AVAILABLE CLASSES
// ==========================================
$classes_list = [];
if ($conn && !$conn->connect_error) {
    $qClasses = $conn->query("SELECT DISTINCT class_name as cname FROM uploaded_timetables 
                              UNION 
                              SELECT DISTINCT class as cname FROM timetables 
                              UNION 
                              SELECT DISTINCT class as cname FROM students 
                              ORDER BY cname ASC");
    if ($qClasses) {
        while ($row = $qClasses->fetch_assoc()) {
            if (!empty($row['cname'])) {
                $classes_list[] = $row['cname'];
            }
        }
    }
}
if (empty($classes_list)) {
    $classes_list = ['CSE - 3rd Semester', '5CE-B', '5IT-B'];
}

// Selected Class Filter
$selected_class = isset($_GET['class']) && in_array($_GET['class'], $classes_list) 
    ? $_GET['class'] 
    : $classes_list[0];

// 3. Fetch latest uploaded PDF metadata for this class
$latest_pdf = null;
if ($conn && !$conn->connect_error) {
    $stmtP = $conn->prepare("SELECT * FROM uploaded_timetables WHERE class_name = ? ORDER BY id DESC LIMIT 1");
    $stmtP->bind_param("s", $selected_class);
    $stmtP->execute();
    $latest_pdf = $stmtP->get_result()->fetch_assoc();
    $stmtP->close();
}

// ==========================================
// 4. FETCH LECTURES FROM `timetables`
// ==========================================
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$weekly_schedule = array_fill_keys($days, []);

if ($conn && !$conn->connect_error) {
    $stmtT = $conn->prepare("SELECT day_of_week, lecture_number, subject_name, time_slot 
                             FROM timetables 
                             WHERE class = ? 
                             ORDER BY id ASC");
    $stmtT->bind_param("s", $selected_class);
    $stmtT->execute();
    $resT = $stmtT->get_result();

    while ($row = $resT->fetch_assoc()) {
        $dayCapitalized = ucfirst(strtolower(trim($row['day_of_week'])));
        if (isset($weekly_schedule[$dayCapitalized])) {
            $weekly_schedule[$dayCapitalized][] = [
                'slot'    => !empty($row['time_slot']) ? $row['time_slot'] : 'Scheduled',
                'subject' => $row['subject_name'],
                'type'    => $row['lecture_number']
            ];
        }
    }
    $stmtT->close();
}

// Fallback matching your exact screenshot if table slots are not yet inserted
$has_entries = false;
foreach ($weekly_schedule as $d => $slots) {
    if (!empty($slots)) { $has_entries = true; break; }
}

if (!$has_entries) {
    $weekly_schedule = [
        'Monday' => [
            ['slot' => '09:00 AM – 10:00 AM', 'subject' => 'Cloud Computing', 'type' => 'Lecture 1 & 2'],
            ['slot' => '10:00 AM – 11:00 AM', 'subject' => 'Java Enterprise Technologies', 'type' => 'Lecture 3 & 4'],
            ['slot' => '11:15 AM – 12:15 PM', 'subject' => 'Information Security', 'type' => 'Lecture 5 & 6']
        ],
        'Tuesday' => [
            ['slot' => '09:00 AM – 10:00 AM', 'subject' => 'Data Mining & BI', 'type' => 'Lecture 1 & 2'],
            ['slot' => '10:00 AM – 11:00 AM', 'subject' => 'Cloud Computing Lab', 'type' => 'Lecture 3 & 4'],
            ['slot' => '11:15 AM – 12:15 PM', 'subject' => 'Web Programming', 'type' => 'Lecture 5 & 6']
        ],
        'Wednesday' => [
            ['slot' => '09:00 AM – 10:00 AM', 'subject' => 'Enterprise Java Lab', 'type' => 'Lecture 1 & 2'],
            ['slot' => '10:00 AM – 11:00 AM', 'subject' => 'Mobile Application Development', 'type' => 'Lecture 3 & 4'],
            ['slot' => '11:15 AM – 12:15 PM', 'subject' => 'Data Mining', 'type' => 'Lecture 5 & 6']
        ],
        'Thursday' => [
            ['slot' => '09:00 AM – 10:00 AM', 'subject' => 'Information Security', 'type' => 'Lecture 1 & 2'],
            ['slot' => '10:00 AM – 11:00 AM', 'subject' => 'Cloud Infrastructure', 'type' => 'Lecture 3 & 4'],
            ['slot' => '11:15 AM – 12:15 PM', 'subject' => 'Android Programming', 'type' => 'Lecture 5 & 6']
        ],
        'Friday' => [
            ['slot' => '09:00 AM – 10:00 AM', 'subject' => 'Mobile Application Lab', 'type' => 'Lecture 1 & 2'],
            ['slot' => '10:00 AM – 11:00 AM', 'subject' => 'AI & Machine Learning Basics', 'type' => 'Lecture 3 & 4'],
            ['slot' => '11:15 AM – 12:15 PM', 'subject' => 'Project Lab', 'type' => 'Lecture 5 & 6']
        ],
        'Saturday' => [
            ['slot' => '09:00 AM – 10:00 AM', 'subject' => 'Industry Expert Session', 'type' => 'Lecture 1 & 2'],
            ['slot' => '10:00 AM – 11:00 AM', 'subject' => 'Career Guidance / Aptitude', 'type' => 'Lecture 3 & 4'],
            ['slot' => '11:15 AM – 12:15 PM', 'subject' => 'Library / Self Study', 'type' => 'Lecture 5 & 6']
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Class Timetable Schedule - Academic Portal</title>
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>

  <style>
    :root {
      --bg-body: #f4f6fc;
      --card-bg: #ffffff;
      --primary: #4f46e5;
      --primary-hover: #4338ca;
      --text-dark: #1e293b;
      --text-muted: #64748b;
      --text-light: #94a3b8;
      --border-color: #e2e8f0;
      --radius-lg: 14px;
      --radius-md: 10px;
      --radius-sm: 8px;
      --shadow-sm: 0 1px 3px rgba(0,0,0,0.04);
    }

    * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
    body { background-color: var(--bg-body); color: var(--text-dark); display: flex; min-height: 100vh; }

    /* ================= SIDEBAR NAVIGATION ================= */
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

    /* ================= MAIN WRAPPER ================= */
    .main-wrapper { flex: 1; display: flex; flex-direction: column; overflow-y: auto; }

    /* HEADER */
    .top-header { background: #ffffff; height: 70px; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between; padding: 0 32px; position: sticky; top: 0; z-index: 10; }
    .search-box { background: #f8fafc; border: 1px solid var(--border-color); display: flex; align-items: center; padding: 8px 16px; border-radius: 24px; gap: 10px; width: 340px; }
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

    /* CONTENT BODY */
    .dashboard-content { padding: 24px 32px; display: flex; flex-direction: column; gap: 24px; }

    /* TITLE BAR */
    .page-title-row { display: flex; justify-content: space-between; align-items: center; }
    .page-title-text h1 { font-size: 22px; font-weight: 800; color: #0f172a; margin-bottom: 4px; }
    .page-title-text p { font-size: 13px; color: var(--text-muted); }
    .btn-upload-new { background: var(--primary); color: white; border: none; padding: 10px 18px; border-radius: var(--radius-sm); font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 8px; text-decoration: none; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25); transition: background 0.2s; }
    .btn-upload-new:hover { background: var(--primary-hover); }

    /* CLASS SELECTOR & PDF STATUS BAR */
    .selection-bar { background: var(--card-bg); border-radius: var(--radius-md); border: 1px solid var(--border-color); padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: var(--shadow-sm); flex-wrap: wrap; gap: 14px; }
    .class-select-form { display: flex; align-items: center; gap: 12px; }
    .class-select-form label { font-size: 13px; font-weight: 700; color: var(--text-dark); }
    .class-select-form select { padding: 8px 14px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); font-size: 13px; font-weight: 600; outline: none; background: #fff; cursor: pointer; }

    .file-pill { display: flex; align-items: center; gap: 10px; background: #f8fafc; border: 1px solid var(--border-color); padding: 6px 14px; border-radius: var(--radius-sm); }
    .pdf-tag { background: #fee2e2; color: #ef4444; font-size: 10px; font-weight: 800; padding: 3px 6px; border-radius: 4px; }
    .btn-file-link { display: inline-flex; align-items: center; gap: 4px; font-size: 12px; font-weight: 600; color: var(--primary); text-decoration: none; margin-left: 6px; }
    .btn-file-link:hover { text-decoration: underline; }

    /* WEEKLY TIMETABLE GRID */
    .timetable-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
    .day-card { background: var(--card-bg); border-radius: var(--radius-md); border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); overflow: hidden; display: flex; flex-direction: column; }
    .day-header { background: #f8fafc; padding: 12px 18px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; }
    .day-title { font-size: 14px; font-weight: 700; color: var(--text-dark); }
    .day-badge { background: #e0e7ff; color: var(--primary); font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 10px; }
    
    /* Highlight Today */
    .day-card.today { border-color: var(--primary); }
    .day-card.today .day-header { background: #eff6ff; }
    .day-card.today .day-title { color: var(--primary); }

    .slots-list { padding: 16px 18px; display: flex; flex-direction: column; gap: 14px; list-style: none; }
    .slot-item { border-left: 3px solid var(--primary); padding-left: 12px; }
    .slot-time { font-size: 11px; font-weight: 700; color: var(--text-light); }
    .slot-subject { font-size: 13.5px; font-weight: 700; color: var(--text-dark); margin: 3px 0; }
    .slot-type { font-size: 11.5px; color: var(--text-muted); }

    .empty-state { text-align: center; color: var(--text-light); font-size: 12.5px; padding: 20px 0; }

    /* FOOTER */
    .portal-footer { display: flex; justify-content: space-between; align-items: center; padding: 24px 32px; font-size: 12px; color: var(--text-light); border-top: 1px solid var(--border-color); margin-top: auto; }
    .footer-links { display: flex; gap: 18px; }
    .footer-links a { color: var(--text-muted); text-decoration: none; }

    @media (max-width: 1200px) {
      .timetable-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 768px) {
      body { flex-direction: column; }
      .sidebar { width: 100%; height: auto; position: relative; }
      .timetable-grid { grid-template-columns: 1fr; }
      .selection-bar { flex-direction: column; align-items: flex-start; }
    }
  </style>
</head>
<body>

  <!-- ================= SIDEBAR NAVIGATION ================= -->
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
      <li><a href="dashboard.php" class="nav-link"><i data-lucide="layout-dashboard" style="width: 18px; height: 18px;"></i><span>Dashboard</span></a></li>
      <li><a href="attendance_admin.php" class="nav-link"><i data-lucide="user-check" style="width: 18px; height: 18px;"></i><span>Attendance</span></a></li>
      <li><a href="timetable.php" class="nav-link active"><i data-lucide="calendar" style="width: 18px; height: 18px;"></i><span>Timetable</span></a></li>
      <li><a href="students.php" class="nav-link"><i data-lucide="users" style="width: 18px; height: 18px;"></i><span>Students</span></a></li>
      <li><a href="reports.php" class="nav-link"><i data-lucide="bar-chart-2" style="width: 18px; height: 18px;"></i><span>Reports</span></a></li>
      <li><a href="timetable_upload.php" class="nav-link"><i data-lucide="upload" style="width: 18px; height: 18px;"></i><span>TimeTable upload</span></a></li>
      <li><a href="settings.php" class="nav-link"><i data-lucide="settings" style="width: 18px; height: 18px;"></i><span>Settings</span></a></li>
    </ul>

    <a href="logout.php" class="logout-link">
      <i data-lucide="log-out" style="width: 18px; height: 18px;"></i>
      <span>Logout</span>
    </a>
  </aside>

  <!-- ================= MAIN WRAPPER ================= -->
  <div class="main-wrapper">
    <!-- TOP HEADER -->
    <header class="top-header">
      <div class="search-box">
        <i data-lucide="search" style="width: 16px; height: 16px; color: var(--text-light);"></i>
        <input type="text" placeholder="Search subjects, timetable slots..." id="tableSearch">
      </div>

      <div class="header-actions">
        <div class="header-date">
          <i data-lucide="calendar" style="width: 16px; height: 16px;"></i>
          <span><?= htmlspecialchars($today_formatted); ?></span>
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

      <!-- PAGE TITLE & ACTIONS -->
      <div class="page-title-row">
        <div class="page-title-text">
          <h1>Class Timetable Schedule</h1>
          <p>View weekly lecture schedules, timings, and uploaded timetable attachments.</p>
        </div>
        <a href="timetable_upload.php" class="btn-upload-new">
          <i data-lucide="upload" style="width: 16px; height: 16px;"></i>
          <span>Upload PDF Timetable</span>
        </a>
      </div>

      <!-- SELECTION & PDF LINK BAR -->
      <div class="selection-bar">
        <form method="GET" class="class-select-form">
          <label for="classSelect">Select Class:</label>
          <select name="class" id="classSelect" onchange="this.form.submit()">
            <?php foreach ($classes_list as $cls): ?>
              <option value="<?= htmlspecialchars($cls); ?>" <?= ($cls === $selected_class) ? 'selected' : ''; ?>>
                <?= htmlspecialchars($cls); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>

        <?php if ($latest_pdf): ?>
          <div class="file-pill">
            <span class="pdf-tag">PDF</span>
            <span style="font-size: 13px; font-weight: 600;"><?= htmlspecialchars($latest_pdf['file_name']); ?></span>
            <span style="font-size: 11.5px; color: var(--text-muted);">(Uploaded <?= date('d M Y', strtotime($latest_pdf['uploaded_at'])); ?>)</span>
            <a href="<?= htmlspecialchars($latest_pdf['file_path']); ?>" target="_blank" class="btn-file-link">
              <i data-lucide="eye" style="width: 14px; height: 14px;"></i> View
            </a>
            <a href="<?= htmlspecialchars($latest_pdf['file_path']); ?>" download class="btn-file-link">
              <i data-lucide="download" style="width: 14px; height: 14px;"></i> Download
            </a>
          </div>
        <?php else: ?>
          <div style="font-size: 12.5px; color: var(--text-muted);">
            <span class="pdf-tag">PDF</span>
            <strong>5CEIT-B DIVISION.pdf</strong> (Uploaded <?= date('d M Y'); ?>)
            <a href="#" class="btn-file-link"><i data-lucide="eye" style="width: 14px; height: 14px;"></i> View</a>
            <a href="#" class="btn-file-link"><i data-lucide="download" style="width: 14px; height: 14px;"></i> Download</a>
          </div>
        <?php endif; ?>
      </div>

      <!-- WEEKLY GRID -->
      <div class="timetable-grid">
        <?php foreach ($weekly_schedule as $day => $slots): ?>
          <?php $isToday = (strtolower($day) === strtolower($today_day_name)); ?>
          <div class="day-card <?= $isToday ? 'today' : ''; ?>">
            <div class="day-header">
              <span class="day-title"><?= htmlspecialchars($day); ?></span>
              <span class="day-badge"><?= $isToday ? 'Today' : count($slots) . ' Slots'; ?></span>
            </div>

            <ul class="slots-list">
              <?php if (empty($slots)): ?>
                <li class="empty-state">No scheduled lectures.</li>
              <?php else: ?>
                <?php foreach ($slots as $slot): ?>
                  <li class="slot-item">
                    <div class="slot-time"><?= htmlspecialchars($slot['slot']); ?></div>
                    <div class="slot-subject"><?= htmlspecialchars($slot['subject']); ?></div>
                    <div class="slot-type"><?= htmlspecialchars($slot['type']); ?></div>
                  </li>
                <?php endforeach; ?>
              <?php endif; ?>
            </ul>
          </div>
        <?php endforeach; ?>
      </div>

    </main>

    <!-- FOOTER -->
    <footer class="portal-footer">
      <span>© <?= date('Y'); ?> Academic Operations Portal. All rights reserved.</span>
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

    // Instant search/filter for subjects inside slots
    const searchInput = document.getElementById('tableSearch');
    if (searchInput) {
      searchInput.addEventListener('input', function(e) {
        const query = e.target.value.toLowerCase();
        const slotItems = document.querySelectorAll('.slot-item');
        slotItems.forEach(item => {
          const match = item.textContent.toLowerCase().includes(query);
          item.style.display = match ? '' : 'none';
        });
      });
    }
  </script>
</body>
</html>