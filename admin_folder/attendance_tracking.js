const STUDENT_LOOKUP = {
  '5CE-B': {
    '1': 'Aayush Sharma',
    '2': 'Bhumika Patel',
    '3': 'Chirag Mehta',
    '4': 'Dhruvi Joshi',
    '5': 'Harshil Raj',
    '12': 'Janvi Trivedi',
    '15': 'Keval Parmar',
    '20': 'Maitri Shah',
    '2026CSE001': 'Aayush Sharma',
    '2026CSE002': 'Bhumika Patel',
    '2026CSE003': 'Chirag Mehta'
  },
  '5IT-B': {
    '1': 'Rohan Desai',
    '2': 'Sneha Kulkarni',
    '3': 'Tirth Patel',
    '4': 'Urvi Nair',
    '5': 'Varun Bhatt',
    '2026IT001': 'Rohan Desai',
    '2026IT002': 'Sneha Kulkarni'
  }
};

function getRecords() {
  try {
    const saved = localStorage.getItem('attendance_records');
    if (saved) return JSON.parse(saved);
  } catch (e) {
    console.error(e);
  }
  const today = new Date().toISOString().split('T')[0];
  return [
    { id: 1, class: '5CE-B', status: 'Absent', date: today, lecture: 'Lecture 1 & 2', roll: '2026CSE003', name: 'Chirag Mehta' },
    { id: 2, class: '5CE-B', status: 'Absent', date: today, lecture: 'Lecture 1 & 2', roll: '2026CSE006', name: 'Janvi Trivedi' }
  ];
}

function saveRecords(records) {
  localStorage.setItem('attendance_records', JSON.stringify(records));
}

function showAlert(msg, isSuccess = false) {
  const alertEl = document.getElementById('alertBox');
  if (!alertEl) return;
  alertEl.textContent = msg;
  alertEl.className = isSuccess ? 'alert success' : 'alert';
  alertEl.style.display = 'block';
}

document.addEventListener('DOMContentLoaded', () => {
  const now = new Date();
  const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
  const dateEl = document.getElementById('currentDateLabel');
  if (dateEl) dateEl.textContent = now.toLocaleDateString('en-US', options);

  const dateInput = document.getElementById('attendanceDate');
  if (dateInput) dateInput.value = now.toISOString().split('T')[0];

  const form = document.getElementById('attendanceForm');
  if (form) {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const cls = document.getElementById('classSelect').value;
      const status = document.getElementById('statusSelect').value;
      const attDate = document.getElementById('attendanceDate').value;
      const rawRolls = document.getElementById('rollNosInput').value.trim();
      const checkedLectures = Array.from(document.querySelectorAll('input[name="lectures"]:checked')).map((cb) => cb.value);

      if (!cls || checkedLectures.length === 0 || !rawRolls) {
        showAlert('Please select a class, status, date, at least one lecture, and enter roll number(s).');
        return;
      }

      const lectureStr = checkedLectures.join(', ');
      const rolls = [...new Set(rawRolls.split(/[\s,]+/).map((r) => r.trim()).filter(Boolean))];
      let records = getRecords();
      let addedCount = 0;

      rolls.forEach((roll) => {
        const studentName = (STUDENT_LOOKUP[cls] && STUDENT_LOOKUP[cls][roll]) || `Student ${roll}`;

        if (status === 'Present') {
          records = records.filter(
            (r) => !(r.class === cls && r.lecture === lectureStr && r.roll === roll && r.status === 'Absent' && r.date === attDate)
          );
        }

        const exists = records.some(
          (r) => r.class === cls && r.lecture === lectureStr && r.roll === roll && r.status === status && r.date === attDate
        );

        if (!exists) {
          records.unshift({
            id: Date.now() + Math.floor(Math.random() * 10000),
            class: cls,
            status,
            date: attDate,
            lecture: lectureStr,
            roll,
            name: studentName
          });
          addedCount++;
        }
      });

      saveRecords(records);
      renderAll();
      document.getElementById('rollNosInput').value = '';
      showAlert(`${addedCount} student(s) marked as ${status} for ${attDate} successfully.`, true);
    });
  }

  renderAll();
});

function removeRecord(id) {
  const records = getRecords().filter((r) => r.id !== id);
  saveRecords(records);
  renderAll();
}

function clearAllRecords() {
  if (!confirm('Are you sure you want to clear all records?')) return;
  saveRecords([]);
  renderAll();
}

function renderAll() {
  const records = getRecords();
  const tbody = document.getElementById('recordsTableBody');
  const totalCountEl = document.getElementById('totalRecordsCount');
  const clearBtn = document.getElementById('clearAllBtn');

  if (totalCountEl) totalCountEl.textContent = `Total Records: ${records.length}`;
  if (clearBtn) clearBtn.style.display = records.length > 0 ? 'inline-block' : 'none';

  if (tbody) {
    if (records.length === 0) {
      tbody.innerHTML = '<tr><td colspan="8" class="empty-state">No attendance records recorded yet.</td></tr>';
    } else {
      tbody.innerHTML = records
        .map(
          (row, idx) => `
          <tr>
            <td>${idx + 1}</td>
            <td><span class="class-tag">${row.class}</span></td>
            <td><span class="${row.status === 'Present' ? 'badge-present' : 'badge-absent'}">${row.status}</span></td>
            <td><span style="font-size: 12px; color: #64748b;">${row.date}</span></td>
            <td><span class="lecture-text">${row.lecture}</span></td>
            <td><strong>${row.roll}</strong></td>
            <td>${row.name}</td>
            <td style="text-align: right;">
              <button type="button" class="delete-btn" onclick="removeRecord(${row.id})">Remove</button>
            </td>
          </tr>
        `
        )
        .join('');
    }
  }

  renderAbsentReport(records);
}

function renderAbsentReport(records) {
  const reportEl = document.getElementById('reportContent');
  if (!reportEl) return;

  const absents = records.filter((r) => r.status === 'Absent' || !r.status);
  if (absents.length === 0) {
    reportEl.textContent = 'No absent records to format yet.';
    return;
  }

  const grouped = {};
  absents.forEach((row) => {
    if (!grouped[row.date]) grouped[row.date] = {};
    if (!grouped[row.date][row.lecture]) grouped[row.date][row.lecture] = {};
    if (!grouped[row.date][row.lecture][row.class]) grouped[row.date][row.lecture][row.class] = [];
    grouped[row.date][row.lecture][row.class].push(row);
  });

  let output = '';
  Object.keys(grouped)
    .sort()
    .reverse()
    .forEach((date) => {
      output += `📅 Date: ${date}\n`;
      Object.keys(grouped[date]).forEach((lecture) => {
        output += `  === ${lecture} ===\n`;
        Object.keys(grouped[date][lecture]).forEach((cls) => {
          output += `  Class: ${cls}\n`;
          grouped[date][lecture][cls].forEach((s) => {
            output += `      - Roll ${s.roll}: ${s.name}\n`;
          });
          output += '\n';
        });
      });
    });

  reportEl.textContent = output.trimEnd();
}

function copyAttendanceList() {
  const records = getRecords();
  if (records.length === 0) {
    alert('The list is empty. Nothing to copy.');
    return;
  }

  const lines = records.map(
    (r) => `${r.date} | ${r.class} | ${r.status} | ${r.lecture} | Roll ${r.roll}: ${r.name}`
  );
  const text = `📋 Attendance List Report\n\n${lines.join('\n')}`;

  navigator.clipboard
    .writeText(text)
    .then(() => alert('Attendance list copied to clipboard!'))
    .catch(() => alert('Failed to copy text.'));
}

function copyReportText() {
  const reportText = document.getElementById('reportContent').innerText;
  if (!reportText || reportText.trim() === 'No absent records to format yet.') {
    alert('There is no formatted report text to copy.');
    return;
  }

  navigator.clipboard
    .writeText(reportText)
    .then(() => alert('Formatted absent report copied to clipboard successfully!'))
    .catch(() => alert('Failed to copy text.'));
}
