-- Run this script to create the tables in the db
CREATE DATABASE IF NOT EXISTS pact;
USE pact;

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    first_name varchar(100) NOT NULL,
    last_name varchar(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    -- Filled in automatically on INSERT; leave it out of the query in code
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS goals (
    goal_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    -- Optional short description for when the title isn't enough
    description varchar(255),
    -- Optional category for grouping goals
    category VARCHAR(50),
    -- Optional target for goals with a set quantity (e.g. 100 pages), and progress toward it
    metric_target DECIMAL(10,2),
    metric_current DECIMAL(10,2),
    due_date DATE,
    completed_date DATE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    -- Deleting a user also deletes their goals
    CONSTRAINT fk_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Composite primary key: each pair of users can only be friends once
CREATE TABLE IF NOT EXISTS friendships (
    user_id_1 INT NOT NULL,
    user_id_2 INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id_1, user_id_2)
);

CREATE TABLE IF NOT EXISTS friend_requests(
    request_id INT AUTO_INCREMENT PRIMARY KEY,

    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_sender FOREIGN KEY (sender_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_receiver FOREIGN KEY (receiver_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS notifications(
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message VARCHAR(255) NOT NULL,
    -- Could add a read_at DATETIME column later if we need to know when it was read
    is_read BOOLEAN DEFAULT FALSE,
    sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_notification_sender FOREIGN KEY (sender_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_notification_receiver FOREIGN KEY (receiver_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Sample data
-- Every sample user's password is "password"
INSERT INTO users (username, email, first_name, last_name, password_hash) VALUES
('alex', 'alex@example.com', 'Alex', 'Rivera', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('jordan', 'jordan@example.com', 'Jordan', 'Lee', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('sam', 'sam@example.com', 'Sam', 'Patel', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('taylor', 'taylor@example.com', 'Taylor', 'Nguyen', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- NULL = optional column left empty
INSERT INTO goals (user_id, title, description, category, metric_target, metric_current, due_date, completed_date) VALUES
-- All optional columns filled in
(1, 'Study 2 hours a day for finals', 'Focus on calc and chem first, use practice exams from the course site', 'Study', 2, 0, '2026-12-18', NULL),
(2, 'Read 30 minutes every day', 'Fiction counts, aim to finish two books by New Year', 'Personal', 30, 10, '2026-12-31', NULL),
-- Completed goal
(3, 'Drink 8 glasses of water a day', 'Keep a water bottle at my desk and refill it after each class', 'Health', 8, 8, '2026-12-01', '2026-11-29'),
-- Has a target but no description or due date
(1, 'Workout tomorrow', NULL, 'Fitness', 45, 20, NULL, NULL),
(4, 'Read 50 pages a week', NULL, 'Personal', 50, 25, NULL, NULL),
-- Description and category, but no target
(2, 'Learn basic Spanish', 'Duolingo on weekdays, watch a show in Spanish on weekends', 'Personal', NULL, NULL, NULL, NULL),
(3, 'Finish my final project', 'Backend is done, still need the frontend and the write-up', 'Work', NULL, NULL, '2026-12-12', NULL),
-- Title only
(4, 'Go for a walk every day', NULL, NULL, NULL, NULL, NULL, NULL),
(1, 'Clean my room', NULL, NULL, NULL, NULL, NULL, NULL);


-- Smaller user_id always goes in user_id_1
INSERT INTO friendships (user_id_1, user_id_2) VALUES
(1, 2), -- alex & jordan
(3, 4); -- sam & taylor

-- Log in as alex to test: sam's request shows up, taylor's is already pending
INSERT INTO friend_requests (sender_id, receiver_id, status) VALUES
(2, 1, 'accepted'), -- jordan -> alex (became the friendship above)
(3, 1, 'pending'),  -- sam -> alex (alex can accept/deny)
(1, 4, 'pending'),  -- alex -> taylor (sending again shows "Request already sent")
(2, 3, 'rejected'); -- sam rejected jordan
