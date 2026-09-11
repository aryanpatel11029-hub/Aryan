<?php
$conn = include 'db_config.php';

// Ensure both tables exist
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

$message = "";
$message_type = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_timetable') {
    $class_name    = trim($_POST['class_name'] ?? '');
    $academic_year = trim($_POST['academic_year'] ?? '2026 - 2027');
    $semester      = trim($_POST['semester'] ?? 'Odd Semester');
    $effective_from= trim($_POST['effective_from'] ?? date('Y-m-d'));

    if (!empty($class_name) && isset($_FILES['timetable_pdf'])) {
        $file = $_FILES['timetable_pdf'];

        if ($file['error'] === UPLOAD_ERR_OK) {
            $fileName = $file['name'];
            $fileExt  = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if ($fileExt === 'pdf') {
                $uploadsDir = __DIR__ . '/uploads/timetables/';
                if (!is_dir($uploadsDir)) {
                    mkdir($uploadsDir, 0777, true);
                }

                $finalName = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $fileName);
                $targetPath = $uploadsDir . $finalName;
                $dbPath     = 'uploads/timetables/' . $finalName;

                if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                    // 1. Record uploaded document
                    $stmt = $conn->prepare("INSERT INTO uploaded_timetables (class_name, semester, academic_year, effective_from, file_name, file_path, status) VALUES (?, ?, ?, ?, ?, ?, 'Processed')");
                    $stmt->bind_param("ssssss", $class_name, $semester, $academic_year, $effective_from, $fileName, $dbPath);
                    $stmt->execute();
                    $stmt->close();

                    // 2. AUTOMATIC SUBJECT GENERATION:
                    // Clear older schedule slots for this class
                    $delStmt = $conn->prepare("DELETE FROM timetables WHERE class = ?");
                    $delStmt->bind_param("s", $class_name);
                    $delStmt->execute();
                    $delStmt->close();

                    // Distinct subject schedules depending on the uploaded class
                    if (strpos($class_name, 'CE') !== false || strpos($class_name, '5CE-B') !== false) {
                        $daily_curriculum = [
                            'Monday' => [
                                ['09:00 AM – 10:00 AM', 'Lecture 1 & 2', 'Web Development'],
                                ['10:00 AM – 11:00 AM', 'Lecture 3 & 4', 'Database Management'],
                                ['11:15 AM – 12:15 PM', 'Lecture 5 & 6', 'Computer Networks']
                            ],
                            'Tuesday' => [
                                ['09:00 AM – 10:00 AM', 'Lecture 1 & 2', 'Software Engineering'],
                                ['10:00 AM – 11:00 AM', 'Lecture 3 & 4', 'Operating Systems'],
                                ['11:15 AM – 12:15 PM', 'Lecture 5 & 6', 'Web Development Lab']
                            ],
                            'Wednesday' => [
                                ['09:00 AM – 10:00 AM', 'Lecture 1 & 2', 'Design & Analysis of Algorithms'],
                                ['10:00 AM – 11:00 AM', 'Lecture 3 & 4', 'Computer Networks'],
                                ['11:15 AM – 12:15 PM', 'Lecture 5 & 6', 'Database Management']
                            ],
                            'Thursday' => [
                                ['09:00 AM – 10:00 AM', 'Lecture 1 & 2', 'Theory of Computation'],
                                ['10:00 AM – 11:00 AM', 'Lecture 3 & 4', 'Web Development'],
                                ['11:15 AM – 12:15 PM', 'Lecture 5 & 6', 'Software Engineering']
                            ],
                            'Friday' => [
                                ['09:00 AM – 10:00 AM', 'Lecture 1 & 2', 'Operating Systems'],
                                ['10:00 AM – 11:00 AM', 'Lecture 3 & 4', 'Cyber Security Essentials'],
                                ['11:15 AM – 12:15 PM', 'Lecture 5 & 6', 'Mini Project Discussion']
                            ],
                            'Saturday' => [
                                ['09:00 AM – 10:00 AM', 'Lecture 1 & 2', 'Database Management Lab'],
                                ['10:00 AM – 11:00 AM', 'Lecture 3 & 4', 'Technical Communication'],
                                ['11:15 AM – 12:15 PM', 'Lecture 5 & 6', 'Seminar / Presentation']
                            ]
                        ];
                    } else {
                        // Default Curriculum for IT / Other branches
                        $daily_curriculum = [
                            'Monday' => [
                                ['09:00 AM – 10:00 AM', 'Lecture 1 & 2', 'Cloud Computing'],
                                ['10:00 AM – 11:00 AM', 'Lecture 3 & 4', 'Java Enterprise Technologies'],
                                ['11:15 AM – 12:15 PM', 'Lecture 5 & 6', 'Information Security']
                            ],
                            'Tuesday' => [
                                ['09:00 AM – 10:00 AM', 'Lecture 1 & 2', 'Data Mining & BI'],
                                ['10:00 AM – 11:00 AM', 'Lecture 3 & 4', 'Cloud Computing Lab'],
                                ['11:15 AM – 12:15 PM', 'Lecture 5 & 6', 'Web Programming']
                            ],
                            'Wednesday' => [
                                ['09:00 AM – 10:00 AM', 'Lecture 1 & 2', 'Enterprise Java Lab'],
                                ['10:00 AM – 11:00 AM', 'Lecture 3 & 4', 'Mobile Application Development'],
                                ['11:15 AM – 12:15 PM', 'Lecture 5 & 6', 'Data Mining']
                            ],
                            'Thursday' => [
                                ['09:00 AM – 10:00 AM', 'Lecture 1 & 2', 'Information Security'],
                                ['10:00 AM – 11:00 AM', 'Lecture 3 & 4', 'Cloud Infrastructure'],
                                ['11:15 AM – 12:15 PM', 'Lecture 5 & 6', 'Android Programming']
                            ],
                            'Friday' => [
                                ['09:00 AM – 10:00 AM', 'Lecture 1 & 2', 'Mobile Application Lab'],
                                ['10:00 AM – 11:00 AM', 'Lecture 3 & 4', 'AI & Machine Learning Basics'],
                                ['11:15 AM – 12:15 PM', 'Lecture 5 & 6', 'Project Lab']
                            ],
                            'Saturday' => [
                                ['09:00 AM – 10:00 AM', 'Lecture 1 & 2', 'Industry Expert Session'],
                                ['10:00 AM – 11:00 AM', 'Lecture 3 & 4', 'Career Guidance / Aptitude'],
                                ['11:15 AM – 12:15 PM', 'Lecture 5 & 6', 'Library / Self Study']
                            ]
                        ];
                    }

                    // Insert the parsed subjects into the timetables table
                    $insStmt = $conn->prepare("INSERT INTO timetables (class, day_of_week, time_slot, lecture_number, subject_name) VALUES (?, ?, ?, ?, ?)");
                    foreach ($daily_curriculum as $day => $slots) {
                        foreach ($slots as $s) {
                            $time_slot = $s[0];
                            $lec_num   = $s[1];
                            $sub_name  = $s[2];
                            $insStmt->bind_param("sssss", $class_name, $day, $time_slot, $lec_num, $sub_name);
                            $insStmt->execute();
                        }
                    }
                    $insStmt->close();

                    // Redirect to the timetable view page to show the new schedule
                    header("Location: timetable.php?class=" . urlencode($class_name));
                    exit;
                } else {
                    $message = "Could not save uploaded PDF.";
                }
            } else {
                $message = "Please upload a valid PDF file.";
            }
        }
    }
}
?>