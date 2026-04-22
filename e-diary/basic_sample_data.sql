-- Basic Sample Data for E-Diary School Management System
-- This creates minimal sample data that works with existing constraints

-- First, let's see what classes already exist
SELECT 'Existing classes:' as info;
SELECT id, class_name, section FROM classes;

-- Insert sample classes if they don't exist
INSERT IGNORE INTO classes (class_name, section, teacher_id, created_at) VALUES
('Grade 1', 'A', 2, NOW()),
('Grade 2', 'A', 3, NOW()),
('Grade 3', 'A', 2, NOW());

-- Insert sample students (using NULL for parent_id to avoid constraint issues)
INSERT INTO students (name, email, roll_number, class_id, parent_id, date_of_birth, gender, address, phone, admission_date) VALUES
('Ahmed Khan', 'ahmed.khan@email.com', 'G1A001', (SELECT id FROM classes WHERE class_name = 'Grade 1' AND section = 'A' LIMIT 1), NULL, '2018-03-15', 'male', '123 Main Street, City', '03123456789', '2024-04-01'),
('Fatima Ali', 'fatima.ali@email.com', 'G1A002', (SELECT id FROM classes WHERE class_name = 'Grade 1' AND section = 'A' LIMIT 1), NULL, '2018-05-22', 'female', '456 Park Avenue, City', '03234567890', '2024-04-01'),
('Muhammad Hassan', 'muhammad.hassan@email.com', 'G1A003', (SELECT id FROM classes WHERE class_name = 'Grade 1' AND section = 'A' LIMIT 1), NULL, '2018-07-10', 'male', '789 School Road, City', '03345678901', '2024-04-01'),
('Hamza Ali', 'hamza.ali@email.com', 'G2A001', (SELECT id FROM classes WHERE class_name = 'Grade 2' AND section = 'A' LIMIT 1), NULL, '2017-01-20', 'male', '777 Business Park, City', '03123456789', '2024-04-01'),
('Khadija Khan', 'khadija.khan@email.com', 'G2A002', (SELECT id FROM classes WHERE class_name = 'Grade 2' AND section = 'A' LIMIT 1), NULL, '2017-03-25', 'female', '888 Shopping Mall, City', '03234567890', '2024-04-01'),
('Yousaf Malik', 'yousaf.malik@email.com', 'G2A003', (SELECT id FROM classes WHERE class_name = 'Grade 2' AND section = 'A' LIMIT 1), NULL, '2017-05-30', 'male', '999 Tech Hub, City', '03345678901', '2024-04-01'),
('Rizwan Ahmed', 'rizwan.ahmed@email.com', 'G3A001', (SELECT id FROM classes WHERE class_name = 'Grade 3' AND section = 'A' LIMIT 1), NULL, '2016-01-10', 'male', '808 Financial District, City', '03123456789', '2024-04-01'),
('Hina Malik', 'hina.malik@email.com', 'G3A002', (SELECT id FROM classes WHERE class_name = 'Grade 3' AND section = 'A' LIMIT 1), NULL, '2016-03-22', 'female', '909 Trade Center, City', '03234567890', '2024-04-01'),
('Junaid Khan', 'junaid.khan@email.com', 'G3A003', (SELECT id FROM classes WHERE class_name = 'Grade 3' AND section = 'A' LIMIT 1), NULL, '2016-05-18', 'male', '101 Commerce Street, City', '03345678901', '2024-04-01');

-- Insert attendance for today (2026-04-11)
INSERT INTO attendance (student_id, class_id, date, status, marked_by, remarks) VALUES
((SELECT id FROM students WHERE roll_number = 'G1A001' LIMIT 1), (SELECT id FROM classes WHERE class_name = 'Grade 1' AND section = 'A' LIMIT 1), '2026-04-11', 'present', 2, 'On time'),
((SELECT id FROM students WHERE roll_number = 'G1A002' LIMIT 1), (SELECT id FROM classes WHERE class_name = 'Grade 1' AND section = 'A' LIMIT 1), '2026-04-11', 'present', 2, 'On time'),
((SELECT id FROM students WHERE roll_number = 'G1A003' LIMIT 1), (SELECT id FROM classes WHERE class_name = 'Grade 1' AND section = 'A' LIMIT 1), '2026-04-11', 'late', 2, '5 minutes late'),
((SELECT id FROM students WHERE roll_number = 'G2A001' LIMIT 1), (SELECT id FROM classes WHERE class_name = 'Grade 2' AND section = 'A' LIMIT 1), '2026-04-11', 'present', 3, 'On time'),
((SELECT id FROM students WHERE roll_number = 'G2A002' LIMIT 1), (SELECT id FROM classes WHERE class_name = 'Grade 2' AND section = 'A' LIMIT 1), '2026-04-11', 'absent', 3, 'Sick leave'),
((SELECT id FROM students WHERE roll_number = 'G2A003' LIMIT 1), (SELECT id FROM classes WHERE class_name = 'Grade 2' AND section = 'A' LIMIT 1), '2026-04-11', 'present', 3, 'On time'),
((SELECT id FROM students WHERE roll_number = 'G3A001' LIMIT 1), (SELECT id FROM classes WHERE class_name = 'Grade 3' AND section = 'A' LIMIT 1), '2026-04-11', 'present', 2, 'On time'),
((SELECT id FROM students WHERE roll_number = 'G3A002' LIMIT 1), (SELECT id FROM classes WHERE class_name = 'Grade 3' AND section = 'A' LIMIT 1), '2026-04-11', 'present', 2, 'On time'),
((SELECT id FROM students WHERE roll_number = 'G3A003' LIMIT 1), (SELECT id FROM classes WHERE class_name = 'Grade 3' AND section = 'A' LIMIT 1), '2026-04-11', 'excused', 2, 'School activity');

-- Display summary
SELECT 'Basic sample data created successfully!' as message;
SELECT COUNT(*) as total_classes FROM classes;
SELECT COUNT(*) as total_students FROM students;
SELECT COUNT(*) as total_attendance_records FROM attendance WHERE date = '2026-04-11';

-- Show class details with student counts
SELECT 
    c.id,
    c.class_name, 
    c.section, 
    COUNT(s.id) as student_count,
    t.name as teacher_name
FROM classes c 
LEFT JOIN students s ON c.id = s.class_id 
LEFT JOIN users t ON c.teacher_id = t.id
GROUP BY c.id 
ORDER BY c.class_name, c.section;
