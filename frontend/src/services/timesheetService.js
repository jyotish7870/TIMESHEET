import apiClient from './api';

// Get monthly timesheet
export const getMonthlyTimesheet = async (month) => {
  const response = await apiClient.get(`/get_monthly_timesheet.php?month=${month}`);
  return response.data;
};

// Save timesheet entry
export const saveTimesheetEntry = async (entryData) => {
  const response = await apiClient.post('/save_timesheet_entry.php', entryData);
  return response.data;
};

// Save entire timesheet
export const saveTimesheet = async (timesheetData) => {
  const response = await apiClient.post('/save_timesheet.php', timesheetData);
  return response.data;
};

// Submit timesheet
export const submitTimesheet = async (month) => {
  const response = await apiClient.post('/submit_timesheet.php', { month });
  return response.data;
};

// Get timesheet data for admin
export const getTimesheetData = async (employeeId, month) => {
  const response = await apiClient.get(
    `/get_timesheet_data.php?employee_id=${employeeId}&month=${month}`
  );
  return response.data;
};

// Download bulk PDF
export const downloadBulkPDF = async (employeeIds, month) => {
  const response = await apiClient.get(
    `/download_bulk_pdf.php?employee_ids=${employeeIds.join(',')}&month=${month}`
  );
  return response.data;
};
