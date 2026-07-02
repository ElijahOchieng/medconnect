-- Create MedConnect Database
CREATE DATABASE IF NOT EXISTS `medconnect` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `medconnect`;

-- Drop tables if they exist (clean setup)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `medical_records`;
DROP TABLE IF EXISTS `prescription_items`;
DROP TABLE IF EXISTS `prescriptions`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `appointments`;
DROP TABLE IF EXISTS `schedules`;
DROP TABLE IF EXISTS `doctors`;
DROP TABLE IF EXISTS `patients`;
DROP TABLE IF EXISTS `symptom_specialization`;
DROP TABLE IF EXISTS `specializations`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- Users Table
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'doctor', 'patient') NOT NULL,
  `status` ENUM('pending', 'approved', 'suspended') NOT NULL DEFAULT 'approved',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Specializations Table
CREATE TABLE `specializations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `icon` VARCHAR(50) NOT NULL, -- SVG or CSS icon reference
  `description` TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Symptom to Specialization mapping table
CREATE TABLE `symptom_specialization` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `symptom_name` VARCHAR(100) NOT NULL,
  `specialization_id` INT NOT NULL,
  FOREIGN KEY (`specialization_id`) REFERENCES `specializations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Patients Table
CREATE TABLE `patients` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `full_name` VARCHAR(100) NOT NULL,
  `dob` DATE NOT NULL,
  `gender` ENUM('Male', 'Female', 'Other') NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `address` TEXT,
  `emergency_contact` VARCHAR(100),
  `blood_group` VARCHAR(5),
  `allergies` TEXT,
  `medical_history` TEXT,
  `profile_photo` VARCHAR(255) DEFAULT 'default.png',
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Doctors Table
CREATE TABLE `doctors` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `full_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `specialization_id` INT NOT NULL,
  `license_number` VARCHAR(50) NOT NULL UNIQUE,
  `qualifications` VARCHAR(255) NOT NULL,
  `experience` INT NOT NULL, -- in years
  `consultation_fee` DECIMAL(10,2) NOT NULL,
  `bio` TEXT,
  `profile_photo` VARCHAR(255) DEFAULT 'default-doctor.png',
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`specialization_id`) REFERENCES `specializations` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Schedules Table
CREATE TABLE `schedules` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `doctor_id` INT NOT NULL,
  `day_of_week` ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday') NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  UNIQUE KEY `doc_day_schedule` (`doctor_id`, `day_of_week`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Appointments Table
CREATE TABLE `appointments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id` INT NOT NULL,
  `doctor_id` INT NOT NULL,
  `appointment_date` DATE NOT NULL,
  `appointment_time` TIME NOT NULL,
  `status` ENUM('pending', 'confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
  `notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  UNIQUE KEY `doc_datetime` (`doctor_id`, `appointment_date`, `appointment_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Messages (Telemedicine Chat) Table
CREATE TABLE `messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `sender_id` INT NOT NULL,
  `receiver_id` INT NOT NULL,
  `appointment_id` INT DEFAULT NULL,
  `message_text` TEXT,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `file_type` VARCHAR(50) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `is_read` TINYINT(1) DEFAULT 0,
  FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notifications Table
CREATE TABLE `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `type` VARCHAR(50) DEFAULT 'general', -- 'appointment', 'message', 'prescription', 'admin'
  `link` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Prescriptions Table
CREATE TABLE `prescriptions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `appointment_id` INT NOT NULL UNIQUE,
  `doctor_id` INT NOT NULL,
  `patient_id` INT NOT NULL,
  `diagnosis` TEXT NOT NULL,
  `advice` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Prescription Items (Medicines) Table
CREATE TABLE `prescription_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `prescription_id` INT NOT NULL,
  `medicine_name` VARCHAR(150) NOT NULL,
  `dosage` VARCHAR(50) NOT NULL, -- e.g., '500mg'
  `frequency` VARCHAR(100) NOT NULL, -- e.g., 'Twice a day'
  `duration` VARCHAR(50) NOT NULL, -- e.g., '7 Days'
  `instructions` TEXT, -- e.g., 'Take after food'
  FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Medical Records Table
CREATE TABLE `medical_records` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id` INT NOT NULL,
  `doctor_id` INT NOT NULL,
  `record_date` DATE NOT NULL,
  `diagnosis` VARCHAR(255) NOT NULL,
  `treatment` TEXT NOT NULL,
  `notes` TEXT,
  `lab_results` VARCHAR(255) DEFAULT NULL, -- attachment file link
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reviews Table
CREATE TABLE `reviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `appointment_id` INT NOT NULL UNIQUE,
  `patient_id` INT NOT NULL,
  `doctor_id` INT NOT NULL,
  `rating` INT NOT NULL CHECK (`rating` BETWEEN 1 AND 5),
  `review_text` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Indexing for performance
CREATE INDEX idx_user_email ON users(email);
CREATE INDEX idx_appt_date ON appointments(appointment_date);
CREATE INDEX idx_msg_participants ON messages(sender_id, receiver_id);
CREATE INDEX idx_notif_unread ON notifications(user_id, is_read);

-- =========================================================================
-- SEED DATA
-- =========================================================================

-- 1. Insert Specializations
INSERT INTO `specializations` (`id`, `name`, `icon`, `description`) VALUES
(1, 'General Practitioner', 'stethoscope', 'Primary care physicians addressing broad health inquiries and routine checks.'),
(2, 'Dentist', 'tooth', 'Oral health, teeth care, gum surgery, root canals, and tooth pain relief.'),
(3, 'Gynecologist', 'venus', 'Women reproductive health, pregnancy care, and neonatal support.'),
(4, 'Dermatologist', 'sparkles', 'Skin disorders, allergies, rashes, acne, and advanced skin surgeries.'),
(5, 'Cardiologist', 'heart', 'Heart health, vascular disease, chest pain, and stroke prevention.'),
(6, 'Neurologist', 'brain', 'Brain and nervous system disorders, chronic headaches, and nerve treatments.'),
(7, 'Psychiatrist', 'mental', 'Mental health counseling, anxiety relief, clinical depression management.'),
(8, 'Orthopedic', 'bone', 'Bone fractures, joint injuries, skeletal disorders, and sports medicine.'),
(9, 'Pediatrician', 'child', 'Infant, children, and young adolescent health and vaccine services.'),
(10, 'Ophthalmologist', 'eye', 'Vision analysis, eye pain, cataract surgery, and corrective lenses.');

-- 2. Insert Symptom Mapping
INSERT INTO `symptom_specialization` (`symptom_name`, `specialization_id`) VALUES
('Fever', 1),
('Cough', 1),
('General weakness', 1),
('Tooth ache', 2),
('Bleeding gums', 2),
('Pregnancy checkup', 3),
('Menstrual issues', 3),
('Skin rash', 4),
('Itchy skin', 4),
('Severe acne', 4),
('Chest pain', 5),
('Shortness of breath', 5),
('Heart palpitations', 5),
('Numbness', 6),
('Frequent headaches', 6),
('Dizziness', 6),
('Depression', 7),
('Severe anxiety', 7),
('Mood swings', 7),
('Joint pain', 8),
('Bone fracture', 8),
('Back pain', 8),
('Childhood fever', 9),
('Pediatric vaccine', 9),
('Blurry vision', 10),
('Dry eyes', 10),
('Eye redness', 10);

-- 3. Insert Default Admin (Password: password123)
-- Hash generated using standard password_hash('password123', PASSWORD_BCRYPT)
INSERT INTO `users` (`id`, `email`, `password`, `role`, `status`) VALUES
(1, 'admin@medconnect.com', '$2y$10$e0MYzXy6F4mJef4E04D1u.j1Jg2aB0j7K9H01.6rY0z4M0O2x3ZzG', 'admin', 'approved');

-- 4. Insert Default Doctors (Password: password123)
INSERT INTO `users` (`id`, `email`, `password`, `role`, `status`) VALUES
(2, 'dentist.smith@medconnect.com', '$2y$10$e0MYzXy6F4mJef4E04D1u.j1Jg2aB0j7K9H01.6rY0z4M0O2x3ZzG', 'doctor', 'approved'),
(3, 'peds.davis@medconnect.com', '$2y$10$e0MYzXy6F4mJef4E04D1u.j1Jg2aB0j7K9H01.6rY0z4M0O2x3ZzG', 'doctor', 'approved'),
(4, 'cardio.ross@medconnect.com', '$2y$10$e0MYzXy6F4mJef4E04D1u.j1Jg2aB0j7K9H01.6rY0z4M0O2x3ZzG', 'doctor', 'approved'),
(5, 'gyn.foster@medconnect.com', '$2y$10$e0MYzXy6F4mJef4E04D1u.j1Jg2aB0j7K9H01.6rY0z4M0O2x3ZzG', 'doctor', 'pending'); -- Pending approval

INSERT INTO `doctors` (`id`, `user_id`, `full_name`, `phone`, `specialization_id`, `license_number`, `qualifications`, `experience`, `consultation_fee`, `bio`, `profile_photo`) VALUES
(1, 2, 'Dr. Sarah Smith', '+1234567890', 2, 'LIC-DENT-88392', 'DDS from Harvard School of Dental Medicine', 8, 75.00, 'Experienced in orthodontics and pediatric cosmetic dentistry.', 'doctor-1.png'),
(2, 3, 'Dr. Robert Davis', '+1234567891', 9, 'LIC-PEDS-22019', 'MD in Pediatrics from Johns Hopkins University', 12, 90.00, 'Passionate child pediatrician dedicated to pediatric wellness.', 'doctor-2.png'),
(3, 4, 'Dr. Marcus Ross', '+1234567892', 5, 'LIC-CARD-11029', 'MD, FACC from Stanford Medicine', 15, 150.00, 'Specialist in non-invasive cardiology and cardiovascular health.', 'doctor-3.png'),
(4, 5, 'Dr. Elena Foster', '+1234567893', 3, 'LIC-GYN-55420', 'MD from UCSF School of Medicine', 6, 85.00, 'Dedicated obstetrician assisting prenatal and postpartum care.', 'doctor-4.png');

-- 5. Insert Doctor Schedules
INSERT INTO `schedules` (`doctor_id`, `day_of_week`, `start_time`, `end_time`) VALUES
(1, 'Monday', '08:00:00', '12:00:00'),
(1, 'Wednesday', '13:00:00', '17:00:00'),
(2, 'Tuesday', '09:00:00', '16:00:00'),
(2, 'Thursday', '09:00:00', '16:00:00'),
(3, 'Monday', '10:00:00', '14:00:00'),
(3, 'Friday', '10:00:00', '15:00:00');

-- 6. Insert Default Patients (Password: password123)
INSERT INTO `users` (`id`, `email`, `password`, `role`, `status`) VALUES
(6, 'john.doe@gmail.com', '$2y$10$e0MYzXy6F4mJef4E04D1u.j1Jg2aB0j7K9H01.6rY0z4M0O2x3ZzG', 'patient', 'approved');

INSERT INTO `patients` (`id`, `user_id`, `full_name`, `dob`, `gender`, `phone`, `address`, `emergency_contact`, `blood_group`, `allergies`, `medical_history`, `profile_photo`) VALUES
(1, 6, 'John Doe', '1992-08-14', 'Male', '+1987654321', '123 Health Ave, San Francisco, CA', 'Jane Doe (+1987654322)', 'O+', 'Penicillin, Peanuts', 'Chronic mild asthma, minor sinus surgery in 2018.', 'patient-1.png');

-- 7. Insert Dummy Appointments
INSERT INTO `appointments` (`id`, `patient_id`, `doctor_id`, `appointment_date`, `appointment_time`, `status`, `notes`) VALUES
(1, 1, 1, '2026-06-25', '09:00:00', 'completed', 'Routine scale and polish, tooth pain assessment.'),
(2, 1, 2, '2026-07-02', '10:00:00', 'confirmed', 'Follow-up on allergy medications.');

-- 8. Insert Doctor Reviews
INSERT INTO `reviews` (`appointment_id`, `patient_id`, `doctor_id`, `rating`, `review_text`) VALUES
(1, 1, 1, 5, 'Dr. Smith was fantastic. Took the time to explain the procedure and solved my gum bleeding issue immediately.');
