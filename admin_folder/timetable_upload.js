document.addEventListener('DOMContentLoaded', () => {
  if (typeof lucide !== 'undefined') {
    lucide.createIcons();
  }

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

  const effectiveInput = document.getElementById('effectiveFrom');
  if (effectiveInput) {
    effectiveInput.value = now.toISOString().split('T')[0];
  }

  const footerYearEl = document.getElementById('footerYear');
  if (footerYearEl) footerYearEl.textContent = now.getFullYear();

  const uploadForm = document.getElementById('uploadForm');
  const statusMsg = document.getElementById('statusMsg');

  if (uploadForm) {
    uploadForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const className = document.getElementById('className').value;
      const fileInput = document.getElementById('timetablePdf');
      const file = fileInput.files[0];

      if (!file || !file.name.toLowerCase().endsWith('.pdf')) {
        statusMsg.textContent = 'Please upload a valid PDF file.';
        statusMsg.className = 'status-msg error';
        return;
      }

      const shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
      const uploadedAt = `${String(now.getDate()).padStart(2, '0')} ${shortMonths[now.getMonth()]} ${now.getFullYear()}`;

      let uploads = {};
      try {
        uploads = JSON.parse(localStorage.getItem('uploaded_timetables') || '{}');
      } catch (err) {
        uploads = {};
      }

      uploads[className] = {
        fileName: file.name,
        uploadedAt
      };
      localStorage.setItem('uploaded_timetables', JSON.stringify(uploads));

      window.location.href = `timetable.html?class=${encodeURIComponent(className)}`;
    });
  }
});
