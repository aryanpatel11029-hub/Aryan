USE attendance;

CREATE TABLE IF NOT EXISTS timetables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class VARCHAR(20) NOT NULL,
    day_of_week VARCHAR(20) NOT NULL,
    lecture_number VARCHAR(100) NOT NULL,
    subject_name VARCHAR(150) NOT NULL,
    time_slot VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
