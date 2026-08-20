<?php
header("Content-Type: application/json");
$conn = include 'db_config.php';

// Check request method
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $class = $_POST['class'] ?? '';
        $raw_roll_nos = trim($_POST['roll_nos'] ?? '');
        
        // Lectures are sent as a JSON string from Flutter, decode them into an array
        $lectures_json = $_POST['lectures'] ?? '[]';
        $lectures = json_decode($lectures_json, true);

        if (!empty($class) && !empty($lectures) && !empty($raw_roll_nos)) {
            $lecture_number = implode(', ', $lectures);

            // Split input by commas, spaces, or newlines
            $roll_array = preg_split('/[\s,]+/', $raw_roll_nos);
            $roll_array = array_filter(array_unique($roll_array));

            $added_count = 0;
            $not_found = [];
            $already_marked = [];

            foreach ($roll_array as $roll_no) {
                $roll_no = trim($roll_no);
                if (empty($roll_no)) continue;

                // Check student existence
                $stmt = $conn->prepare("SELECT name FROM students WHERE class = ? AND roll_no = ?");
                $stmt->bind_param("ss", $class, $roll_no);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($row = $result->fetch_assoc()) {
                    $student_name = $row['name'];
                    $stmt->close();

                    // Check if already marked today
                    $checkStmt = $conn->prepare("SELECT id FROM absences WHERE class = ? AND lecture_number = ? AND roll_no = ? AND DATE(created_at) = CURDATE()");
                    $checkStmt->bind_param("sss", $class, $lecture_number, $roll_no);
                    $checkStmt->execute();
                    $checkResult = $checkStmt->get_result();

                    if ($checkResult->num_rows > 0) {
                        $already_marked[] = $roll_no;
                    } else {
                        $insertStmt = $conn->prepare("INSERT INTO absences (class, lecture_number, roll_no, student_name) VALUES (?, ?, ?, ?)");
                        $insertStmt->bind_param("ssss", $class, $lecture_number, $roll_no, $student_name);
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

            // Build response message
            $msg_parts = [];
            if ($added_count > 0) $msg_parts[] = "$added_count added successfully.";
            if (!empty($not_found)) $msg_parts[] = "Not found: " . implode(', ', $not_found);
            if (!empty($already_marked)) $msg_parts[] = "Already marked: " . implode(', ', $already_marked);

            echo json_encode([
                "success" => true,
                "message" => implode(' | ', $msg_parts)
            ]);
            exit;
        } else {
            echo json_encode(["success" => false, "message" => "Please fill all fields and select lectures."]);
            exit;
        }
    }
}

echo json_encode(["success" => false, "message" => "Invalid request."]);
?>