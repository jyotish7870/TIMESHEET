-- ============================================
-- Update timesheets table to add missing columns
-- Run this script to add the new fields needed for the React app
-- ============================================

USE sketchcom_timesheet;

-- Add location column if it doesn't exist
ALTER TABLE timesheets 
ADD COLUMN IF NOT EXISTS location VARCHAR(200) DEFAULT '' AFTER work_date;

-- Add quantity_assigned column if it doesn't exist
ALTER TABLE timesheets 
ADD COLUMN IF NOT EXISTS quantity_assigned TEXT AFTER location;

-- Add quantity_completed column if it doesn't exist
ALTER TABLE timesheets 
ADD COLUMN IF NOT EXISTS quantity_completed TEXT AFTER quantity_assigned;

-- Add leave_type column if it doesn't exist
ALTER TABLE timesheets 
ADD COLUMN IF NOT EXISTS leave_type VARCHAR(20) DEFAULT '' AFTER work_description;

-- Add submitted_at column if it doesn't exist
ALTER TABLE timesheets 
ADD COLUMN IF NOT EXISTS submitted_at TIMESTAMP NULL DEFAULT NULL AFTER leave_type;

-- Modify start_time and end_time to allow NULL values (for leave/holiday rows)
ALTER TABLE timesheets 
MODIFY COLUMN start_time TIME NULL DEFAULT NULL;

ALTER TABLE timesheets 
MODIFY COLUMN end_time TIME NULL DEFAULT NULL;

-- Modify hours_worked to allow NULL values
ALTER TABLE timesheets 
MODIFY COLUMN hours_worked DECIMAL(4,2) NULL DEFAULT 0;

-- Modify work_description to allow empty values
ALTER TABLE timesheets 
MODIFY COLUMN work_description TEXT NULL DEFAULT NULL;

-- Show the updated table structure
DESCRIBE timesheets;

SELECT 'Timesheets table updated successfully!' AS status;
