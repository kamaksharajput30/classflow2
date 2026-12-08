/* ClassFlow client behaviours */
(function () {
  'use strict';

  // Sidebar toggle (mobile)
  var toggle = document.getElementById('sidebarToggle');
  var sidebar = document.getElementById('sidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', function () { sidebar.classList.toggle('open'); });
    document.addEventListener('click', function (e) {
      if (window.innerWidth <= 880 && sidebar.classList.contains('open')
          && !sidebar.contains(e.target) && e.target !== toggle) {
        sidebar.classList.remove('open');
      }
    });
  }

  // Login role tabs
  var roleTabs = document.querySelectorAll('.role-tab');
  roleTabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      roleTabs.forEach(function (t) { t.classList.remove('active'); });
      tab.classList.add('active');
      var role = tab.dataset.role;
      var email = document.getElementById('email');
      var pass = document.getElementById('password');
      var hints = {
        admin:   ['admin@classflow.edu', 'admin123'],
        faculty: ['sneha.iyer@classflow.edu', 'faculty123'],
        student: ['aarav@student.classflow.edu', 'student123']
      };
      if (email) email.value = hints[role][0];
      if (pass) pass.value = hints[role][1];
    });
  });

  // Generic modal openers: data-modal="#id"
  document.querySelectorAll('[data-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var m = document.querySelector(btn.getAttribute('data-modal'));
      if (m) m.classList.add('open');
    });
  });

  // Close modal on backdrop click / close buttons
  document.querySelectorAll('.modal-back').forEach(function (m) {
    m.addEventListener('click', function (e) { if (e.target === m) m.classList.remove('open'); });
  });
  document.querySelectorAll('[data-close]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      btn.closest('.modal-back').classList.remove('open');
    });
  });

  // Auto-fill "new" form fields inside a modal when an edit button is used
  document.querySelectorAll('[data-edit]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var data = JSON.parse(btn.dataset.edit);
      Object.keys(data).forEach(function (k) {
        var el = document.querySelector('[name="' + k + '"]');
        if (el) el.value = data[k];
      });
      var m = document.querySelector(btn.getAttribute('data-modal'));
      if (m) m.classList.add('open');
    });
  });

  // Animated stat counters
  document.querySelectorAll('[data-count]').forEach(function (el) {
    var target = parseInt(el.dataset.count, 10) || 0;
    var cur = 0, step = Math.max(1, Math.round(target / 24));
    var timer = setInterval(function () {
      cur += step;
      if (cur >= target) { cur = target; clearInterval(timer); }
      el.textContent = cur;
    }, 25);
  });
})();
