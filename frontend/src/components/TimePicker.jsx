import React, { useState, useEffect } from 'react';

/**
 * TimePicker Component
 * 
 * Custom time picker with 12-hour format and AM/PM selection
 * Replicates the time picker logic from timesheet.php
 * 
 * Props:
 * - initialValue: string (e.g., "09:00 AM")
 * - onSelect: function(value) - called when time is selected
 * - onClose: function() - called when picker is closed
 * - position: { x, y } - position for the picker
 */

const TimePicker = ({ currentValue, onSelect, onClose, position }) => {
  const [selectedHour, setSelectedHour] = useState(9);
  const [selectedMinute, setSelectedMinute] = useState(0);
  const [selectedAmPm, setSelectedAmPm] = useState('AM');

  useEffect(() => {
    // Parse current value if provided (24-hour format)
    if (currentValue) {
      const [hours, minutes] = currentValue.split(':');
      const hour = parseInt(hours);
      const minute = parseInt(minutes);
      
      let hour12 = hour % 12;
      if (hour12 === 0) hour12 = 12;
      const ampm = hour >= 12 ? 'PM' : 'AM';
      
      setSelectedHour(hour12);
      setSelectedMinute(minute);
      setSelectedAmPm(ampm);
    }
  }, [currentValue]);

  const handleSelect = () => {
    const time12 = `${selectedHour}:${selectedMinute.toString().padStart(2, '0')} ${selectedAmPm}`;
    onSelect(time12);
  };

  const convertTo24Hour = (time12h) => {
    const [time, period] = time12h.split(' ');
    let [hours, minutes] = time.split(':');
    hours = parseInt(hours);

    if (period === 'PM' && hours < 12) {
      hours += 12;
    } else if (period === 'AM' && hours === 12) {
      hours = 0;
    }

    return `${hours.toString().padStart(2, '0')}:${minutes}`;
  };

  // TODO: Complete implementation
  // See original timesheet.php createTimePicker function (lines 500-700)
  
  return (
    <div style={{
      position: 'fixed',
      top: 0,
      left: 0,
      right: 0,
      bottom: 0,
      background: 'rgba(0,0,0,0.5)',
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
      zIndex: 1000
    }}>
      <div style={{
        background: '#fff',
        borderRadius: '10px',
        padding: '20px',
        width: '280px',
        boxShadow: '0 6px 20px rgba(0,0,0,0.3)'
      }}>
        <h3 style={{ textAlign: 'center', marginBottom: '15px' }}>Select Time</h3>
        
        {/* Hours Grid (1-12) */}
        <div style={{ marginBottom: '15px' }}>
          <div style={{ fontSize: '12px', color: '#666', marginBottom: '8px', textAlign: 'center' }}>Hours</div>
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: '5px' }}>
            {[1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12].map(hour => (
              <button
                key={hour}
                onClick={() => setSelectedHour(hour)}
                style={{
                  padding: '8px',
                  border: '1px solid #ddd',
                  borderRadius: '4px',
                  background: selectedHour === hour ? '#4a6da7' : '#fff',
                  color: selectedHour === hour ? '#fff' : '#333',
                  cursor: 'pointer'
                }}
              >
                {hour}
              </button>
            ))}
          </div>
        </div>

        {/* Minutes Grid (0-59) */}
        <div style={{ marginBottom: '15px' }}>
          <div style={{ fontSize: '12px', color: '#666', marginBottom: '8px', textAlign: 'center' }}>Minutes</div>
          <div style={{ 
            display: 'grid', 
            gridTemplateColumns: 'repeat(6, 1fr)', 
            gap: '4px',
            maxHeight: '150px',
            overflowY: 'auto',
            padding: '5px',
            background: '#f8f9fa',
            borderRadius: '6px'
          }}>
            {Array.from({ length: 60 }, (_, i) => i).map(minute => (
              <button
                key={minute}
                onClick={() => setSelectedMinute(minute)}
                style={{
                  padding: '6px 4px',
                  border: '1px solid #ddd',
                  borderRadius: '4px',
                  background: selectedMinute === minute ? '#4a6da7' : '#fff',
                  color: selectedMinute === minute ? '#fff' : '#333',
                  cursor: 'pointer',
                  fontSize: '11px'
                }}
              >
                {minute.toString().padStart(2, '0')}
              </button>
            ))}
          </div>
        </div>

        {/* AM/PM Selection */}
        <div style={{ marginBottom: '15px' }}>
          <div style={{ fontSize: '12px', color: '#666', marginBottom: '8px', textAlign: 'center' }}>AM/PM</div>
          <div style={{ display: 'flex', justifyContent: 'center', gap: '10px' }}>
            <button
              onClick={() => setSelectedAmPm('AM')}
              style={{
                padding: '8px 16px',
                border: '1px solid #ddd',
                borderRadius: '4px',
                background: selectedAmPm === 'AM' ? '#4a6da7' : '#fff',
                color: selectedAmPm === 'AM' ? '#fff' : '#333',
                cursor: 'pointer',
                fontWeight: 'bold'
              }}
            >
              AM
            </button>
            <button
              onClick={() => setSelectedAmPm('PM')}
              style={{
                padding: '8px 16px',
                border: '1px solid #ddd',
                borderRadius: '4px',
                background: selectedAmPm === 'PM' ? '#4a6da7' : '#fff',
                color: selectedAmPm === 'PM' ? '#fff' : '#333',
                cursor: 'pointer',
                fontWeight: 'bold'
              }}
            >
              PM
            </button>
          </div>
        </div>

        {/* Action Buttons */}
        <div style={{ display: 'flex', gap: '10px' }}>
          <button
            onClick={handleSelect}
            style={{
              flex: 1,
              padding: '10px',
              background: '#28a745',
              color: '#fff',
              border: 'none',
              borderRadius: '6px',
              cursor: 'pointer',
              fontWeight: 'bold'
            }}
          >
            Select
          </button>
          <button
            onClick={onClose}
            style={{
              flex: 1,
              padding: '10px',
              background: '#6c757d',
              color: '#fff',
              border: 'none',
              borderRadius: '6px',
              cursor: 'pointer',
              fontWeight: 'bold'
            }}
          >
            Cancel
          </button>
        </div>
      </div>
    </div>
  );
};

export default TimePicker;
