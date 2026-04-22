<?php
require_once 'config.php';

echo "<h2>Creating Sample Data for E-Diary School Management System</h2>";

try {
    // Clear existing sample data first
    $pdo->exec("DELETE FROM attendance WHERE date >= '2026-04-01'");
    $pdo->exec("DELETE FROM students WHERE roll_number LIKE 'G%'");
    $pdo->exec("DELETE FROM classes WHERE class_name LIKE 'Grade%'");
    
    echo "<p style='color: green;'>Cleared existing sample data</p>";
    
    // Insert sample classes
    $stmt = $pdo->prepare("INSERT INTO classes (class_name, section, teacher_id, created_at) VALUES (?, ?, ?, NOW())");
    
    $classes = [
        ['Grade 1', 'A', 2],
        ['Grade 2', 'A', 3],
        ['Grade 3', 'A', 2],
        ['Grade 4', 'A', 3],
        ['Grade 5', 'A', 2]
    ];
    
    $class_ids = [];
    foreach ($classes as $class) {
        $stmt->execute($class);
        $class_ids[$class[0] . ' ' . $class[1]] = $pdo->lastInsertId();
    }
    
    echo "<p style='color: green;'>Created " . count($classes) . " classes</p>";
    
    // Insert sample students
    $stmt = $pdo->prepare("
        INSERT INTO students (name, email, roll_number, class_id, parent_id, date_of_birth, gender, address, phone, admission_date) 
        VALUES (?, ?, ?, ?, NULL, ?, ?, ?, ?, ?)
    ");
    
    $students = [
        // Grade 1-A Students
        ['Ahmed Khan', 'ahmed.khan@email.com', 'G1A001', $class_ids['Grade 1 A'], '2018-03-15', 'male', '123 Main Street, City', '03123456789', '2024-04-01'],
        ['Fatima Ali', 'fatima.ali@email.com', 'G1A002', $class_ids['Grade 1 A'], '2018-05-22', 'female', '456 Park Avenue, City', '03234567890', '2024-04-01'],
        ['Muhammad Hassan', 'muhammad.hassan@email.com', 'G1A003', $class_ids['Grade 1 A'], '2018-07-10', 'male', '789 School Road, City', '03345678901', '2024-04-01'],
        ['Ayesha Malik', 'ayesha.malik@email.com', 'G1A004', $class_ids['Grade 1 A'], '2018-09-18', 'female', '321 Garden Street, City', '03456789012', '2024-04-01'],
        ['Usman Ahmed', 'usman.ahmed@email.com', 'G1A005', $class_ids['Grade 1 A'], '2018-11-25', 'male', '654 Market Lane, City', '03567890123', '2024-04-01'],
        
        // Grade 2-A Students
        ['Hamza Ali', 'hamza.ali@email.com', 'G2A001', $class_ids['Grade 2 A'], '2017-01-20', 'male', '777 Business Park, City', '03123456789', '2024-04-01'],
        ['Khadija Khan', 'khadija.khan@email.com', 'G2A002', $class_ids['Grade 2 A'], '2017-03-25', 'female', '888 Shopping Mall, City', '03234567890', '2024-04-01'],
        ['Yousaf Malik', 'yousaf.malik@email.com', 'G2A003', $class_ids['Grade 2 A'], '2017-05-30', 'male', '999 Tech Hub, City', '03345678901', '2024-04-01'],
        ['Zainab Hassan', 'zainab.hassan@email.com', 'G2A004', $class_ids['Grade 2 A'], '2017-07-15', 'female', '101 Innovation Center, City', '03456789012', '2024-04-01'],
        ['Tariq Ahmed', 'tariq.ahmed@email.com', 'G2A005', $class_ids['Grade 2 A'], '2017-09-10', 'male', '202 Science Park, City', '03567890123', '2024-04-01'],
        
        // Grade 3-A Students
        ['Rizwan Ahmed', 'rizwan.ahmed@email.com', 'G3A001', $class_ids['Grade 3 A'], '2016-01-10', 'male', '808 Financial District, City', '03123456789', '2024-04-01'],
        ['Hina Malik', 'hina.malik@email.com', 'G3A002', $class_ids['Grade 3 A'], '2016-03-22', 'female', '909 Trade Center, City', '03234567890', '2024-04-01'],
        ['Junaid Khan', 'junaid.khan@email.com', 'G3A003', $class_ids['Grade 3 A'], '2016-05-18', 'male', '101 Commerce Street, City', '03345678901', '2024-04-01'],
        ['Sobia Ali', 'sobia.ali@email.com', 'G3A004', $class_ids['Grade 3 A'], '2016-07-25', 'female', '202 Market Square, City', '03456789012', '2024-04-01'],
        ['Kamran Hassan', 'kamran.hassan@email.com', 'G3A005', $class_ids['Grade 3 A'], '2016-09-30', 'male', '303 Business Avenue, City', '03567890123', '2024-04-01'],
        
        // Grade 4-A Students
        ['Adnan Ahmed', 'adnan.ahmed@email.com', 'G4A001', $class_ids['Grade 4 A'], '2015-01-05', 'male', '909 Tech Park, City', '03123456789', '2024-04-01'],
        ['Rubina Malik', 'rubina.malik@email.com', 'G4A002', $class_ids['Grade 4 A'], '2015-03-15', 'female', '101 Software City, City', '03234567890', '2024-04-01'],
        ['Fahad Khan', 'fahad.khan@email.com', 'G4A003', $class_ids['Grade 4 A'], '2015-05-25', 'male', '202 IT Plaza, City', '03345678901', '2024-04-01'],
        ['Saima Ali', 'saima.ali@email.com', 'G4A004', $class_ids['Grade 4 A'], '2015-07-30', 'female', '303 Digital Hub, City', '03456789012', '2024-04-01'],
        ['Naveed Hassan', 'naveed.hassan@email.com', 'G4A005', $class_ids['Grade 4 A'], '2015-09-20', 'male', '404 Cyber Center, City', '03567890123', '2024-04-01'],
        
        // Grade 5-A Students
        ['Tariq Ahmed', 'tariq.ahmed2@email.com', 'G5A001', $class_ids['Grade 5 A'], '2014-01-12', 'male', '101 Admin Block, City', '03123456789', '2024-04-01'],
        ['Nazia Khan', 'nazia.khan@email.com', 'G5A002', $class_ids['Grade 5 A'], '2014-03-20', 'female', '202 Management Office, City', '03234567890', '2024-04-01'],
        ['Irfan Malik', 'irfan.malik@email.com', 'G5A003', $class_ids['Grade 5 A'], '2014-05-28', 'male', '303 Executive Suite, City', '03345678901', '2024-04-01'],
        ['Sadia Ali', 'sadia.ali@email.com', 'G5A004', $class_ids['Grade 5 A'], '2014-07-15', 'female', '404 Director Office, City', '03456789012', '2024-04-01'],
        ['Mujeeb Hassan', 'mujeeb.hassan@email.com', 'G5A005', $class_ids['Grade 5 A'], '2014-09-25', 'male', '505 Conference Room, City', '03567890123', '2024-04-01']
    ];
    
    $student_count = 0;
    foreach ($students as $student) {
        try {
            $stmt->execute($student);
            $student_count++;
        } catch(PDOException $e) {
            echo "<p style='color: orange;'>Warning: " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<p style='color: green;'>Created $student_count students</p>";
    
    // Get student IDs for attendance
    $student_ids = [];
    $stmt = $pdo->query("SELECT id, roll_number FROM students WHERE roll_number LIKE 'G%'");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $student_ids[$row['roll_number']] = $row['id'];
    }
    
    // Insert attendance data for today (2026-04-11)
    $stmt = $pdo->prepare("
        INSERT INTO attendance (student_id, class_id, date, status, marked_by, remarks) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    $attendance_data = [
        // Grade 1-A Attendance
        [$student_ids['G1A001'], $class_ids['Grade 1 A'], '2026-04-11', 'present', 2, 'On time'],
        [$student_ids['G1A002'], $class_ids['Grade 1 A'], '2026-04-11', 'present', 2, 'On time'],
        [$student_ids['G1A003'], $class_ids['Grade 1 A'], '2026-04-11', 'late', 2, '5 minutes late'],
        [$student_ids['G1A004'], $class_ids['Grade 1 A'], '2026-04-11', 'present', 2, 'On time'],
        [$student_ids['G1A005'], $class_ids['Grade 1 A'], '2026-04-11', 'absent', 2, 'Sick leave'],
        
        // Grade 2-A Attendance
        [$student_ids['G2A001'], $class_ids['Grade 2 A'], '2026-04-11', 'present', 3, 'On time'],
        [$student_ids['G2A002'], $class_ids['Grade 2 A'], '2026-04-11', 'present', 3, 'On time'],
        [$student_ids['G2A003'], $class_ids['Grade 2 A'], '2026-04-11', 'late', 3, '10 minutes late'],
        [$student_ids['G2A004'], $class_ids['Grade 2 A'], '2026-04-11', 'present', 3, 'On time'],
        [$student_ids['G2A005'], $class_ids['Grade 2 A'], '2026-04-11', 'present', 3, 'On time'],
        
        // Grade 3-A Attendance
        [$student_ids['G3A001'], $class_ids['Grade 3 A'], '2026-04-11', 'present', 2, 'On time'],
        [$student_ids['G3A002'], $class_ids['Grade 3 A'], '2026-04-11', 'present', 2, 'On time'],
        [$student_ids['G3A003'], $class_ids['Grade 3 A'], '2026-04-11', 'present', 2, 'On time'],
        [$student_ids['G3A004'], $class_ids['Grade 3 A'], '2026-04-11', 'late', 2, '3 minutes late'],
        [$student_ids['G3A005'], $class_ids['Grade 3 A'], '2026-04-11', 'present', 2, 'On time'],
        
        // Grade 4-A Attendance
        [$student_ids['G4A001'], $class_ids['Grade 4 A'], '2026-04-11', 'present', 3, 'On time'],
        [$student_ids['G4A002'], $class_ids['Grade 4 A'], '2026-04-11', 'present', 3, 'On time'],
        [$student_ids['G4A003'], $class_ids['Grade 4 A'], '2026-04-11', 'present', 3, 'On time'],
        [$student_ids['G4A004'], $class_ids['Grade 4 A'], '2026-04-11', 'present', 3, 'On time'],
        [$student_ids['G4A005'], $class_ids['Grade 4 A'], '2026-04-11', 'late', 3, '7 minutes late'],
        
        // Grade 5-A Attendance
        [$student_ids['G5A001'], $class_ids['Grade 5 A'], '2026-04-11', 'present', 2, 'On time'],
        [$student_ids['G5A002'], $class_ids['Grade 5 A'], '2026-04-11', 'present', 2, 'On time'],
        [$student_ids['G5A003'], $class_ids['Grade 5 A'], '2026-04-11', 'present', 2, 'On time'],
        [$student_ids['G5A004'], $class_ids['Grade 5 A'], '2026-04-11', 'present', 2, 'On time'],
        [$student_ids['G5A005'], $class_ids['Grade 5 A'], '2026-04-11', 'present', 2, 'On time']
    ];
    
    $attendance_count = 0;
    foreach ($attendance_data as $attendance) {
        try {
            $stmt->execute($attendance);
            $attendance_count++;
        } catch(PDOException $e) {
            echo "<p style='color: orange;'>Warning: " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<p style='color: green;'>Created $attendance_count attendance records for today</p>";
    
    // Display summary
    echo "<h3>Sample Data Summary:</h3>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as total_classes FROM classes WHERE class_name LIKE 'Grade%'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>Total Classes:</strong> " . $result['total_classes'] . "</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as total_students FROM students WHERE roll_number LIKE 'G%'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>Total Students:</strong> " . $result['total_students'] . "</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as total_attendance FROM attendance WHERE date = '2026-04-11'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>Today's Attendance Records:</strong> " . $result['total_attendance'] . "</p>";
    
    echo "<h3>Class Details:</h3>";
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse; margin-top: 10px;'>";
    echo "<tr><th>Class</th><th>Section</th><th>Students</th><th>Teacher</th></tr>";
    
    $stmt = $pdo->query("
        SELECT c.class_name, c.section, COUNT(s.id) as student_count, u.name as teacher_name
        FROM classes c 
        LEFT JOIN students s ON c.id = s.class_id 
        LEFT JOIN users u ON c.teacher_id = u.id
        WHERE c.class_name LIKE 'Grade%'
        GROUP BY c.id 
        ORDER BY c.class_name, c.section
    ");
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['class_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['section']) . "</td>";
        echo "<td>" . $row['student_count'] . "</td>";
        echo "<td>" . htmlspecialchars($row['teacher_name']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>Test Links:</h3>";
    echo "<p><a href='teacher/attendance.php?class=" . $class_ids['Grade 1 A'] . "&date=2026-04-11' target='_blank'>Test Grade 1-A Attendance</a></p>";
    echo "<p><a href='teacher/attendance.php?class=" . $class_ids['Grade 2 A'] . "&date=2026-04-11' target='_blank'>Test Grade 2-A Attendance</a></p>";
    echo "<p><a href='teacher/attendance.php?class=" . $class_ids['Grade 3 A'] . "&date=2026-04-11' target='_blank'>Test Grade 3-A Attendance</a></p>";
    
    echo "<p style='color: green; font-weight: bold;'>Sample data created successfully! You can now test the attendance system.</p>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
