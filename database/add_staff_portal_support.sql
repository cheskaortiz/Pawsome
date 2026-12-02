-- Run once to enable staff accounts and optional primary groomer assignments.
ALTER TABLE `users`
    MODIFY COLUMN `role` ENUM('admin', 'customer', 'staff') DEFAULT 'customer';

ALTER TABLE `activity_logs`
    MODIFY COLUMN `role` ENUM('admin', 'customer', 'staff') NOT NULL;

ALTER TABLE `staff`
    ADD COLUMN `user_id` INT(11) DEFAULT NULL AFTER `staff_id`,
    ADD UNIQUE KEY `uq_staff_user_id` (`user_id`),
    ADD CONSTRAINT `fk_staff_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

ALTER TABLE `appointments`
    ADD COLUMN `assigned_staff_id` INT(11) DEFAULT NULL AFTER `service_id`,
    ADD KEY `idx_appointments_assigned_staff_id` (`assigned_staff_id`),
    ADD CONSTRAINT `fk_appointments_assigned_staff`
        FOREIGN KEY (`assigned_staff_id`) REFERENCES `staff` (`staff_id`) ON DELETE SET NULL;
