-- Renter tables for the Property Management System
-- Import this in phpMyAdmin (Import tab), or paste it into the SQL tab.

CREATE DATABASE IF NOT EXISTS property_management;
USE property_management;

-- Every appointment a renter books.
-- Owner and admin pages can read this table and change "status".
CREATE TABLE IF NOT EXISTS appointments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  renter VARCHAR(100) NOT NULL,
  property_id INT NOT NULL,
  property VARCHAR(150) NOT NULL,
  date DATE NOT NULL,
  time VARCHAR(10) NOT NULL,
  note VARCHAR(100) NOT NULL DEFAULT '—',
  status VARCHAR(10) NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Properties each renter has saved as favorite.
CREATE TABLE IF NOT EXISTS favorites (
  id INT AUTO_INCREMENT PRIMARY KEY,
  renter VARCHAR(100) NOT NULL,
  property_id INT NOT NULL,
  UNIQUE (renter, property_id)
);
