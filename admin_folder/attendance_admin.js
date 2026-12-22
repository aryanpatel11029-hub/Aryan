const DEFAULT_STUDENTS = {
  '5CE-B': [
    { roll: '2026CSE001', name: 'Aayush Sharma', status: 'Present', time: '09:15 AM', remarks: '-' },
    { roll: '2026CSE002', name: 'Bhumika Patel', status: 'Present', time: '09:16 AM', remarks: '-' },
    { roll: '2026CSE003', name: 'Chirag Mehta', status: 'Absent', time: '09:20 AM', remarks: 'Medical leave' },
    { roll: '2026CSE004', name: 'Dhruvi Joshi', status: 'Present', time: '09:15 AM', remarks: '-' },
    { roll: '2026CSE005', name: 'Harshil Raj', status: 'Present', time: '09:18 AM', remarks: '-' },
    { roll: '2026CSE006', name: 'Janvi Trivedi', status: 'Absent', time: '09:21 AM', remarks: '-' },
    { roll: '2026CSE007', name: 'Keval Parmar', status: 'Present', time: '09:14 AM', remarks: '-' },
    { roll: '2026CSE008', name: 'Maitri Shah', status: 'Present', time: '09:17 AM', remarks: '-' },
    { roll: '2026CSE009', name: 'Naman Vyas', status: 'Not Marked', time: '-', remarks: '-' },
    { roll: '2026CSE010', name: 'Priya Solanki', status: 'Present', time: '09:19 AM', remarks: '-' }
  ],
  '5IT-B': [
    { roll: '2026IT001', name: 'Rohan Desai', status: 'Present', time: '10:05 AM', remarks: '-' },
    { roll: '2026IT002', name: 'Sneha Kulkarni', status: 'Present', time: '10:06 AM', remarks: '-' },
    { roll: '2026IT003', name: 'Tirth Patel', status: 'Absent', time: '10:10 AM', remarks: '-' },
    { roll: '2026IT004', name: 'Urvi Nair', status: 'Present', time: '10:04 AM', remarks: '-' },
    { roll: '2026IT005', name: 'Varun Bhatt', status: 'Not Marked', time: '-', remarks: '-' }
  ]
};

let selectedDate = new Date();
let calendarMonthDate = new Date(selectedDate.getFullYear(), selectedDate.getMonth(), 1);

function formatYMD(dateObj) {
  const y = dateObj.getFullYear();
  const m = String(dateObj.getMonth() + 1).padStart(2, '0');
  const d = String(dateObj.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

function formatReadableDate(dateObj) {
  const months = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
  ];
  const d = String(dateObj.getDate()).padStart(2, '0');
  return `${d} ${months[dateObj.getMonth()]} ${dateObj.getFullYear()}`;
}

document.addEventListener('DOMContentLoaded', () => {
  if (typeof lucide !== 'undefined') {
    lucide.createIcons();
  }

  // Header & Footer live dates
  const now = new Date();
  const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  const headerDateEl = document.getElementById('headerDateText');
  if (headerDateEl) {
    headerDateEl.textContent = `${days[now.getDay()]}, ${formatReadableDate(now)}`;
  }

  const footerYearEl = document.getElementById('footerYear');
  if (footerYearEl) {
    footerYearEl.textContent = now.getFullYear();
  }

  // Initialize filter date input
  const filterDateInput = document.getElementById('filterDate');
  if (filterDateInput) {
    filterDateInput.value = formatYMD(selectedDate);
  }

  // Search filter
  const tableSearch = document.getElementById('tableSearch');
  if (tableSearch) {
    tableSearch.addEventListener('input', (e) => {
      const query = e.target.value.toLowerCase();
      const rows = document.querySelectorAll('#attendanceTable tbody tr');
      rows.forEach((row) => {
        row.style.display = row.textContent.toLowerCase().includes(query) ? '' : 'none';
      });
    });
  }

  // Filter form submit
  const filterForm = document.getElementById('filterForm');
  if (filterForm) {
    filterForm.addEventListener('submit', (e) => {
      e.preventDefault();
      if (filterDateInput && filterDateInput.value) {
        const [y, m, d] = filterDateInput.value.split('-').map(Number);
        selectedDate = new Date(y, m - 1, d);
        calendarMonthDate = new Date(y, m - 1, 1);
      }
      renderAttendanceView();
    });
  }

  renderAttendanceView();
});

function resetFilters() {
  selectedDate = new Date();
  calendarMonthDate = new Date(selectedDate.getFullYear(), selectedDate.getMonth(), 1);
  const filterDateInput = document.getElementById('filterDate');
  const filterClassSelect = document.getElementById('filterClass');
  if (filterDateInput) filterDateInput.value = formatYMD(selectedDate);
  if (filterClassSelect) filterClassSelect.value = '5CE-B';
  renderAttendanceView();
}

function changeCalendarMonth(delta) {
  calendarMonthDate = new Date(
    calendarMonthDate.getFullYear(),
    calendarMonthDate.getMonth() + delta,
    1
  );
  renderCalendar();
}

function renderAttendanceView() {
  const filterClassSelect = document.getElementById('filterClass');
  const selectedClass = filterClassSelect ? filterClassSelect.value : '5CE-B';
  const selectedYMD = formatYMD(selectedDate);

  const selectedDateBadge = document.getElementById('selectedDateBadge');
  if (selectedDateBadge) {
    selectedDateBadge.textContent = formatReadableDate(selectedDate);
  }

  // Merge stored attendance records from attendance_tracking.html (localStorage) if any
  let storedRecords = [];
  try {
    storedRecords = JSON.parse(localStorage.getItem('attendance_records') || '[]');
  } catch (err) {
    storedRecords = [];
  }

  const baseStudents = (DEFAULT_STUDENTS[selectedClass] || DEFAULT_STUDENTS['5CE-B']).map((s) => ({
    ...s
  }));

  storedRecords.forEach((rec) => {
    if (rec.class === selectedClass && rec.date === selectedYMD) {
      const existing = baseStudents.find((s) => s.roll === rec.roll);
      if (existing) {
        existing.status = rec.status;
        existing.time = rec.time || '09:30 AM';
      } else {
        baseStudents.push({
          roll: rec.roll,
          name: rec.name,
          status: rec.status,
          time: rec.time || '09:30 AM',
          remarks: '-'
        });
      }
    }
  });

  // Compute metrics
  const total = baseStudents.length;
  const present = baseStudents.filter((s) => s.status === 'Present').length;
  const absent = baseStudents.filter((s) => s.status === 'Absent').length;
  const notMarked = baseStudents.filter((s) => s.status === 'Not Marked').length;

  const pct = (val) => (total > 0 ? ((val / total) * 100).toFixed(1) : '0.0');

  document.getElementById('metricTotal').textContent = total;
  document.getElementById('metricPresent').textContent = present;
  document.getElementById('metricPresentPct').textContent = `${pct(present)}%`;
  document.getElementById('metricAbsent').textContent = absent;
  document.getElementById('metricAbsentPct').textContent = `${pct(absent)}%`;
  document.getElementById('metricUnmarked').textContent = notMarked;
  document.getElementById('metricUnmarkedPct').textContent = `${pct(notMarked)}%`;

  // Render table
  const tbody = document.getElementById('attendanceTableBody');
  if (tbody) {
    if (baseStudents.length === 0) {
      tbody.innerHTML = `<tr><td colspan="6" style="text-align: center; color: var(--text-light); padding: 30px;">No students registered for class ${selectedClass}.</td></tr>`;
    } else {
      tbody.innerHTML = baseStudents
        .map((row, idx) => {
          let pill = '';
          if (row.status === 'Present') {
            pill = `<span class="status-pill present"><span class="status-dot" style="background:#10b981;"></span> Present</span>`;
          } else if (row.status === 'Absent') {
            pill = `<span class="status-pill absent"><span class="status-dot" style="background:#ef4444;"></span> Absent</span>`;
          } else {
            pill = `<span class="status-pill unmarked"><span class="status-dot" style="background:#94a3b8;"></span> Not Marked</span>`;
          }

          return `
            <tr>
              <td>${idx + 1}</td>
              <td><strong>${row.roll}</strong></td>
              <td>${row.name}</td>
              <td>${pill}</td>
              <td style="color: var(--text-muted);">${row.time}</td>
              <td style="color: var(--text-muted);">${row.remarks}</td>
            </tr>
          `;
        })
        .join('');
    }
  }

  const tableShowingText = document.getElementById('tableShowingText');
  if (tableShowingText) {
    tableShowingText.textContent = `Showing 1 to ${total} of ${total} students`;
  }

  renderCalendar();
  renderHistory(total, present);
}

function renderCalendar() {
  const monthNames = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
  ];

  const year = calendarMonthDate.getFullYear();
  const month = calendarMonthDate.getMonth();

  const calTitle = document.getElementById('calMonthYear');
  if (calTitle) {
    calTitle.textContent = `${monthNames[month]} ${year}`;
  }

  const grid = document.getElementById('calendarDaysGrid');
  if (!grid) return;

  const firstDay = new Date(year, month, 1).getDay();
  const daysInMonth = new Date(year, month + 1, 0).getDate();

  let html = `
    <span class="cal-head">Sun</span>
    <span class="cal-head">Mon</span>
    <span class="cal-head">Tue</span>
    <span class="cal-head">Wed</span>
    <span class="cal-head">Thu</span>
    <span class="cal-head">Fri</span>
    <span class="cal-head">Sat</span>
  `;

  for (let i = 0; i < firstDay; i++) {
    html += `<span class="cal-day empty"></span>`;
  }

  for (let d = 1; d <= daysInMonth; d++) {
    const isSelected =
      selectedDate.getFullYear() === year &&
      selectedDate.getMonth() === month &&
      selectedDate.getDate() === d;
    html += `<button type="button" class="cal-day ${isSelected ? 'selected' : ''}" onclick="selectCalendarDay(${year}, ${month}, ${d})">${d}</button>`;
  }

  grid.innerHTML = html;
}

function selectCalendarDay(y, m, d) {
  selectedDate = new Date(y, m, d);
  const filterDateInput = document.getElementById('filterDate');
  if (filterDateInput) {
    filterDateInput.value = formatYMD(selectedDate);
  }
  renderAttendanceView();
}

function renderHistory(total, todayPresent) {
  const listEl = document.getElementById('historyList');
  if (!listEl) return;

  const shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  let html = '';

  for (let i = 0; i < 5; i++) {
    const d = new Date(selectedDate);
    d.setDate(d.getDate() - i);
    const label = `${String(d.getDate()).padStart(2, '0')} ${shortMonths[d.getMonth()]} ${d.getFullYear()}`;
    const pCnt = i === 0 ? todayPresent : Math.max(0, total - ((i % 3) + 1));
    const pct = total > 0 ? Math.round((pCnt / total) * 1000) / 10 : 75;
    const barColor = pct >= 75 ? '#10b981' : '#f59e0b';

    html += `
      <li class="history-row">
        <span class="history-date">${label}</span>
        <span class="history-ratio">${pCnt} / ${total}</span>
        <div class="history-bar-wrap">
          <div class="history-bar-fill" style="width: ${Math.min(100, pct)}%; background: ${barColor};"></div>
        </div>
        <span class="history-pct">${pct}%</span>
      </li>
    `;
  }

  listEl.innerHTML = html;
}

function exportToCSV() {
  const rows = document.querySelectorAll('#attendanceTable tr');
  const csv = [];
  rows.forEach((row) => {
    const rowData = [];
    row.querySelectorAll('th, td').forEach((col) => {
      rowData.push('"' + col.innerText.trim().replace(/"/g, '""') + '"');
    });
    csv.push(rowData.join(','));
  });

  const csvContent = 'data:text/csv;charset=utf-8,' + csv.join('\n');
  const encodedUri = encodeURI(csvContent);
  const link = document.createElement('a');
  link.setAttribute('href', encodedUri);
  link.setAttribute('download', `Attendance_Report_${formatYMD(selectedDate)}.csv`);
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
}
