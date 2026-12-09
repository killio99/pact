-- Run this script to create the tables in the db

CREATE DATABASE IF NOT EXISTS pact;
USE pact;

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP --doesnt requre entering in a date in the code, just leave blank
);

CREATE TABLE IF NOT EXISTS goals (
    goal_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    description varchar(255), --short description if the title isnt enough
    category VARCHAR(50), --optional category for the goal
    metric_target DECIMAL(10,2), --optional target for a goal with a set quantity
    metric_current DECIMAL(10,2),
    due_date DATE,
    completed_date DATE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE, --removing a user removes their goals too
)

CREATE TABLE IF NOT EXISTS friendships (
    --composite primary KEY
    user_id_1 INT NOT NULL,
    user_id_2 INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id_1, user_id_2)
)

CREATE TABLE IF NOT EXISTS friend_requests(
    request_id INT AUTO_INCREMENT PRIMARY KEY,

    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_sender FOREIGN KEY (sender_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_receiver FOREIGN KEY (receiver_id) REFERENCES users(user_id) ON DELETE CASCADE
)

CREATE TABLE IF NOT EXISTS notifications(
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message VARCHAR(255) NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    --create a read_at column later if we want
    sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_notification_sender FOREIGN KEY (sender_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_notification_receiver FOREIGN KEY (receiver_id) REFERENCES users(user_id) ON DELETE CASCADE
)

INSERT INTO goals (user_id, title, description, category, metric_target, metric_current) VALUES
('USER-101', 'Exam Cram', 'study for about 2 hours everyday', 'Study', 2, 0),
('USER-102', 'Daily Reading', 'Read for at least 30 minutes every day', 'Personal', 30, 10),
('USER-103', 'Morning Workout', 'Exercise for 45 minutes each morning', 'Fitness', 45, 20),
('USER-104', 'Stay Hydrated', 'Drink 8 glasses of water every day', 'Health', 8, 5),
('USER-105', 'Project Progress', 'Spend 3 hours working on my final project', 'Work', 3, 1),
('USER-106', 'Homework Focus', 'Complete 2 hours of homework each day', 'Study', 2, 2),
('USER-107', 'Go for a Walk', 'Walk for 30 minutes every day', 'Fitness', 30, 15),
('USER-108', 'Learn Spanish', 'Practice Spanish for 20 minutes daily', 'Personal', 20, 5),
('USER-109', 'Weekly Reading', 'Read 50 pages each week', 'Personal', 50, 25),
('USER-110', 'Study Session', 'Study for 3 hours each day', 'Study', 3, 0),
('USER-111', 'Drink Water', 'Drink 10 glasses of water daily', 'Health', 10, 8);