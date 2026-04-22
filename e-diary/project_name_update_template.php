<?php
/**
 * Project Name Update Template
 * 
 * This file contains the replacements needed to change "E-Diary" to "Smart Student Utility Portal"
 * throughout the entire system.
 * 
 * Usage: Apply these find-and-replace operations to all PHP files in the project
 */

// FIND AND REPLACE PATTERNS:

// 1. Basic name changes
"E-Diary" → "Smart Student Utility Portal"
"E-Diary School Management System" → "Smart Student Utility Portal"
"ediary" → "smartstudentportal" (for URLs, database names, etc.)

// 2. File paths and URLs
"e_diary" → "smart_student_portal" (for database names)
"e-diary" → "smart-student-portal" (for URLs)

// 3. Email addresses
"info@e-diary.com" → "info@smartstudentportal.com"
"support@e-diary.com" → "support@smartstudentportal.com"

// 4. Branding text
"E-Diary Platform" → "Smart Student Utility Portal"
"E-Diary System" → "Smart Student Utility Portal"

// FILES THAT NEED UPDATING:
// - All PHP files in admin/, teacher/, parent/ directories
// - login.php
// - index.php (original homepage)
// - Any README files
// - Database configuration files
// - Any documentation files

// EXAMPLE CODE CHANGES:

// Before:
// define('APP_NAME', 'E-Diary School Management System');
// <title>E-Diary - Login</title>
// <i class="fas fa-graduation-cap me-2"></i>E-Diary

// After:
// define('APP_NAME', 'Smart Student Utility Portal');
// <title>Smart Student Utility Portal - Login</title>
// <i class="fas fa-graduation-cap me-2"></i>Smart Student Utility Portal

// DATABASE UPDATES:
// - Database name: e_diary → smart_student_portal
// - Table names may need updating if they contain "ediary"
// - Any hardcoded references in stored procedures

// CONFIGURATION UPDATES:
// - APP_URL may need updating if domain changes
// - Email configurations
// - File upload paths (if they contain "ediary")

// IMPORTANT NOTES:
// 1. Always backup files before making bulk changes
// 2. Test each page after updates
// 3. Check for any hardcoded URLs or references
// 4. Update any documentation or README files
// 5. Consider updating the favicon and other assets

// COMPLETED UPDATES:
// ✅ config.php - APP_NAME updated
// ✅ index_professional.php - All references updated
// ⏳ Other files need manual review and updates

echo "Project name update template loaded. Use these patterns to update all files.";
?>
