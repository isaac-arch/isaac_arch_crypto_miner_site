-- database.sql
CREATE DATABASE IF NOT EXISTS crypto_miner CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE crypto_miner;

-- sessions: anonymous sessions (one per browser session)
CREATE TABLE IF NOT EXISTS sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_token VARCHAR(128) NOT NULL UNIQUE,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  last_seen DATETIME DEFAULT CURRENT_TIMESTAMP,
  balance DECIMAL(30,8) DEFAULT 0,
  mining_rate_per_sec DECIMAL(30,12) DEFAULT 0.00005,
  leverage INT DEFAULT 1
);

-- mining history logs
CREATE TABLE IF NOT EXISTS mining_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_token VARCHAR(128) NOT NULL,
  action VARCHAR(20) NOT NULL, -- start, stop, tick
  amount DECIMAL(30,12) DEFAULT 0,
  leverage INT DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- deposits (simulated)
CREATE TABLE IF NOT EXISTS deposits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_token VARCHAR(128) NOT NULL,
  amount DECIMAL(30,8) NOT NULL,
  method VARCHAR(50) DEFAULT 'manual',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- withdrawals (simulated)
CREATE TABLE IF NOT EXISTS withdrawals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_token VARCHAR(128) NOT NULL,
  amount DECIMAL(30,8) NOT NULL,
  status ENUM('pending','processed','rejected') DEFAULT 'pending',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);