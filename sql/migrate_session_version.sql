-- Run once on an existing database; fresh installations already get this column from schema.sql.
USE home_food_saver;

ALTER TABLE users
  ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 0 AFTER password_hash;
