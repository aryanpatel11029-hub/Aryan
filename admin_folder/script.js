document.addEventListener('DOMContentLoaded', () => {
  // Initialize Lucide Icons
  if (typeof lucide !== 'undefined') {
    lucide.createIcons();
  }

  // Populate live dates in header, banner, schedule title, and footer
  const now = new Date();
  const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  const dayAbbrs = ['SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT'];
  const monthNames = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
  ];

  const dayName = dayNames[now.getDay()];
  const dayAbbr = dayAbbrs[now.getDay()];
  const dayNum = String(now.getDate()).padStart(2, '0');
  const monthName = monthNames[now.getMonth()];
  const year = now.getFullYear();
  const fullDateStr = `${dayNum} ${monthName} ${year}`;

  const headerDateEl = document.getElementById('headerDateText');
  if (headerDateEl) headerDateEl.textContent = `${dayName}, ${fullDateStr}`;

  const bannerDayAbbrEl = document.getElementById('bannerDayAbbr');
  if (bannerDayAbbrEl) bannerDayAbbrEl.textContent = dayAbbr;

  const bannerDayNumEl = document.getElementById('bannerDayNum');
  if (bannerDayNumEl) bannerDayNumEl.textContent = dayNum;

  const bannerMonthYearEl = document.getElementById('bannerMonthYear');
  if (bannerMonthYearEl) bannerMonthYearEl.textContent = `${monthName} ${year}`;

  const slotsDaySubEl = document.getElementById('slotsDaySub');
  if (slotsDaySubEl) slotsDaySubEl.textContent = `Scheduled for ${dayName}`;

  const scheduleDayTitleEl = document.getElementById('scheduleDayTitle');
  if (scheduleDayTitleEl) scheduleDayTitleEl.textContent = dayName;

  const footerYearEl = document.getElementById('footerYear');
  if (footerYearEl) footerYearEl.textContent = year;

  // Update attendance gauge from displayed metrics
  updateAttendanceGauge();

  // Table search filter
  const searchInput = document.getElementById('searchInput');
  if (searchInput) {
    searchInput.addEventListener('input', (e) => {
      const query = e.target.value.toLowerCase();
      const rows = document.querySelectorAll('.schedule-table tbody tr');
      rows.forEach((row) => {
        row.style.display = row.textContent.toLowerCase().includes(query) ? '' : 'none';
      });
    });
  }
});

function updateAttendanceGauge() {
  const presentEl = document.getElementById('statPresent');
  const absentEl = document.getElementById('statAbsent');
  const unmarkedEl = document.getElementById('legendUnmarked');
  const gaugeEl = document.getElementById('attendanceGauge');
  const pctEl = document.getElementById('attendancePct');
  const notePctEl = document.getElementById('noteAttendancePct');

  if (!presentEl || !absentEl || !gaugeEl || !pctEl) return;

  const present = parseInt(presentEl.textContent.replace(/,/g, ''), 10) || 0;
  const absent = parseInt(absentEl.textContent.replace(/,/g, ''), 10) || 0;
  const marked = present + absent;
  const pct = marked > 0 ? Math.round((present / marked) * 100) : 80;

  gaugeEl.style.background = `conic-gradient(#4f46e5 0% ${pct}%, #e2e8f0 ${pct}% 100%)`;
  pctEl.textContent = `${pct}%`;
  if (notePctEl) notePctEl.textContent = `${pct}%`;

  const legendPresent = document.getElementById('legendPresent');
  const legendAbsent = document.getElementById('legendAbsent');
  if (legendPresent) legendPresent.textContent = present;
  if (legendAbsent) legendAbsent.textContent = absent;

  if (unmarkedEl) {
    const totalStudentsEl = document.getElementById('statStudents');
    const totalStudents = totalStudentsEl
      ? parseInt(totalStudentsEl.textContent.replace(/,/g, ''), 10) || 0
      : 0;
    unmarkedEl.textContent = Math.max(0, totalStudents - marked);
  }
}

// Direct WhatsApp Summary Copier using live metrics
function copyPortalWhatsApp() {
  const headerDateEl = document.getElementById('headerDateText');
  const totalStudentsEl = document.getElementById('statStudents');
  const presentEl = document.getElementById('statPresent');
  const absentEl = document.getElementById('statAbsent');
  const unmarkedEl = document.getElementById('legendUnmarked');
  const pctEl = document.getElementById('attendancePct');
  const scheduleDayTitleEl = document.getElementById('scheduleDayTitle');
  const scheduleRows = document.querySelectorAll('.schedule-table tbody tr');

  const dateText = headerDateEl ? headerDateEl.textContent : new Date().toDateString();
  const totalStudents = totalStudentsEl ? totalStudentsEl.textContent : '0';
  const attendancePct = pctEl ? pctEl.textContent : '80%';
  const present = presentEl ? presentEl.textContent : '0';
  const absent = absentEl ? absentEl.textContent : '0';
  const unmarked = unmarkedEl ? unmarkedEl.textContent : '0';
  const dayName = scheduleDayTitleEl ? scheduleDayTitleEl.textContent : '';
  const slotCount = scheduleRows.length;

  const summaryText =
    `📊 *Daily Academic Summary (${dateText})*\n\n` +
    `• Total Registered Students: ${totalStudents}\n` +
    `• Today's Attendance: ${attendancePct}\n` +
    `  - Present: ${present}\n` +
    `  - Absent: ${absent}\n` +
    `  - Unmarked: ${unmarked}\n\n` +
    `• Day: ${dayName}\n` +
    `• Timetable Slots: ${slotCount}`;

  navigator.clipboard
    .writeText(summaryText)
    .then(() => {
      alert('Daily summary report copied to clipboard for WhatsApp!');
    })
    .catch((err) => {
      console.error('Failed to copy report: ', err);
    });
}
