-- Sample Data for E-Diary School Management System
-- This script creates sample classes, students, and attendance data

-- Insert sample classes
INSERT INTO classes (class_name, section, teacher_id, created_at) VALUES
('Grade 1', 'A', 2, NOW()),
('Grade 1', 'B', 2, NOW()),
('Grade 2', 'A', 3, NOW()),
('Grade 2', 'B', 3, NOW()),
('Grade 3', 'A', 2, NOW()),
('Grade 3', 'B', 3, NOW()),
('Grade 4', 'A', 2, NOW()),
('Grade 4', 'B', 3, NOW()),
('Grade 5', 'A', 2, NOW()),
('Grade 5', 'B', 3, NOW());

-- Insert sample students for each class
-- Grade 1-A Students
INSERT INTO students (name, email, roll_number, class_id, parent_id, date_of_birth, gender, address, phone, admission_date) VALUES
('Ahmed Khan', 'ahmed.khan@email.com', 'G1A001', 1, 4, '2018-03-15', 'male', '123 Main Street, City', '03123456789', '2024-04-01'),
('Fatima Ali', 'fatima.ali@email.com', 'G1A002', 1, 5, '2018-05-22', 'female', '456 Park Avenue, City', '03234567890', '2024-04-01'),
('Muhammad Hassan', 'muhammad.hassan@email.com', 'G1A003', 1, 4, '2018-07-10', 'male', '789 School Road, City', '03345678901', '2024-04-01'),
('Ayesha Malik', 'ayesha.malik@email.com', 'G1A004', 1, 5, '2018-09-18', 'female', '321 Garden Street, City', '03456789012', '2024-04-01'),
('Usman Ahmed', 'usman.ahmed@email.com', 'G1A005', 1, 4, '2018-11-25', 'male', '654 Market Lane, City', '03567890123', '2024-04-01');

-- Grade 1-B Students
INSERT INTO students (name, email, roll_number, class_id, parent_id, date_of_birth, gender, address, phone, admission_date) VALUES
('Zara Siddiqui', 'zara.siddiqui@email.com', 'G1B001', 2, 4, '2018-02-28', 'female', '111 College Road, City', '03678901234', '2024-04-01'),
('Ali Raza', 'ali.raza@email.com', 'G1B002', 2, 5, '2018-04-12', 'male', '222 University Avenue, City', '03789012345', '2024-04-01'),
('Sara Khan', 'sara.khan@email.com', 'G1B003', 2, 4, '2018-06-20', 'female', '333 Library Street, City', '03890123456', '2024-04-01'),
('Bilal Ahmed', 'bilal.ahmed@email.com', 'G1B004', 2, 5, '2018-08-08', 'male', '444 Sports Complex, City', '03901234567', '2024-04-01'),
('Mariam Yousuf', 'mariam.yousuf@email.com', 'G1B005', 2, 4, '2018-10-15', 'female', '555 Hospital Road, City', '03012345678', '2024-04-01');

-- Grade 2-A Students
INSERT INTO students (name, email, roll_number, class_id, parent_id, date_of_birth, gender, address, phone, admission_date) VALUES
('Hamza Ali', 'hamza.ali@email.com', 'G2A001', 3, 5, '2017-01-20', 'male', '777 Business Park, City', '03123456789', '2024-04-01'),
('Khadija Khan', 'khadija.khan@email.com', 'G2A002', 3, 4, '2017-03-25', 'female', '888 Shopping Mall, City', '03234567890', '2024-04-01'),
('Yousaf Malik', 'yousaf.malik@email.com', 'G2A003', 3, 5, '2017-05-30', 'male', '999 Tech Hub, City', '03345678901', '2024-04-01'),
('Zainab Hassan', 'zainab.hassan@email.com', 'G2A004', 3, 4, '2017-07-15', 'female', '101 Innovation Center, City', '03456789012', '2024-04-01'),
('Tariq Ahmed', 'tariq.ahmed@email.com', 'G2A005', 3, 5, '2017-09-10', 'male', '202 Science Park, City', '03567890123', '2024-04-01');

-- Grade 2-B Students
INSERT INTO students (name, email, roll_number, class_id, parent_id, date_of_birth, gender, address, phone, admission_date) VALUES
('Nadia Raza', 'nadra.raza@email.com', 'G2B001', 4, 4, '2017-02-14', 'female', '303 Research Lab, City', '03678901234', '2024-04-01'),
('Faisal Khan', 'faisal.khan@email.com', 'G2B002', 4, 5, '2017-04-28', 'male', '404 Development Center, City', '03789012345', '2024-04-01'),
('Sana Ali', 'sana.ali@email.com', 'G2B003', 4, 4, '2017-06-12', 'female', '505 Startup Hub, City', '03890123456', '2024-04-01'),
('Imran Siddiqui', 'imran.siddiqui@email.com', 'G2B004', 4, 5, '2017-08-20', 'male', '606 Business Tower, City', '03901234567', '2024-04-01'),
('Ayesha Yousuf', 'ayesha.yousuf@email.com', 'G2B005', 4, 4, '2017-10-05', 'female', '707 Corporate Plaza, City', '03012345678', '2024-04-01');

-- Grade 3-A Students
INSERT INTO students (name, email, roll_number, class_id, parent_id, date_of_birth, gender, address, phone, admission_date) VALUES
('Rizwan Ahmed', 'rizwan.ahmed@email.com', 'G3A001', 5, 5, '2016-01-10', 'male', '808 Financial District, City', '03123456789', '2024-04-01'),
('Hina Malik', 'hina.malik@email.com', 'G3A002', 5, 4, '2016-03-22', 'female', '909 Trade Center, City', '03234567890', '2024-04-01'),
('Junaid Khan', 'junaid.khan@email.com', 'G3A003', 5, 5, '2016-05-18', 'male', '101 Commerce Street, City', '03345678901', '2024-04-01'),
('Sobia Ali', 'sobia.ali@email.com', 'G3A004', 5, 4, '2016-07-25', 'female', '202 Market Square, City', '03456789012', '2024-04-01'),
('Kamran Hassan', 'kamran.hassan@email.com', 'G3A005', 5, 5, '2016-09-30', 'male', '303 Business Avenue, City', '03567890123', '2024-04-01');

-- Grade 3-B Students
INSERT INTO students (name, email, roll_number, class_id, parent_id, date_of_birth, gender, address, phone, admission_date) VALUES
('Farah Raza', 'farah.raza@email.com', 'G3B001', 6, 4, '2016-02-15', 'female', '404 Industrial Zone, City', '03678901234', '2024-04-01'),
('Waqar Khan', 'waqar.khan@email.com', 'G3B002', 6, 5, '2016-04-20', 'male', '505 Factory Area, City', '03789012345', '2024-04-01'),
('Nadia Siddiqui', 'nadia.siddiqui@email.com', 'G3B003', 6, 4, '2016-06-28', 'female', '606 Warehouse District, City', '03890123456', '2024-04-01'),
('Salman Ali', 'salman.ali@email.com', 'G3B004', 6, 5, '2016-08-12', 'male', '707 Logistics Center, City', '03901234567', '2024-04-01'),
('Tahira Yousuf', 'tahira.yousuf@email.com', 'G3B005', 6, 4, '2016-10-08', 'female', '808 Transport Hub, City', '03012345678', '2024-04-01');

-- Grade 4-A Students
INSERT INTO students (name, email, roll_number, class_id, parent_id, date_of_birth, gender, address, phone, admission_date) VALUES
('Adnan Ahmed', 'adnan.ahmed@email.com', 'G4A001', 7, 5, '2015-01-05', 'male', '909 Tech Park, City', '03123456789', '2024-04-01'),
('Rubina Malik', 'rubina.malik@email.com', 'G4A002', 7, 4, '2015-03-15', 'female', '101 Software City, City', '03234567890', '2024-04-01'),
('Fahad Khan', 'fahad.khan@email.com', 'G4A003', 7, 5, '2015-05-25', 'male', '202 IT Plaza, City', '03345678901', '2024-04-01'),
('Saima Ali', 'saima.ali@email.com', 'G4A004', 7, 4, '2015-07-30', 'female', '303 Digital Hub, City', '03456789012', '2024-04-01'),
('Naveed Hassan', 'naveed.hassan@email.com', 'G4A005', 7, 5, '2015-09-20', 'male', '404 Cyber Center, City', '03567890123', '2024-04-01');

-- Grade 4-B Students
INSERT INTO students (name, email, roll_number, class_id, parent_id, date_of_birth, gender, address, phone, admission_date) VALUES
('Parveen Raza', 'parveen.raza@email.com', 'G4B001', 8, 4, '2015-02-10', 'female', '505 Network Zone, City', '03678901234', '2024-04-01'),
('Arif Khan', 'arif.khan@email.com', 'G4B002', 8, 5, '2015-04-18', 'male', '606 Data Center, City', '03789012345', '2024-04-01'),
('Shabana Siddiqui', 'shabana.siddiqui@email.com', 'G4B003', 8, 4, '2015-06-22', 'female', '707 Cloud Campus, City', '03890123456', '2024-04-01'),
('Zahoor Ali', 'zahoor.ali@email.com', 'G4B004', 8, 5, '2015-08-08', 'male', '808 Server Farm, City', '03901234567', '2024-04-01'),
('Gulshan Yousuf', 'gulshan.yousuf@email.com', 'G4B005', 8, 4, '2015-10-12', 'female', '909 Storage Area, City', '03012345678', '2024-04-01');

-- Grade 5-A Students
INSERT INTO students (name, email, roll_number, class_id, parent_id, date_of_birth, gender, address, phone, admission_date) VALUES
('Tariq Ahmed', 'tariq.ahmed@email.com', 'G5A001', 9, 5, '2014-01-12', 'male', '101 Admin Block, City', '03123456789', '2024-04-01'),
('Nazia Khan', 'nazia.khan@email.com', 'G5A002', 9, 4, '2014-03-20', 'female', '202 Management Office, City', '03234567890', '2024-04-01'),
('Irfan Malik', 'irfan.malik@email.com', 'G5A003', 9, 5, '2014-05-28', 'male', '303 Executive Suite, City', '03345678901', '2024-04-01'),
('Sadia Ali', 'sadia.ali@email.com', 'G5A004', 9, 4, '2014-07-15', 'female', '404 Director Office, City', '03456789012', '2024-04-01'),
('Mujeeb Hassan', 'mujeeb.hassan@email.com', 'G5A005', 9, 5, '2014-09-25', 'male', '505 Conference Room, City', '03567890123', '2024-04-01');

-- Grade 5-B Students
INSERT INTO students (name, email, roll_number, class_id, parent_id, date_of_birth, gender, address, phone, admission_date) VALUES
('Zeenat Raza', 'zeenat.raza@email.com', 'G5B001', 10, 4, '2014-02-08', 'female', '606 Reception Area, City', '03678901234', '2024-04-01'),
('Akhtar Khan', 'akhtar.khan@email.com', 'G5B002', 10, 5, '2014-04-16', 'male', '707 Waiting Hall, City', '03789012345', '2024-04-01'),
('Zahida Siddiqui', 'zahida.siddiqui@email.com', 'G5B003', 10, 4, '2014-06-24', 'female', '808 Visitor Lounge, City', '03890123456', '2024-04-01'),
('Abdul Ali', 'abdul.ali@email.com', 'G5B004', 10, 5, '2014-08-10', 'male', '909 Meeting Room, City', '03901234567', '2024-04-01'),
('Khadija Yousuf', 'khadija.yousuf@email.com', 'G5B005', 10, 4, '2014-10-18', 'female', '101 Seminar Hall, City', '03012345678', '2024-04-01');

-- Insert sample attendance data for today (2026-04-11)
-- Grade 1-A Attendance
INSERT INTO attendance (student_id, class_id, date, status, marked_by, remarks) VALUES
(1, 1, '2026-04-11', 'present', 2, 'On time'),
(2, 1, '2026-04-11', 'present', 2, 'On time'),
(3, 1, '2026-04-11', 'late', 2, '5 minutes late'),
(4, 1, '2026-04-11', 'present', 2, 'On time'),
(5, 1, '2026-04-11', 'absent', 2, 'Sick leave');

-- Grade 1-B Attendance
INSERT INTO attendance (student_id, class_id, date, status, marked_by, remarks) VALUES
(6, 2, '2026-04-11', 'present', 2, 'On time'),
(7, 2, '2026-04-11', 'present', 2, 'On time'),
(8, 2, '2026-04-11', 'present', 2, 'On time'),
(9, 2, '2026-04-11', 'excused', 2, 'Medical appointment'),
(10, 2, '2026-04-11', 'present', 2, 'On time');

-- Grade 2-A Attendance
INSERT INTO attendance (student_id, class_id, date, status, marked_by, remarks) VALUES
(11, 3, '2026-04-11', 'present', 3, 'On time'),
(12, 3, '2026-04-11', 'present', 3, 'On time'),
(13, 3, '2026-04-11', 'late', 3, '10 minutes late'),
(14, 3, '2026-04-11', 'present', 3, 'On time'),
(15, 3, '2026-04-11', 'present', 3, 'On time');

-- Grade 2-B Attendance
INSERT INTO attendance (student_id, class_id, date, status, marked_by, remarks) VALUES
(16, 4, '2026-04-11', 'present', 3, 'On time'),
(17, 4, '2026-04-11', 'absent', 3, 'Family emergency'),
(18, 4, '2026-04-11', 'present', 3, 'On time'),
(19, 4, '2026-04-11', 'present', 3, 'On time'),
(20, 4, '2026-04-11', 'present', 3, 'On time');

-- Grade 3-A Attendance
INSERT INTO attendance (student_id, class_id, date, status, marked_by, remarks) VALUES
(21, 5, '2026-04-11', 'present', 2, 'On time'),
(22, 5, '2026-04-11', 'present', 2, 'On time'),
(23, 5, '2026-04-11', 'present', 2, 'On time'),
(24, 5, '2026-04-11', 'late', 2, '3 minutes late'),
(25, 5, '2026-04-11', 'present', 2, 'On time');

-- Grade 3-B Attendance
INSERT INTO attendance (student_id, class_id, date, status, marked_by, remarks) VALUES
(26, 6, '2026-04-11', 'present', 3, 'On time'),
(27, 6, '2026-04-11', 'present', 3, 'On time'),
(28, 6, '2026-04-11', 'present', 3, 'On time'),
(29, 6, '2026-04-11', 'present', 3, 'On time'),
(30, 6, '2026-04-11', 'excused', 3, 'School activity');

-- Grade 4-A Attendance
INSERT INTO attendance (student_id, class_id, date, status, marked_by, remarks) VALUES
(31, 7, '2026-04-11', 'present', 2, 'On time'),
(32, 7, '2026-04-11', 'present', 2, 'On time'),
(33, 7, '2026-04-11', 'present', 2, 'On time'),
(34, 7, '2026-04-11', 'present', 2, 'On time'),
(35, 7, '2026-04-11', 'late', 2, '7 minutes late');

-- Grade 4-B Attendance
INSERT INTO attendance (student_id, class_id, date, status, marked_by, remarks) VALUES
(36, 8, '2026-04-11', 'present', 3, 'On time'),
(37, 8, '2026-04-11', 'present', 3, 'On time'),
(38, 8, '2026-04-11', 'absent', 3, 'Unwell'),
(39, 8, '2026-04-11', 'present', 3, 'On time'),
(40, 8, '2026-04-11', 'present', 3, 'On time');

-- Grade 5-A Attendance
INSERT INTO attendance (student_id, class_id, date, status, marked_by, remarks) VALUES
(41, 9, '2026-04-11', 'present', 2, 'On time'),
(42, 9, '2026-04-11', 'present', 2, 'On time'),
(43, 9, '2026-04-11', 'present', 2, 'On time'),
(44, 9, '2026-04-11', 'present', 2, 'On time'),
(45, 9, '2026-04-11', 'present', 2, 'On time');

-- Grade 5-B Attendance
INSERT INTO attendance (student_id, class_id, date, status, marked_by, remarks) VALUES
(46, 10, '2026-04-11', 'present', 3, 'On time'),
(47, 10, '2026-04-11', 'late', 3, '4 minutes late'),
(48, 10, '2026-04-11', 'present', 3, 'On time'),
(49, 10, '2026-04-11', 'present', 3, 'On time'),
(50, 10, '2026-04-11', 'present', 3, 'On time');

-- Insert some historical attendance data for the past week
-- Yesterday's attendance (2026-04-10)
INSERT INTO attendance (student_id, class_id, date, status, marked_by, remarks) VALUES
(1, 1, '2026-04-10', 'present', 2, 'On time'),
(2, 1, '2026-04-10', 'present', 2, 'On time'),
(3, 1, '2026-04-10', 'present', 2, 'On time'),
(4, 1, '2026-04-10', 'absent', 2, 'Sick'),
(5, 1, '2026-04-10', 'present', 2, 'On time');

-- Day before yesterday (2026-04-09)
INSERT INTO attendance (student_id, class_id, date, status, marked_by, remarks) VALUES
(1, 1, '2026-04-09', 'present', 2, 'On time'),
(2, 1, '2026-04-09', 'late', 2, '2 minutes late'),
(3, 1, '2026-04-09', 'present', 2, 'On time'),
(4, 1, '2026-04-09', 'present', 2, 'On time'),
(5, 1, '2026-04-09', 'present', 2, 'On time');

-- Update teacher assignments to classes
UPDATE classes SET teacher_id = 2 WHERE id IN (1, 2, 5, 7, 9); -- Ms. Sarah Johnson
UPDATE classes SET teacher_id = 3 WHERE id IN (3, 4, 6, 8, 10); -- Mr. John Smith

-- Display summary
SELECT 'Sample data created successfully!' as message;
SELECT COUNT(*) as total_classes FROM classes;
SELECT COUNT(*) as total_students FROM students;
SELECT COUNT(*) as total_attendance_records FROM attendance;
SELECT class_name, section, COUNT(s.id) as student_count 
FROM classes c 
LEFT JOIN students s ON c.id = s.class_id 
GROUP BY c.id 
ORDER BY c.class_name, c.section;
