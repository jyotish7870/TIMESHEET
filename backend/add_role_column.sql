-- Add role column to employees table
ALTER TABLE employees 
ADD COLUMN role VARCHAR(100) DEFAULT 'SPI Lead' AFTER po_number;

-- This adds a role field to store employee's designation/role
