-- ============================================================================
-- BookNest College Library Management System — Development Sample Data
-- ============================================================================
-- Run database/database.sql BEFORE importing this file.
--
-- Development Demo Credentials (verified PHP bcrypt hash for: password)
--   Admin:     admin@booknest.edu           / password
--   Student:   aarav.sharma@college.edu     / password
--   Student:   priya.patel@college.edu      / password
--   Student:   rohan.kulkarni@college.edu   / password
--   Student:   sneha.nair@college.edu       / password
--   Student:   vikram.desai@college.edu     / password
--   Pending:   ananya.joshi@college.edu     / password (Awaiting Admin approval)
--   Pending:   kabir.mehta@college.edu      / password (Awaiting Admin approval)
--   Suspended: dev.verma@college.edu        / password (Suspended account)
--
-- Development only. Never import these accounts into production.
-- ============================================================================

USE `booknest_db`;
SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `role`, `full_name`, `phone`, `status`, `last_login_at`) VALUES
(1, 'admin', 'admin@booknest.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Dr. Meera Deshmukh', NULL, 'active', NOW()),
(2, 'aarav.sharma', 'aarav.sharma@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Aarav Sharma', NULL, 'active', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 'priya.patel', 'priya.patel@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Priya Patel', NULL, 'active', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4, 'rohan.kulkarni', 'rohan.kulkarni@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Rohan Kulkarni', NULL, 'active', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(5, 'sneha.nair', 'sneha.nair@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Sneha Nair', NULL, 'active', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(6, 'vikram.desai', 'vikram.desai@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Vikram Desai', NULL, 'active', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(7, 'ananya.joshi', 'ananya.joshi@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Ananya Joshi', NULL, 'pending', NULL),
(8, 'kabir.mehta', 'kabir.mehta@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Kabir Mehta', NULL, 'pending', NULL),
(9, 'dev.verma', 'dev.verma@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Dev Verma', NULL, 'suspended', DATE_SUB(NOW(), INTERVAL 25 DAY));

INSERT INTO `members` (`id`, `user_id`, `membership_no`, `enrollment_no`, `full_name`, `email`, `phone`, `department`, `course`, `class_year`, `address`, `gender`, `date_of_birth`, `membership_status`, `approved_by`, `approved_at`, `joined_date`, `expiry_date`) VALUES
(1, 2, 'BN-MEM-2025-001', 'ENR2023CS001', 'Aarav Sharma', 'aarav.sharma@college.edu', NULL, 'Computer Science', 'B.Tech Computer Science', 'TY - Sem 6', NULL, 'Male', NULL, 'active', 1, DATE_SUB(NOW(), INTERVAL 180 DAY), DATE_SUB(CURDATE(), INTERVAL 180 DAY), DATE_ADD(CURDATE(), INTERVAL 545 DAY)),
(2, 3, 'BN-MEM-2025-002', 'ENR2023IT014', 'Priya Patel', 'priya.patel@college.edu', NULL, 'Information Technology', 'B.Tech IT', 'TY - Sem 6', NULL, 'Female', NULL, 'active', 1, DATE_SUB(NOW(), INTERVAL 170 DAY), DATE_SUB(CURDATE(), INTERVAL 170 DAY), DATE_ADD(CURDATE(), INTERVAL 555 DAY)),
(3, 4, 'BN-MEM-2025-003', 'ENR2024EC028', 'Rohan Kulkarni', 'rohan.kulkarni@college.edu', NULL, 'Electronics & Telecom', 'B.Tech ENTC', 'SY - Sem 4', NULL, 'Male', NULL, 'active', 1, DATE_SUB(NOW(), INTERVAL 150 DAY), DATE_SUB(CURDATE(), INTERVAL 150 DAY), DATE_ADD(CURDATE(), INTERVAL 575 DAY)),
(4, 5, 'BN-MEM-2025-004', 'ENR2023ME009', 'Sneha Nair', 'sneha.nair@college.edu', NULL, 'Mechanical Engineering', 'B.Tech Mechanical', 'TY - Sem 6', NULL, 'Female', NULL, 'active', 1, DATE_SUB(NOW(), INTERVAL 140 DAY), DATE_SUB(CURDATE(), INTERVAL 140 DAY), DATE_ADD(CURDATE(), INTERVAL 585 DAY)),
(5, 6, 'BN-MEM-2025-005', 'ENR2022BM032', 'Vikram Desai', 'vikram.desai@college.edu', NULL, 'Management Studies', 'MBA', 'Year 2 - Sem 4', NULL, 'Male', NULL, 'active', 1, DATE_SUB(NOW(), INTERVAL 120 DAY), DATE_SUB(CURDATE(), INTERVAL 120 DAY), DATE_ADD(CURDATE(), INTERVAL 245 DAY)),
(6, 7, 'BN-MEM-2025-006', 'ENR2025CS089', 'Ananya Joshi', 'ananya.joshi@college.edu', NULL, 'Computer Science', 'B.Tech Computer Science', 'FY - Sem 2', NULL, 'Female', NULL, 'pending', NULL, NULL, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 730 DAY)),
(7, 8, 'BN-MEM-2025-007', 'ENR2025MA041', 'Kabir Mehta', 'kabir.mehta@college.edu', NULL, 'Applied Sciences', 'B.Sc Mathematics', 'FY - Sem 2', NULL, 'Male', NULL, 'pending', NULL, NULL, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 730 DAY)),
(8, 9, 'BN-MEM-2025-008', 'ENR2023CS064', 'Dev Verma', 'dev.verma@college.edu', NULL, 'Computer Science', 'B.Tech Computer Science', 'TY - Sem 6', NULL, 'Male', NULL, 'suspended', 1, DATE_SUB(NOW(), INTERVAL 200 DAY), DATE_SUB(CURDATE(), INTERVAL 200 DAY), DATE_ADD(CURDATE(), INTERVAL 500 DAY));

INSERT INTO `categories` (`id`, `name`, `slug`, `description`) VALUES
(1, 'Computer Science', 'computer-science', 'Algorithms, operating systems, databases, software architecture, and programming languages.'),
(2, 'Electronics & Circuits', 'electronics-circuits', 'Digital logic, embedded systems, VLSI design, microprocessors, and communication networks.'),
(3, 'Mathematics & Statistics', 'mathematics-statistics', 'Linear algebra, calculus, discrete mathematics, probability theory, and numerical methods.'),
(4, 'Mechanical Engineering', 'mechanical-engineering', 'Thermodynamics, fluid mechanics, CAD/CAM, material science, and manufacturing engineering.'),
(5, 'Management & Economics', 'management-economics', 'Organizational behavior, financial accounting, business strategy, and microeconomics.'),
(6, 'Physics & Sciences', 'physics-sciences', 'Quantum mechanics, electromagnetism, optics, and modern engineering physics.'),
(7, 'Literature & Humanities', 'literature-humanities', 'Classic world literature, technical communication, ethics, and academic writing.'),
(8, 'Competitive & Reference', 'competitive-reference', 'GATE, GRE, aptitude preparation, handbooks, and encyclopedic engineering references.');

INSERT INTO `books` (`id`, `isbn`, `accession_no`, `title`, `author`, `publisher`, `category_id`, `publication_year`, `edition`, `language`, `pages`, `shelf_no`, `description`, `total_copies`, `available_copies`, `status`, `is_featured`, `created_by`) VALUES
(1, '978-0262046305', 'ACC-1001', 'Introduction to Algorithms', 'Thomas H. Cormen, Charles E. Leiserson', 'MIT Press', 1, 2022, '4th Edition', 'English', 1312, 'CS-A1', 'Comprehensive reference covering modern data structures, graph algorithms, dynamic programming, and computational complexity.', 6, 4, 'active', 1, 1),
(2, '978-0132350884', 'ACC-1002', 'Clean Code: A Handbook of Agile Software Craftsmanship', 'Robert C. Martin', 'Prentice Hall', 1, 2008, '1st Edition', 'English', 464, 'CS-A2', 'Practical principles, patterns, and case studies for writing readable, maintainable, and testable production software.', 5, 3, 'active', 1, 1),
(3, '978-1119800361', 'ACC-1003', 'Operating System Concepts', 'Abraham Silberschatz, Peter B. Galvin', 'Wiley', 1, 2021, '10th Edition', 'English', 944, 'CS-A3', 'Core foundations of process management, concurrency, memory allocation, virtual storage, and distributed file systems.', 5, 4, 'active', 1, 1),
(4, '978-0078022159', 'ACC-1004', 'Database System Concepts', 'Abraham Silberschatz, Henry F. Korth', 'McGraw-Hill', 1, 2019, '7th Edition', 'English', 1376, 'CS-A4', 'Authoritative guide to relational algebra, SQL optimization, transaction ACID guarantees, and indexing internals.', 4, 2, 'active', 1, 1),
(5, '978-0133594140', 'ACC-1005', 'Computer Networking: A Top-Down Approach', 'James F. Kurose, Keith W. Ross', 'Pearson', 1, 2020, '8th Edition', 'English', 800, 'CS-B1', 'Modern exploration of application, transport, network, and link layers with hands-on packet analysis.', 4, 3, 'active', 0, 1),
(6, '978-1491950357', 'ACC-1006', 'Designing Data-Intensive Applications', 'Martin Kleppmann', 'O''Reilly Media', 1, 2017, '1st Edition', 'English', 616, 'CS-B2', 'Deep architectural examination of replication, partitioning, consensus, batch and stream data systems.', 3, 1, 'active', 1, 1),
(7, '978-0201633610', 'ACC-1007', 'Design Patterns: Elements of Reusable Object-Oriented Software', 'Erich Gamma, Richard Helm', 'Addison-Wesley', 1, 1994, '1st Edition', 'English', 416, 'CS-B3', 'Classic catalog of 23 creational, structural, and behavioral software design patterns.', 4, 4, 'active', 0, 1),
(8, '978-0134685991', 'ACC-1008', 'Effective Java', 'Joshua Bloch', 'Addison-Wesley', 1, 2018, '3rd Edition', 'English', 412, 'CS-B4', 'Essential best practices for designing robust APIs, generics, lambdas, and concurrent Java applications.', 3, 3, 'active', 0, 1),
(9, '978-0136042594', 'ACC-1009', 'Artificial Intelligence: A Modern Approach', 'Stuart Russell, Peter Norvig', 'Pearson', 1, 2020, '4th Edition', 'English', 1136, 'CS-C1', 'Definitive textbook on intelligent agents, search, probabilistic reasoning, machine learning, and robotics.', 4, 3, 'active', 1, 1),
(10, '978-1492056355', 'ACC-1010', 'Fluent PHP & Modern Web Engineering', 'Josh Lockhart, Cal Evans', 'O''Reilly Media', 1, 2023, '2nd Edition', 'English', 440, 'CS-C2', 'Modern PHP 8 architecture, PDO database security, HTTP middleware, and maintainable web applications.', 5, 5, 'active', 0, 1),
(11, '978-0134549897', 'ACC-2001', 'Digital Design with an Introduction to Verilog HDL', 'M. Morris Mano, Michael D. Ciletti', 'Pearson', 2, 2018, '6th Edition', 'English', 720, 'EC-A1', 'Foundational Boolean algebra, combinational and sequential circuits, and hardware description modeling.', 5, 4, 'active', 0, 1),
(12, '978-0190853464', 'ACC-2002', 'Microelectronic Circuits', 'Adel S. Sedra, Kenneth C. Smith', 'Oxford University Press', 2, 2020, '8th Edition', 'English', 1488, 'EC-A2', 'Thorough analysis of diodes, MOSFETs, BJT amplifiers, operational amplifiers, and analog integrated circuits.', 4, 3, 'active', 1, 1),
(13, '978-0073380650', 'ACC-2003', 'Signals and Systems', 'Alan V. Oppenheim, Alan S. Willsky', 'Pearson', 2, 2015, '2nd Edition', 'English', 960, 'EC-A3', 'Continuous and discrete-time LTI systems, Fourier transforms, Laplace analysis, and sampling theory.', 4, 4, 'active', 0, 1),
(14, '978-0131194021', 'ACC-2004', 'The 8051 Microcontroller and Embedded Systems', 'Muhammad Ali Mazidi', 'Pearson', 2, 2017, '2nd Edition', 'English', 624, 'EC-B1', 'Hands-on interfacing, timers, interrupts, serial communication, and C/Assembly embedded firmware.', 3, 3, 'active', 0, 1),
(15, '978-0980232776', 'ACC-3001', 'Introduction to Linear Algebra', 'Gilbert Strang', 'Wellesley-Cambridge Press', 3, 2016, '5th Edition', 'English', 584, 'MA-A1', 'Vector spaces, orthogonality, eigenvalues, singular value decomposition, and engineering applications.', 6, 5, 'active', 1, 1),
(16, '978-1259676512', 'ACC-3002', 'Discrete Mathematics and Its Applications', 'Kenneth H. Rosen', 'McGraw-Hill', 3, 2019, '8th Edition', 'English', 1072, 'MA-A2', 'Logic, proofs, combinatorics, graph theory, trees, and formal languages for computer scientists.', 5, 4, 'active', 0, 1),
(17, '978-0470458365', 'ACC-3003', 'Advanced Engineering Mathematics', 'Erwin Kreyszig', 'Wiley', 3, 2011, '10th Edition', 'English', 1264, 'MA-A3', 'Ordinary and partial differential equations, vector calculus, complex analysis, and numerical methods.', 6, 6, 'active', 0, 1),
(18, '978-0321795434', 'ACC-3004', 'Probability and Statistics for Engineers', 'Richard A. Johnson', 'Pearson', 3, 2017, '9th Edition', 'English', 576, 'MA-B1', 'Statistical inference, distributions, hypothesis testing, regression, and quality control.', 4, 4, 'active', 0, 1),
(19, '978-1259822674', 'ACC-4001', 'Thermodynamics: An Engineering Approach', 'Yunus A. Cengel, Michael A. Boles', 'McGraw-Hill', 4, 2019, '9th Edition', 'English', 1024, 'ME-A1', 'Energy analysis, entropy, power and refrigeration cycles with rich physical intuition and worked examples.', 5, 4, 'active', 0, 1),
(20, '978-1259696534', 'ACC-4002', 'Fluid Mechanics: Fundamentals and Applications', 'Yunus A. Cengel, John M. Cimbala', 'McGraw-Hill', 4, 2018, '4th Edition', 'English', 1056, 'ME-A2', 'Fluid statics, Bernoulli equation, Navier-Stokes equations, pipe flow, and aerodynamics.', 4, 4, 'active', 0, 1),
(21, '978-1119405498', 'ACC-4003', 'Materials Science and Engineering: An Introduction', 'William D. Callister, David G. Rethwisch', 'Wiley', 4, 2018, '10th Edition', 'English', 992, 'ME-B1', 'Atomic structure, crystalline defects, phase diagrams, polymers, ceramics, and composite materials.', 4, 4, 'active', 0, 1),
(22, '978-0073398204', 'ACC-4004', 'Shigley''s Mechanical Engineering Design', 'Richard G. Budynas, J. Keith Nisbett', 'McGraw-Hill', 4, 2020, '11th Edition', 'English', 1104, 'ME-B2', 'Stress analysis, fatigue failure, shafts, bearings, gears, and mechanical assembly design standards.', 3, 3, 'active', 0, 1),
(23, '978-0134729329', 'ACC-5001', 'Organizational Behavior', 'Stephen P. Robbins, Timothy A. Judge', 'Pearson', 5, 2019, '18th Edition', 'English', 744, 'MG-A1', 'Team dynamics, leadership models, motivation theory, conflict resolution, and organizational culture.', 4, 4, 'active', 0, 1),
(24, '978-0357038314', 'ACC-5002', 'Principles of Economics', 'N. Gregory Mankiw', 'Cengage Learning', 5, 2021, '9th Edition', 'English', 880, 'MG-A2', 'Clear introduction to supply and demand, market efficiency, monetary policy, and international trade.', 5, 5, 'active', 0, 1),
(25, '978-1260013870', 'ACC-5003', 'Financial Management: Theory & Practice', 'Eugene F. Brigham, Michael C. Ehrhardt', 'Cengage Learning', 5, 2020, '16th Edition', 'English', 1184, 'MG-B1', 'Corporate valuation, capital budgeting, cost of capital, risk analysis, and financial statements.', 3, 3, 'active', 0, 1),
(26, '978-1118230718', 'ACC-6001', 'Fundamentals of Physics', 'David Halliday, Robert Resnick, Jearl Walker', 'Wiley', 6, 2018, '11th Edition', 'English', 1450, 'PH-A1', 'Mechanics, waves, thermodynamics, electromagnetism, optics, and relativity for engineering students.', 6, 6, 'active', 0, 1),
(27, '978-1108420419', 'ACC-6002', 'Introduction to Electrodynamics', 'David J. Griffiths', 'Cambridge University Press', 6, 2017, '4th Edition', 'English', 620, 'PH-A2', 'Electrostatics, magnetostatics, Maxwell equations, electromagnetic waves, and radiation.', 3, 3, 'active', 0, 1),
(28, '978-1107189638', 'ACC-6003', 'Introduction to Quantum Mechanics', 'David J. Griffiths, Darrell F. Schroeter', 'Cambridge University Press', 6, 2018, '3rd Edition', 'English', 508, 'PH-B1', 'Wave functions, Schrodinger equation, angular momentum, perturbation theory, and scattering.', 3, 3, 'active', 0, 1),
(29, '978-0141439518', 'ACC-7001', 'Pride and Prejudice', 'Jane Austen', 'Penguin Classics', 7, 2014, 'Annotated Edition', 'English', 480, 'HU-A1', 'Timeless literary masterpiece examining manners, character, and society in Regency England.', 4, 4, 'active', 0, 1),
(30, '978-0199535569', 'ACC-7002', 'Technical Communication: Principles and Practice', 'Meenakshi Raman, Sangeeta Sharma', 'Oxford University Press', 7, 2015, '3rd Edition', 'English', 640, 'HU-A2', 'Academic writing, research papers, engineering proposals, presentations, and workplace communication.', 5, 5, 'active', 0, 1),
(31, '978-9352868728', 'ACC-8001', 'GATE Computer Science & IT Handbook', 'Made Easy Editorial Board', 'Made Easy Publications', 8, 2024, '2025 Edition', 'English', 520, 'REF-A1', 'Concise formulas, solved previous years papers, and rapid revision summaries for GATE aspirants.', 5, 5, 'active', 1, 1),
(32, '978-9389538908', 'ACC-8002', 'Quantitative Aptitude for Competitive Examinations', 'R. S. Aggarwal', 'S. Chand Publishing', 8, 2023, 'Revised Edition', 'English', 912, 'REF-A2', 'Comprehensive problem bank covering arithmetic, data interpretation, probability, and logical reasoning.', 4, 4, 'active', 0, 1);

INSERT INTO `issue_records` (`id`, `receipt_no`, `book_id`, `member_id`, `issued_by`, `returned_to`, `issue_date`, `due_date`, `return_date`, `status`, `renewal_count`, `fine_amount`, `fine_paid`, `fine_status`, `remarks`) VALUES
(1, 'BN-ISS-2026-0001', 1, 1, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 6 DAY), DATE_ADD(CURDATE(), INTERVAL 8 DAY), NULL, 'issued', 0, 0.00, 0.00, 'none', 'Issued at circulation desk'),
(2, 'BN-ISS-2026-0002', 2, 1, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 18 DAY), DATE_SUB(CURDATE(), INTERVAL 4 DAY), NULL, 'overdue', 0, 8.00, 0.00, 'unpaid', '4 days overdue'),
(3, 'BN-ISS-2026-0003', 3, 2, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 9 DAY), NULL, 'issued', 0, 0.00, 0.00, 'none', 'Standard 14-day loan'),
(4, 'BN-ISS-2026-0004', 4, 2, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 22 DAY), DATE_SUB(CURDATE(), INTERVAL 8 DAY), NULL, 'overdue', 1, 16.00, 6.00, 'partial', 'Partial fine paid at counter'),
(5, 'BN-ISS-2026-0005', 5, 3, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 11 DAY), NULL, 'issued', 0, 0.00, 0.00, 'none', 'Standard 14-day loan'),
(6, 'BN-ISS-2026-0006', 6, 1, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_ADD(CURDATE(), INTERVAL 7 DAY), NULL, 'issued', 0, 0.00, 0.00, 'none', 'High-demand title'),
(7, 'BN-ISS-2026-0007', 1, 3, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), NULL, 'issued', 0, 0.00, 0.00, 'none', 'Reference study'),
(8, 'BN-ISS-2026-0008', 2, 4, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 9 DAY), DATE_ADD(CURDATE(), INTERVAL 5 DAY), NULL, 'issued', 0, 0.00, 0.00, 'none', 'Issued at desk'),
(9, 'BN-ISS-2026-0009', 4, 5, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 19 DAY), DATE_SUB(CURDATE(), INTERVAL 5 DAY), NULL, 'overdue', 0, 10.00, 0.00, 'unpaid', 'Overdue reminder needed'),
(10, 'BN-ISS-2026-0010', 6, 2, 1, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 12 DAY), DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'returned', 0, 0.00, 0.00, 'none', 'Returned in good condition'),
(11, 'BN-ISS-2026-0011', 6, 5, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 11 DAY), DATE_ADD(CURDATE(), INTERVAL 3 DAY), NULL, 'issued', 0, 0.00, 0.00, 'none', 'High-demand title'),
(12, 'BN-ISS-2026-0012', 9, 4, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 8 DAY), DATE_ADD(CURDATE(), INTERVAL 6 DAY), NULL, 'issued', 0, 0.00, 0.00, 'none', 'AI elective study'),
(13, 'BN-ISS-2026-0013', 11, 3, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 4 DAY), NULL, 'issued', 0, 0.00, 0.00, 'none', 'Digital lab manual'),
(14, 'BN-ISS-2026-0014', 12, 8, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 35 DAY), DATE_SUB(CURDATE(), INTERVAL 21 DAY), NULL, 'overdue', 0, 42.00, 0.00, 'unpaid', 'Account suspended pending return'),
(15, 'BN-ISS-2026-0015', 14, 4, 1, 1, DATE_SUB(CURDATE(), INTERVAL 6 DAY), DATE_ADD(CURDATE(), INTERVAL 8 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'returned', 0, 0.00, 0.00, 'none', 'Returned in good condition'),
(16, 'BN-ISS-2026-0016', 15, 5, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), NULL, 'issued', 0, 0.00, 0.00, 'none', 'Analytics coursework'),
(17, 'BN-ISS-2026-0017', 16, 2, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 12 DAY), DATE_ADD(CURDATE(), INTERVAL 2 DAY), NULL, 'issued', 0, 0.00, 0.00, 'none', 'Exam revision'),
(18, 'BN-ISS-2026-0018', 19, 4, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), NULL, 'overdue', 0, 12.00, 0.00, 'unpaid', '6 days overdue'),
(19, 'BN-ISS-2026-0019', 21, 3, 1, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 13 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'returned', 0, 0.00, 0.00, 'none', 'Returned in good condition'),
(20, 'BN-ISS-2026-0020', 23, 5, 1, 1, DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_ADD(CURDATE(), INTERVAL 7 DAY), DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'returned', 0, 0.00, 0.00, 'none', 'Returned in good condition'),
(21, 'BN-ISS-2026-0021', 25, 5, 1, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 9 DAY), DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'returned', 0, 0.00, 0.00, 'none', 'Returned in good condition'),
(22, 'BN-ISS-2026-0022', 31, 1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 12 DAY), DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'returned', 0, 0.00, 0.00, 'none', 'Returned in good condition'),
(23, 'BN-ISS-2026-0023', 7, 1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 145 DAY), DATE_SUB(CURDATE(), INTERVAL 131 DAY), DATE_SUB(CURDATE(), INTERVAL 133 DAY), 'returned', 0, 0.00, 0.00, 'none', 'Returned in good condition'),
(24, 'BN-ISS-2026-0024', 8, 2, 1, 1, DATE_SUB(CURDATE(), INTERVAL 138 DAY), DATE_SUB(CURDATE(), INTERVAL 124 DAY), DATE_SUB(CURDATE(), INTERVAL 120 DAY), 'returned', 0, 8.00, 8.00, 'paid', '4 days late, fine paid'),
(25, 'BN-ISS-2026-0025', 10, 3, 1, 1, DATE_SUB(CURDATE(), INTERVAL 115 DAY), DATE_SUB(CURDATE(), INTERVAL 101 DAY), DATE_SUB(CURDATE(), INTERVAL 102 DAY), 'returned', 0, 0.00, 0.00, 'none', 'Returned on time'),
(26, 'BN-ISS-2026-0026', 13, 4, 1, 1, DATE_SUB(CURDATE(), INTERVAL 108 DAY), DATE_SUB(CURDATE(), INTERVAL 94 DAY), DATE_SUB(CURDATE(), INTERVAL 90 DAY), 'returned', 0, 8.00, 8.00, 'paid', 'Fine settled in cash'),
(27, 'BN-ISS-2026-0027', 17, 5, 1, 1, DATE_SUB(CURDATE(), INTERVAL 85 DAY), DATE_SUB(CURDATE(), INTERVAL 71 DAY), DATE_SUB(CURDATE(), INTERVAL 72 DAY), 'returned', 1, 0.00, 0.00, 'none', 'Renewed once, returned cleanly'),
(28, 'BN-ISS-2026-0028', 20, 1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 78 DAY), DATE_SUB(CURDATE(), INTERVAL 64 DAY), DATE_SUB(CURDATE(), INTERVAL 59 DAY), 'returned', 0, 10.00, 10.00, 'paid', '5 days late, fine settled'),
(29, 'BN-ISS-2026-0029', 22, 4, 1, 1, DATE_SUB(CURDATE(), INTERVAL 58 DAY), DATE_SUB(CURDATE(), INTERVAL 44 DAY), DATE_SUB(CURDATE(), INTERVAL 45 DAY), 'returned', 0, 0.00, 0.00, 'none', 'Returned on time'),
(30, 'BN-ISS-2026-0030', 24, 5, 1, 1, DATE_SUB(CURDATE(), INTERVAL 49 DAY), DATE_SUB(CURDATE(), INTERVAL 35 DAY), DATE_SUB(CURDATE(), INTERVAL 31 DAY), 'returned', 0, 8.00, 8.00, 'paid', 'Paid via UPI counter receipt'),
(31, 'BN-ISS-2026-0031', 26, 2, 1, 1, DATE_SUB(CURDATE(), INTERVAL 32 DAY), DATE_SUB(CURDATE(), INTERVAL 18 DAY), DATE_SUB(CURDATE(), INTERVAL 19 DAY), 'returned', 0, 0.00, 0.00, 'none', 'Returned on time'),
(32, 'BN-ISS-2026-0032', 29, 3, 1, 1, DATE_SUB(CURDATE(), INTERVAL 26 DAY), DATE_SUB(CURDATE(), INTERVAL 12 DAY), DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'returned', 0, 6.00, 6.00, 'paid', '3 days late, fine paid'),
(33, 'BN-ISS-2026-0033', 30, 1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 21 DAY), DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'returned', 0, 0.00, 0.00, 'none', 'Returned on time'),
(34, 'BN-ISS-2026-0034', 32, 2, 1, 1, DATE_SUB(CURDATE(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'returned', 0, 0.00, 0.00, 'none', 'Returned on time');

INSERT INTO `reservations` (`id`, `reservation_code`, `book_id`, `member_id`, `reservation_date`, `status`, `queue_position`, `ready_at`, `expires_at`, `fulfilled_issue_id`, `processed_by`, `notes`) VALUES
(1, 'BN-RES-2026-0001', 6, 3, DATE_SUB(NOW(), INTERVAL 3 DAY), 'ready', 1, NOW(), DATE_ADD(NOW(), INTERVAL 48 HOUR), NULL, NULL, 'Ready for pickup'),
(2, 'BN-RES-2026-0002', 6, 4, DATE_SUB(NOW(), INTERVAL 2 DAY), 'waiting', 1, NULL, NULL, NULL, NULL, 'Second in queue'),
(3, 'BN-RES-2026-0003', 9, 1, DATE_SUB(NOW(), INTERVAL 1 DAY), 'ready', 1, DATE_SUB(NOW(), INTERVAL 6 HOUR), DATE_ADD(NOW(), INTERVAL 42 HOUR), NULL, 1, 'Ready for pickup at counter'),
(4, 'BN-RES-2026-0004', 15, 2, DATE_SUB(NOW(), INTERVAL 12 HOUR), 'ready', 1, DATE_SUB(NOW(), INTERVAL 4 HOUR), DATE_ADD(NOW(), INTERVAL 44 HOUR), NULL, 1, 'Hold allocated for 48 hours'),
(5, 'BN-RES-2026-0005', 1, 3, DATE_SUB(NOW(), INTERVAL 10 DAY), 'fulfilled', 1, DATE_SUB(NOW(), INTERVAL 9 DAY), DATE_SUB(NOW(), INTERVAL 7 DAY), 7, 1, 'Issued to student'),
(6, 'BN-RES-2026-0006', 1, 4, DATE_SUB(NOW(), INTERVAL 6 DAY), 'expired', 1, DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY), NULL, 1, 'Not collected within 48 hours');

INSERT INTO `renewal_requests` (`id`, `issue_record_id`, `member_id`, `requested_days`, `current_due_date`, `proposed_due_date`, `reason`, `status`, `reviewed_by`, `reviewed_at`, `admin_notes`) VALUES
(1, 1,  1, 7, DATE_ADD(CURDATE(), INTERVAL 8 DAY),  DATE_ADD(CURDATE(), INTERVAL 15 DAY), 'Need extra week for algorithms assignment', 'pending',  NULL, NULL, NULL),
(2, 3,  2, 7, DATE_ADD(CURDATE(), INTERVAL 9 DAY),  DATE_ADD(CURDATE(), INTERVAL 16 DAY), 'Preparing for mid-semester OS exam', 'pending',  NULL, NULL, NULL),
(3, 17, 2, 7, DATE_ADD(CURDATE(), INTERVAL 2 DAY),  DATE_ADD(CURDATE(), INTERVAL 9 DAY),  'Discrete math project reference', 'pending',  NULL, NULL, NULL),
(4, 27, 5, 7, DATE_SUB(CURDATE(), INTERVAL 78 DAY), DATE_SUB(CURDATE(), INTERVAL 71 DAY), 'Extended study period', 'approved', 1, DATE_SUB(NOW(), INTERVAL 79 DAY), 'Approved per library rules');

INSERT INTO `fine_payments` (`id`, `payment_ref`, `issue_record_id`, `member_id`, `amount`, `payment_method`, `payment_date`, `received_by`, `notes`) VALUES
(1, 'BN-PAY-2026-0001', 24, 2, 8.00,  'cash',       DATE_SUB(NOW(), INTERVAL 120 DAY), 1, 'Full overdue settlement'),
(2, 'BN-PAY-2026-0002', 26, 4, 8.00,  'cash',       DATE_SUB(NOW(), INTERVAL 90 DAY),  1, 'Full overdue settlement'),
(3, 'BN-PAY-2026-0003', 28, 1, 10.00, 'upi_manual', DATE_SUB(NOW(), INTERVAL 59 DAY),  1, 'Manual UPI counter receipt #4412'),
(4, 'BN-PAY-2026-0004', 30, 5, 8.00,  'upi_manual', DATE_SUB(NOW(), INTERVAL 31 DAY),  1, 'Manual UPI counter receipt #5108'),
(5, 'BN-PAY-2026-0005', 32, 3, 6.00,  'cash',       DATE_SUB(NOW(), INTERVAL 9 DAY),   1, 'Paid at circulation counter'),
(6, 'BN-PAY-2026-0006', 4,  2, 6.00,  'cash',       DATE_SUB(NOW(), INTERVAL 2 DAY),   1, 'Partial payment toward overdue loan');

INSERT INTO `activity_logs` (`user_id`, `action`, `entity_type`, `entity_id`, `description`, `ip_address`, `created_at`) VALUES
(1, 'issue_book',         'issue_record', 22, 'Issued "GATE Computer Science & IT Handbook" to Aarav Sharma (BN-ISS-2026-0022)', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 'record_payment',     'fine_payment', 6,  'Recorded partial fine payment of ₹6.00 for Priya Patel (BN-PAY-2026-0006)', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 'reservation_ready',  'reservation',  3,  'Marked reservation BN-RES-2026-0003 ready for collection by Aarav Sharma', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(7, 'student_register',   'member',       6,  'New student registration submitted by Ananya Joshi (ENR2025CS089)', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(8, 'student_register',   'member',       7,  'New student registration submitted by Kabir Mehta (ENR2025MA041)', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(2, 'renewal_request',    'renewal',      1,  'Aarav Sharma requested 7-day renewal for "Introduction to Algorithms"', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 2 HOUR));
COMMIT;
