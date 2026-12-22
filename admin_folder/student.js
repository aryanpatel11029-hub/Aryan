const DEFAULT_STUDENTS_DATA = [
  { id: 1, roll_no: '2026CSE001', name: 'Aayush Sharma', class: '5CE-B', attendance_pct: 92 },
  { id: 2, roll_no: '2026CSE002', name: 'Bhumika Patel', class: '5CE-B', attendance_pct: 88 },
  { id: 3, roll_no: '2026CSE003', name: 'Chirag Mehta', class: '5CE-B', attendance_pct: 71 },
  { id: 4, roll_no: '2026CSE004', name: 'Dhruvi Joshi', class: '5CE-B', attendance_pct: 95 },
  { id: 5, roll_no: '2026CSE005', name: 'Harshil Raj', class: '5CE-B', attendance_pct: 82 },
  { id: 6, roll_no: '2026CSE006', name: 'Janvi Trivedi', class: '5CE-B', attendance_pct: 64 },
  { id: 7, roll_no: '2026IT001', name: 'Rohan Desai', class: '5IT-B', attendance_pct: 90 },
  { id: 8, roll_no: '2026IT002', name: 'Sneha Kulkarni', class: '5IT-B', attendance_pct: 85 },
  { id: 9, roll_no: '2026IT003', name: 'Tirth Patel', class: '5IT-B', attendance_pct: 48 },
  { id: 10, roll_no: '2026IT004', name: 'Urvi Nair', class: '5IT-B', attendance_pct: 94 }
];

function getStudents() {
  try {
    const saved = localStorage.getItem('portal_students');
    if (saved) return JSON.parse(saved);
  } catch (e) {
    console.error(e);
  }
  return DEFAULT_STUDENTS_DATA;
}

function saveStudents(students) {
  localStorage.setItem('portal_students', JSON.stringify(students));
}

document.addEventListener('DOMContentLoaded', () => {
  if (typeof lucide !== 'undefined') {
    lucide.createIcons();
  }

  // Live header date & footer year
  const now = new Date();
  const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  const months = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
  ];
  const headerDateEl = document.getElementById('headerDateText');
  if (headerDateEl) {
    headerDateEl.textContent = `${days[now.getDay()]}, ${String(now.getDate()).padStart(2, '0')} ${months[now.getMonth()]} ${now.getFullYear()}`;
  }

  const footerYearEl = document.getElementById('footerYear');
  if (footerYearEl) footerYearEl.textContent = now.getFullYear();

  // Search & Class filter listeners
  const searchInput = document.getElementById('studentSearch');
  const classSelect = document.getElementById('classFilter');
  if (searchInput) searchInput.addEventListener('input', renderStudentsTable);
  if (classSelect) classSelect.addEventListener('change', renderStudentsTable);

  // Add Student Form
  const addForm = document.getElementById('addStudentForm');
  if (addForm) {
    addForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const cls = document.getElementById('modalClass').value;
      const roll = document.getElementById('modalRoll').value.trim();
      const name = document.getElementById('modalName').value.trim();
      if (!cls || !roll || !name) return;

      const students = getStudents();
      const existing = students.find((s) => s.class === cls && s.roll_no === roll);
      if (existing) {
        existing.name = name;
      } else {
        students.push({
          id: Date.now(),
          roll_no: roll,
          name,
          class: cls,
          attendance_pct: 100
        });
      }
      saveStudents(students);
      addForm.reset();
      closeStudentModal();
      renderStudentsTable();
    });
  }

  renderStudentsTable();
});

function resetStudentFilters() {
  const searchInput = document.getElementById('studentSearch');
  const classSelect = document.getElementById('classFilter');
  if (searchInput) searchInput.value = '';
  if (classSelect) classSelect.value = 'All';
  renderStudentsTable();
}

function deleteStudent(id, name) {
  if (!confirm(`Remove student ${name}?`)) return;
  const students = getStudents().filter((s) => s.id !== id);
  saveStudents(students);
  renderStudentsTable();
}

function renderStudentsTable() {
  const students = getStudents();
  const query = (document.getElementById('studentSearch')?.value || '').toLowerCase();
  const selectedClass = document.getElementById('classFilter')?.value || 'All';

  const resetBtn = document.getElementById('resetFilterBtn');
  if (resetBtn) {
    resetBtn.style.display = query || selectedClass !== 'All' ? 'inline-block' : 'none';
  }

  const filtered = students.filter((st) => {
    const matchesClass = selectedClass === 'All' || st.class === selectedClass;
    const matchesQuery =
      !query ||
      st.name.toLowerCase().includes(query) ||
      st.roll_no.toLowerCase().includes(query);
    return matchesClass && matchesQuery;
  });

  // Update summary cards
  const totalCount = filtered.length;
  const avgAtt =
    totalCount > 0
      ? Math.round(filtered.reduce((acc, s) => acc + s.attendance_pct, 0) / totalCount)
      : 85;
  const uniqueClasses = new Set(students.map((s) => s.class)).size;

  document.getElementById('statTotalStudents').textContent = totalCount;
  document.getElementById('statAvgAtt').textContent = `${avgAtt}%`;
  document.getElementById('statDivisions').textContent = uniqueClasses;

  const tbody = document.getElementById('studentsTableBody');
  if (!tbody) return;

  if (filtered.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 30px;">
          No students found matching your filters.
        </td>
      </tr>
    `;
    return;
  }

  tbody.innerHTML = filtered
    .map((st, idx) => {
      const pct = st.attendance_pct;
      const color = pct >= 75 ? '#10b981' : pct >= 50 ? '#f59e0b' : '#ef4444';
      const safeName = st.name.replace(/'/g, "\\'");

      return `
        <tr>
          <td>${idx + 1}</td>
          <td><strong>${st.roll_no}</strong></td>
          <td>${st.name}</td>
          <td><span class="class-badge">${st.class}</span></td>
          <td>
            <div class="pct-bar-wrap">
              <div class="pct-bar-fill" style="width: ${pct}%; background: ${color};"></div>
            </div>
            <span style="font-weight: 700; font-size: 12px; color: ${color};">${pct}%</span>
          </td>
          <td style="text-align: right;">
            <button type="button" class="delete-btn" title="Delete Student" onclick="deleteStudent(${st.id}, '${safeName}')">
              <i data-lucide="trash-2" style="width: 16px; height: 16px;"></i>
            </button>
          </td>
        </tr>
      `;
    })
    .join('');

  if (typeof lucide !== 'undefined') {
    lucide.createIcons();
  }
}

function openStudentModal() {
  document.getElementById('studentModal').style.display = 'flex';
}

function closeStudentModal() {
  document.getElementById('studentModal').style.display = 'none';
}

window.onclick = function (e) {
  const modal = document.getElementById('studentModal');
  if (e.target === modal) closeStudentModal();
};
