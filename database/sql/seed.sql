-- Demonstration data only. Run after schema.sql on a fresh database.
-- No real people, credentials, bookings or production data are included.
USE `facility_booking_system`;

INSERT INTO `facilities`
    (`name`, `type`, `sport_type`, `booking_mode`, `capacity`, `unit_count`, `location`, `description`, `is_active`, `created_at`, `updated_at`)
VALUES
    ('Discussion Room A', 'Discussion room', NULL, 'exclusive', 8, 2, 'Block A Level 2', 'Group study room', 1, NOW(), NOW()),
    ('Seminar Room 1', 'Seminar room', NULL, 'exclusive', 40, 1, 'Block B Level 1', 'Seminar and presentation room', 1, NOW(), NOW()),
    ('Study Cubicles', 'Individual study room', NULL, 'exclusive', 1, 4, 'Library Level 2', 'Individual study spaces', 1, NOW(), NOW()),
    ('Badminton Hall', 'Sports facility', 'Badminton', 'exclusive', 4, 3, 'Sports Complex', 'Indoor courts', 1, NOW(), NOW());
