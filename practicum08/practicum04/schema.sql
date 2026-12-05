SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS practicum4 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE practicum4;

CREATE TABLE plants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    watering_interval_days INT NOT NULL,
    last_watered_at DATE NOT NULL
);

INSERT INTO plants (name, watering_interval_days, last_watered_at) VALUES
    ('Фікус', 7, CURDATE() - INTERVAL 8 DAY),
    ('Кактус', 14, CURDATE() - INTERVAL 5 DAY),
    ('Орхідея', 5, CURDATE() - INTERVAL 5 DAY),
    ('Монстера', 6, CURDATE() - INTERVAL 2 DAY),
    ('Сансев''єрія', 10, CURDATE() - INTERVAL 12 DAY);
