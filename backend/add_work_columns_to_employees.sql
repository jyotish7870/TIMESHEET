-- Add client_name, project_name, and po_number columns to employees table
-- Run this in phpMyAdmin after creating the employees table

ALTER TABLE employees 
ADD COLUMN client_name VARCHAR(500) DEFAULT 'L&T Energy Hydrocarbon (LTEH), Offshore, Mumbai, Maharashtra' AFTER plain_password,
ADD COLUMN project_name VARCHAR(500) DEFAULT 'CRPO-160 (SPI INTOOLS & NON-SMART DRAFTING)' AFTER client_name,
ADD COLUMN po_number VARCHAR(255) DEFAULT 'TBA' AFTER project_name;

-- This adds three new columns to store work assignment directly with employee data
