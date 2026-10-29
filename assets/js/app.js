/**
 * Orshe Primary School Examination Results Management System
 * Interactive UI Engine & Mobile UX Utilities
 */

document.addEventListener('DOMContentLoaded', () => {
  initMobileSidebar();
  initPasswordToggles();
  initMarksEntry();
  initTableScrollIndicators();
  initModals();
  initQuickFilter();
});

/**
 * Mobile Sidebar Drawer Navigation
 */
function initMobileSidebar() {
  const sidebar = document.getElementById('appSidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const toggleBtn = document.getElementById('menuToggleBtn');
  const closeBtn = document.getElementById('sidebarCloseBtn');

  if (!sidebar || !backdrop || !toggleBtn) return;

  function openSidebar() {
    sidebar.classList.add('open');
    backdrop.classList.add('active');
    document.body.style.overflow = 'hidden';
  }

  function closeSidebar() {
    sidebar.classList.remove('open');
    backdrop.classList.remove('active');
    document.body.style.overflow = '';
  }

  toggleBtn.addEventListener('click', openSidebar);
  backdrop.addEventListener('click', closeSidebar);
  if (closeBtn) closeBtn.addEventListener('click', closeSidebar);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && sidebar.classList.contains('open')) {
      closeSidebar();
    }
  });
}

/**
 * Password Visibility Toggler
 */
function initPasswordToggles() {
  document.querySelectorAll('.password-toggle-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-target');
      const input = document.getElementById(targetId);
      if (!input) return;

      if (input.type === 'password') {
        input.type = 'text';
        btn.innerHTML = `
          <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
          </svg>`;
      } else {
        input.type = 'password';
        btn.innerHTML = `
          <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
          </svg>`;
      }
    });
  });
}

/**
 * Responsive Marks Entry Auto-Save & Keyboard Navigation
 */
function initMarksEntry() {
  const markInputs = Array.from(document.querySelectorAll('.mark-input'));
  if (markInputs.length === 0) return;

  const csrfToken = document.querySelector('input[name="csrf_token"]')?.value || '';

  markInputs.forEach((input, index) => {
    const maxMarks = parseFloat(input.getAttribute('data-max') || '100');
    const studentId = input.getAttribute('data-student-id');
    const examId = input.getAttribute('data-exam-id');
    const subjectId = input.getAttribute('data-subject-id');
    const classId = input.getAttribute('data-class-id');
    const statusPill = document.getElementById(`status_${studentId}`);
    const absentBox = document.getElementById(`absent_${studentId}`);

    // Real-time input validation styling
    input.addEventListener('input', () => {
      const val = input.value.trim();
      if (val === '') {
        input.classList.remove('valid', 'invalid');
        return;
      }
      const num = parseFloat(val);
      if (isNaN(num) || num < 0 || num > maxMarks) {
        input.classList.add('invalid');
        input.classList.remove('valid');
      } else {
        input.classList.remove('invalid');
        input.classList.add('valid');
      }
    });

    // Auto-save on blur or change
    input.addEventListener('change', () => {
      saveStudentMark({
        examId, classId, studentId, subjectId,
        score: input.value.trim(),
        isAbsent: absentBox ? absentBox.checked : false,
        csrfToken,
        statusPill,
        inputElem: input
      });
    });

    // Keyboard navigation: Enter or ArrowDown moves to next student; ArrowUp moves to previous
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === 'ArrowDown') {
        e.preventDefault();
        if (index + 1 < markInputs.length) {
          markInputs[index + 1].focus();
          markInputs[index + 1].select();
        }
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (index - 1 >= 0) {
          markInputs[index - 1].focus();
          markInputs[index - 1].select();
        }
      }
    });

    // Absent checkbox behavior
    if (absentBox) {
      absentBox.addEventListener('change', () => {
        if (absentBox.checked) {
          input.value = '0';
          input.disabled = true;
          input.classList.remove('invalid');
        } else {
          input.disabled = false;
        }
        saveStudentMark({
          examId, classId, studentId, subjectId,
          score: input.value.trim(),
          isAbsent: absentBox.checked,
          csrfToken,
          statusPill,
          inputElem: input
        });
      });
    }
  });
}

/**
 * AJAX Save Single Mark
 */
async function saveStudentMark({ examId, classId, studentId, subjectId, score, isAbsent, csrfToken, statusPill, inputElem }) {
  if (!statusPill) return;

  statusPill.textContent = 'Saving...';
  statusPill.className = 'save-status-pill saving';

  try {
    const formData = new FormData();
    formData.append('csrf_token', csrfToken);
    formData.append('exam_id', examId);
    formData.append('class_id', classId);
    formData.append('student_id', studentId);
    formData.append('subject_id', subjectId);
    formData.append('marks_obtained', score);
    formData.append('is_absent', isAbsent ? '1' : '0');

    const response = await fetch('api/save_mark.php', {
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: formData
    });

    const data = await response.json();

    if (data.status === 'success') {
      statusPill.textContent = 'Saved ✓';
      statusPill.className = 'save-status-pill saved';
      if (inputElem) {
        inputElem.classList.remove('invalid');
        inputElem.classList.add('valid');
      }
      setTimeout(() => {
        if (statusPill.textContent === 'Saved ✓') {
          statusPill.textContent = '';
          statusPill.className = 'save-status-pill';
        }
      }, 3000);
    } else {
      statusPill.textContent = data.message || 'Error';
      statusPill.className = 'save-status-pill error';
      if (inputElem) inputElem.classList.add('invalid');
      showToast(data.message || 'Validation error while saving mark', 'error');
    }
  } catch (err) {
    statusPill.textContent = 'Network Error';
    statusPill.className = 'save-status-pill error';
  }
}

/**
 * Mobile Table Horizontal Scroll Indicator
 */
function initTableScrollIndicators() {
  const wrappers = document.querySelectorAll('.table-responsive');
  wrappers.forEach(wrapper => {
    wrapper.addEventListener('scroll', () => {
      const hint = wrapper.parentElement.querySelector('.scroll-hint');
      if (hint && wrapper.scrollLeft > 20) {
        hint.style.opacity = '0.5';
      }
    });
  });
}

/**
 * Modal Handling
 */
function initModals() {
  document.querySelectorAll('[data-modal-target]').forEach(trigger => {
    trigger.addEventListener('click', (e) => {
      e.preventDefault();
      const modalId = trigger.getAttribute('data-modal-target');
      const modal = document.getElementById(modalId);
      if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
      }
    });
  });

  document.querySelectorAll('[data-modal-close]').forEach(closer => {
    closer.addEventListener('click', (e) => {
      e.preventDefault();
      const modal = closer.closest('.modal');
      if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
      }
    });
  });

  document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('click', (e) => {
      if (e.target === modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
      }
    });
  });
}

/**
 * Quick Filter / Live Search
 */
function initQuickFilter() {
  const searchInput = document.getElementById('tableSearchInput');
  if (!searchInput) return;

  const targetRows = document.querySelectorAll('.searchable-table tbody tr');
  searchInput.addEventListener('input', (e) => {
    const query = e.target.value.toLowerCase().trim();
    targetRows.forEach(row => {
      const text = row.textContent.toLowerCase();
      row.style.display = text.includes(query) ? '' : 'none';
    });
  });
}

/**
 * Toast Notification Utility
 */
function showToast(message, type = 'info') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    document.body.appendChild(container);
  }

  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.innerHTML = `
    <span>${message}</span>
    <button style="background:none;border:none;color:white;cursor:pointer;padding:0 0 0 10px;" onclick="this.parentElement.remove()">&times;</button>
  `;

  container.appendChild(toast);

  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transition = 'opacity 0.3s ease';
    setTimeout(() => toast.remove(), 300);
  }, 4000);
}
