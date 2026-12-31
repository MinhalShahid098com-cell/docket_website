/* =====================================================================
   DOCKET core — API client, UI helpers, chrome (topbar/sidebar/notifications).
   Everything here talks to the PHP/MySQL backend; no data is stored in the browser.
   ===================================================================== */
(function () {
  'use strict';
  var C = window.DOCKET || {};
  var D = window.Docket = window.Docket || {};
  D.cfg = C;
  D.views = {};
  D.actions = {};

  /* ---------------- formatting helpers ---------------- */
  D.url = function (p) { return (C.base || '') + '/' + String(p || '').replace(/^\//, ''); };
  D.esc = function (s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };
  D.fmtMoney = function (n) {
    n = Number(n) || 0;
    var whole = Math.abs(n - Math.round(n)) < 0.005;
    return '$' + n.toLocaleString(undefined, { minimumFractionDigits: whole ? 0 : 2, maximumFractionDigits: 2 });
  };
  D.fmtDate = function (v) {
    if (!v) return '—';
    var dateOnly = /^\d{4}-\d{2}-\d{2}$/.test(v);
    var d = new Date(dateOnly ? v + 'T00:00:00Z' : v);
    if (isNaN(d)) return '—';
    return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric', timeZone: dateOnly ? 'UTC' : undefined });
  };
  D.fmtTime = function (iso) {
    if (!iso) return '';
    return new Date(iso).toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
  };
  D.timeAgo = function (iso) {
    if (!iso) return '—';
    var s = Math.floor((Date.now() - new Date(iso).getTime()) / 1000);
    if (s < 60) return 'just now';
    if (s < 3600) return Math.floor(s / 60) + 'm ago';
    if (s < 86400) return Math.floor(s / 3600) + 'h ago';
    if (s < 604800) return Math.floor(s / 86400) + 'd ago';
    return D.fmtDate(iso);
  };
  D.initials = function (name) {
    var p = String(name || '?').trim().split(/\s+/);
    return ((p[0] || '')[0] || '').toUpperCase() + ((p[1] || '')[0] || '').toUpperCase();
  };
  var COLORS = ['#2F6B5E', '#3E6FA6', '#E85D3F', '#7C5CBF', '#B9832E', '#1F4E44'];
  D.colorFor = function (seed) { return COLORS[Math.abs(parseInt(seed, 10) || 0) % COLORS.length]; };
  D.avatar = function (u, size, cls) {
    size = size || 38;
    var inner = u && u.avatar ? '<img alt="" src="' + D.esc(u.avatar) + '">' : D.esc((u && (u.initials || D.initials(u.name))) || '?');
    return '<span class="avatar ' + (cls || '') + '" style="background:' + D.colorFor(u && u.id) + ';width:' + size + 'px;height:' + size + 'px;font-size:' + Math.round(size * 0.35) + 'px;">' + inner + '</span>';
  };
  D.greeting = function () { var h = new Date().getHours(); return h < 12 ? 'Good morning' : h < 18 ? 'Good afternoon' : 'Good evening'; };
  D.money = function (job) { return job.budgetType === 'hourly' ? '$' + (job.budget || 0) + '/hr' : D.fmtMoney(job.budget) + ' fixed'; };
  D.budgetRange = function (job) {
    var lo = job.budgetMin, hi = job.budget;
    var s = (lo && lo !== hi) ? D.fmtMoney(lo) + ' – ' + D.fmtMoney(hi) : D.fmtMoney(hi);
    return job.budgetType === 'hourly' ? s + '/hr' : s + ' fixed';
  };
  D.qs = function (obj) {
    var p = [];
    Object.keys(obj).forEach(function (k) { if (obj[k] !== '' && obj[k] != null && obj[k] !== false) p.push(encodeURIComponent(k) + '=' + encodeURIComponent(obj[k] === true ? 1 : obj[k])); });
    return p.join('&');
  };
  D.param = function (k, d) { return (C.params && C.params[k] !== undefined && C.params[k] !== '') ? C.params[k] : (d === undefined ? '' : d); };
  D.debounce = function (fn, ms) { var t; return function () { var a = arguments, self = this; clearTimeout(t); t = setTimeout(function () { fn.apply(self, a); }, ms); }; };

  /* ---------------- badges ---------------- */
  function badge(map, status, cls) {
    var m = map[status] || ['badge-grey', String(status || '').replace(/_/g, ' ')];
    return '<span class="' + (cls || 'badge') + ' ' + m[0] + '">' + (cls ? '' : '<span class="badge-dot"></span>') + m[1] + '</span>';
  }
  D.badges = {
    job: function (s) { return badge({ draft: ['badge-grey', 'Draft'], pending: ['badge-gold', 'Pending approval'], open: ['badge-teal', 'Open'], in_progress: ['badge-gold', 'In progress'], completed: ['badge-blue', 'Completed'], closed: ['badge-grey', 'Closed'], removed: ['badge-coral', 'Removed'] }, s); },
    application: function (s) { return badge({ pending: ['badge-grey', 'Submitted'], shortlisted: ['badge-gold', 'Shortlisted'], accepted: ['badge-teal', 'Hired'], rejected: ['badge-coral', 'Not selected'], withdrawn: ['badge-grey', 'Withdrawn'] }, s); },
    contract: function (s) { return badge({ draft: ['badge-grey', 'Draft'], active: ['badge-teal', 'Active'], paused: ['badge-gold', 'Paused'], completed: ['badge-blue', 'Completed'], cancelled: ['badge-grey', 'Cancelled'], disputed: ['badge-coral', 'Disputed'] }, s); },
    milestone: function (s) { return badge({ pending: ['badge-grey', 'Awaiting funding'], funded: ['badge-gold', 'Funded'], in_progress: ['badge-gold', 'In progress'], submitted: ['badge-blue', 'Submitted'], revision_requested: ['badge-coral', 'Revision requested'], approved: ['badge-teal', 'Approved'], released: ['badge-teal', 'Released'], cancelled: ['badge-grey', 'Cancelled'] }, s, 'status-pill'); },
    dispute: function (s) { return badge({ open: ['badge-coral', 'Open'], under_review: ['badge-gold', 'Under review'], waiting: ['badge-blue', 'Waiting for response'], resolved: ['badge-teal', 'Resolved'] }, s, 'status-pill'); },
    verif: function (p) {
      var out = [];
      if (p.emailVerified) out.push('<span class="badge badge-grey">Email verified</span>');
      if (p.phoneVerified) out.push('<span class="badge badge-grey">Phone verified</span>');
      if (p.idVerified) out.push('<span class="badge badge-teal">ID verified</span>');
      if (p.paymentVerified) out.push('<span class="badge badge-gold">Payment verified</span>');
      return '<div class="badge-row">' + (out.join('') || '<span class="badge badge-grey">Not yet verified</span>') + '</div>';
    }
  };
  D.stars = function (rating) {
    var full = Math.round(rating || 0), out = '';
    for (var i = 1; i <= 5; i++) out += '<span class="' + (i <= full ? '' : 'off') + '">★</span>';
    return '<span class="stars">' + out + '</span>';
  };
  D.levelPill = function (key, label) {
    var cls = { plus: 'badge-violet', top: 'badge-teal', rising: 'badge-gold', 'new': 'badge-grey' }[key] || 'badge-grey';
    return '<span class="badge ' + cls + '">' + D.esc(label || 'New') + '</span>';
  };
  D.levelChips = function (p) {
    return '<div class="badge-row" style="margin-top:8px;">' + D.levelPill(p.levelKey, p.level) +
      (p.badges || []).filter(function (b) { return b.key !== 'id'; }).map(function (b) { return '<span class="badge badge-grey" title="' + D.esc(b.desc) + '">' + D.esc(b.label) + '</span>'; }).join('') + '</div>';
  };
  D.presenceHtml = function (p, withText) {
    if (!p || !p.visible) return '';
    return '<span class="presence-dot ' + (p.online ? '' : 'off') + '" title="' + (p.online ? 'Online now' : 'Offline') + '"></span>' + (withText ? (p.online ? 'Active now' : (p.lastSeen ? 'Last seen ' + D.timeAgo(p.lastSeen) : 'Offline')) : '');
  };
  D.emptyState = function (icon, title, body, cta) {
    return '<div class="empty-state"><div class="es-icon">' + icon + '</div><h3>' + D.esc(title) + '</h3><p>' + D.esc(body || '') + '</p>' + (cta || '') + '</div>';
  };
  D.loading = function (root) { root.innerHTML = '<div class="page-loading"><span class="spinner"></span> Loading…</div>'; };
  D.errorState = function (root, msg, retry) {
    root.innerHTML = D.emptyState('⚠', 'Something went wrong', msg || 'Please try again.', retry ? '<button class="btn btn-primary" style="margin-top:14px;" data-action="retry">Try again</button>' : '');
    D.actions.retry = function () { retry(); };
  };
  D.statCard = function (label, value, sub, raw) {
    return '<div class="stat-card"><div class="sc-label">' + D.esc(label) + '</div><div class="sc-value">' + (raw ? value : D.esc(value)) + '</div>' + (sub ? '<div class="sc-sub">' + D.esc(sub) + '</div>' : '') + '</div>';
  };
  D.pagination = function (page, pages) {
    if (pages <= 1) return '';
    var out = '<div class="pagination">';
    out += '<button data-page="' + (page - 1) + '"' + (page <= 1 ? ' disabled' : '') + '>‹ Prev</button>';
    var start = Math.max(1, page - 2), end = Math.min(pages, page + 2);
    if (start > 1) out += '<button data-page="1">1</button>' + (start > 2 ? '<span style="padding:0 4px;">…</span>' : '');
    for (var i = start; i <= end; i++) out += '<button data-page="' + i + '"' + (i === page ? ' class="active"' : '') + '>' + i + '</button>';
    if (end < pages) out += (end < pages - 1 ? '<span style="padding:0 4px;">…</span>' : '') + '<button data-page="' + pages + '">' + pages + '</button>';
    out += '<button data-page="' + (page + 1) + '"' + (page >= pages ? ' disabled' : '') + '>Next ›</button></div>';
    return out;
  };

  /* ---------------- toasts ---------------- */
  D.toast = function (msg, kind) {
    var c = document.getElementById('toastContainer');
    if (!c) return;
    var el = document.createElement('div');
    el.className = 'toast' + (kind ? ' ' + kind : '');
    el.setAttribute('role', kind === 'error' ? 'alert' : 'status');
    el.textContent = msg;
    c.appendChild(el);
    setTimeout(function () { el.style.transition = 'opacity .25s'; el.style.opacity = '0'; setTimeout(function () { el.remove(); }, 260); }, kind === 'error' ? 5200 : 3200);
  };

  /* ---------------- API client ---------------- */
  function ApiError(message, status, errors) { this.message = message; this.status = status; this.errors = errors || {}; }
  D.ApiError = ApiError;

  /**
   * D.api('api/jobs/list.php', { method:'GET', query:{...} })
   * D.api('api/jobs/create.php', { method:'POST', data:{...} })       -> JSON body
   * D.api('api/jobs/create.php', { method:'POST', form: FormData })   -> multipart (file uploads)
   * Resolves with response.data, rejects with ApiError.
   */
  D.api = function (path, opt) {
    opt = opt || {};
    var method = (opt.method || (opt.data || opt.form ? 'POST' : 'GET')).toUpperCase();
    var url = D.url(path);
    if (opt.query) { var q = D.qs(opt.query); if (q) url += (url.indexOf('?') > -1 ? '&' : '?') + q; }
    var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    var body;
    if (method !== 'GET') headers['X-CSRF-Token'] = C.csrf || '';
    if (opt.form) { body = opt.form; }
    else if (opt.data) { headers['Content-Type'] = 'application/json'; body = JSON.stringify(opt.data); }
    return fetch(url, { method: method, headers: headers, body: body, credentials: 'same-origin' }).then(function (res) {
      return res.text().then(function (txt) {
        var json = null;
        try { json = JSON.parse(txt); } catch (e) { /* not JSON */ }
        if (!json) throw new ApiError('The server sent an unexpected response. Please try again.', res.status);
        if (json.data && json.data.csrf) C.csrf = json.data.csrf;
        if (!json.success) {
          if (res.status === 401 && C.user && !opt.noRedirect) {
            location.href = D.url('login.php?next=' + encodeURIComponent(location.pathname.replace(C.base || '', '').replace(/^\//, '') + location.search));
          }
          throw new ApiError(json.message || 'Request failed.', res.status, (json.data && json.data.errors) || {});
        }
        json.data = json.data || {};
        json.data._message = json.message;
        return json.data;
      });
    }, function () { throw new ApiError('Network error — check your connection and try again.', 0); });
  };

  /** Run an API call with a button spinner + toasts. Returns promise of data (or undefined on failure). */
  D.act = function (btn, call, okMsg) {
    if (btn) { btn.disabled = true; btn.classList.add('is-loading'); }
    return call().then(function (data) {
      if (btn) { btn.disabled = false; btn.classList.remove('is-loading'); }
      var m = okMsg === undefined ? data._message : okMsg;
      if (m) D.toast(m, 'success');
      return data;
    }, function (err) {
      if (btn) { btn.disabled = false; btn.classList.remove('is-loading'); }
      D.toast(err.message || 'Something went wrong.', 'error');
      return undefined;
    });
  };

  /* ---------------- forms ---------------- */
  D.clearErrors = function (form) {
    form.querySelectorAll('.field.error').forEach(function (f) { f.classList.remove('error'); });
    var s = form.querySelector('.field-error-summary'); if (s) { s.classList.remove('show'); s.textContent = ''; }
  };
  D.showErrors = function (form, errors) {
    var first = null;
    Object.keys(errors || {}).forEach(function (name) {
      var input = form.querySelector('[name="' + name + '"]') || form.querySelector('#' + name);
      var field = input && input.closest('.field');
      if (!field) return;
      field.classList.add('error');
      var msg = field.querySelector('.err-msg');
      if (!msg) { msg = document.createElement('div'); msg.className = 'err-msg'; field.appendChild(msg); }
      msg.textContent = errors[name];
      if (!first) first = input;
    });
    if (first && first.focus) { first.focus(); }
  };

  /* generic AJAX form: <form data-ajax="api/..."  data-success="redirect|reload|none"> */
  document.addEventListener('submit', function (e) {
    var form = e.target.closest('form[data-ajax]');
    if (!form) return;
    e.preventDefault();
    D.clearErrors(form);
    var btn = form.querySelector('[type=submit]');
    var fd = new FormData(form);
    var pw1 = form.querySelector('input[name=password]'), pw2 = form.querySelector('input[name=password2]');
    if (pw1 && pw2 && form.dataset.ajax.indexOf('login') === -1 && pw1.value !== pw2.value) {
      D.showErrors(form, { password2: 'Passwords do not match.' }); return;
    }
    D.act(btn, function () { return D.api(form.dataset.ajax, { method: 'POST', form: fd }); }, false).then(function (data) {
      if (!data) return;
      if (data.redirect) { D.toast(data._message || 'Done.', 'success'); setTimeout(function () { location.href = data.redirect; }, 350); return; }
      D.toast(data._message || 'Done.', 'success');
      if (form.dataset.success === 'reset') form.reset();
    });
    // field-level errors from rejected promise are shown below
  }, true);
  // re-wrap D.act failures for ajax forms to show field errors
  var _act = D.act;
  D.act = function (btn, call, okMsg) {
    var form = btn && btn.closest ? btn.closest('form[data-ajax]') : null;
    return _act(btn, function () {
      return call().catch(function (err) { if (form && err.errors) D.showErrors(form, err.errors); throw err; });
    }, okMsg);
  };

  /* password show/hide */
  D.actions['toggle-pass'] = function (el) {
    var input = document.getElementById(el.dataset.target);
    if (!input) return;
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    el.textContent = show ? 'HIDE' : 'SHOW';
  };

  /* ---------------- modals ---------------- */
  var pendingConfirm = null;
  D.confirm = function (title, body, cb, danger, okLabel) {
    var o = document.getElementById('confirmModal');
    o.querySelector('.cm-title').textContent = title;
    o.querySelector('.cm-body').textContent = body || '';
    var ok = o.querySelector('.cm-ok');
    ok.className = 'btn ' + (danger ? 'btn-danger' : 'btn-primary') + ' cm-ok';
    ok.textContent = okLabel || (danger ? 'Yes, continue' : 'Confirm');
    pendingConfirm = cb;
    o.classList.add('open');
    ok.focus();
  };
  function closeConfirm() { document.getElementById('confirmModal').classList.remove('open'); pendingConfirm = null; }
  D.modal = function (html, onOpen) {
    var o = document.getElementById('formModal');
    document.getElementById('formModalBox').innerHTML = html;
    o.classList.add('open');
    var f = o.querySelector('input:not([type=hidden]),textarea,select');
    if (f) setTimeout(function () { f.focus(); }, 30);
    if (onOpen) onOpen(o);
    return o;
  };
  D.closeModal = function () { document.getElementById('formModal').classList.remove('open'); };
  D.actions['close-modal'] = D.closeModal;

  /* ---------------- chip (tag) input ---------------- */
  D.chipInput = function (container, initial, suggestions) {
    if (!container) return;
    var values = (initial || []).slice();
    var input = container.querySelector('input');
    if (suggestions && suggestions.length) {
      var dl = document.createElement('datalist'); dl.id = 'dl-' + Math.random().toString(36).slice(2, 8);
      dl.innerHTML = suggestions.map(function (s) { return '<option value="' + D.esc(s) + '">'; }).join('');
      container.appendChild(dl); input.setAttribute('list', dl.id);
    }
    function render() {
      container.querySelectorAll('.chip').forEach(function (c) { c.remove(); });
      values.forEach(function (v, i) {
        var c = document.createElement('span'); c.className = 'chip';
        c.innerHTML = D.esc(v) + '<button type="button" aria-label="Remove ' + D.esc(v) + '">×</button>';
        c.querySelector('button').addEventListener('click', function () { values.splice(i, 1); render(); });
        container.insertBefore(c, input);
      });
    }
    function add(v) {
      v = String(v || '').trim().replace(/,$/, '').slice(0, 60);
      if (!v || values.some(function (x) { return x.toLowerCase() === v.toLowerCase(); }) || values.length >= 20) return;
      values.push(v); render();
    }
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); add(input.value); input.value = ''; }
      else if (e.key === 'Backspace' && !input.value && values.length) { values.pop(); render(); }
    });
    input.addEventListener('change', function () { if (input.value) { add(input.value); input.value = ''; } });
    input.addEventListener('blur', function () { add(input.value); input.value = ''; });
    container._getValues = function () { add(input.value); input.value = ''; return values.slice(); };
    render();
  };

  /* ---------------- action delegation ---------------- */
  D.on = function (name, fn) { D.actions[name] = fn; };
  document.addEventListener('click', function (e) {
    var o = document.getElementById('confirmModal');
    if (o && e.target === o) closeConfirm();
    var fm = document.getElementById('formModal');
    if (fm && e.target === fm) D.closeModal();

    var el = e.target.closest('[data-action]');
    if (el) {
      var name = el.getAttribute('data-action');
      if (name === 'toggle-sidebar') { var sb = document.getElementById('appSidebar'); if (sb) sb.classList.toggle('mobile-open'); return; }
      if (name === 'toggle-notif') { toggleNotif(); return; }
      if (name === 'toggle-usermenu') { var ud = document.getElementById('userDropdown'), nd = document.getElementById('notifDropdown'); if (nd) nd.classList.remove('open'); ud.classList.toggle('open'); return; }
      if (name === 'logout') { logout(); return; }
      if (name === 'mark-all-read') { markAllRead(); return; }
      if (D.actions[name]) { e.preventDefault(); D.actions[name](el, e); return; }
    }
    var pg = e.target.closest('.pagination [data-page]');
    if (pg && !pg.disabled && D.onPage) { D.onPage(parseInt(pg.dataset.page, 10)); return; }

    if (!e.target.closest('.dropdown')) document.querySelectorAll('.dropdown.open').forEach(function (d) { d.classList.remove('open'); });
    if (!e.target.closest('.app-sidebar') && !e.target.closest('[data-action="toggle-sidebar"]')) {
      var s2 = document.getElementById('appSidebar'); if (s2) s2.classList.remove('mobile-open');
    }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    var o = document.getElementById('confirmModal');
    if (o && o.classList.contains('open')) { closeConfirm(); return; }
    var fm = document.getElementById('formModal');
    if (fm && fm.classList.contains('open')) { D.closeModal(); return; }
    var dd = document.querySelectorAll('.dropdown.open');
    if (dd.length) { dd.forEach(function (d) { d.classList.remove('open'); }); return; }
    var sb = document.getElementById('appSidebar'); if (sb) sb.classList.remove('mobile-open');
  });
  window.addEventListener('DOMContentLoaded', function () {
    var o = document.getElementById('confirmModal');
    if (!o) return;
    o.querySelector('.cm-cancel').addEventListener('click', closeConfirm);
    o.querySelector('.cm-ok').addEventListener('click', function () { var cb = pendingConfirm; closeConfirm(); if (cb) cb(); });
  });

  /* ---------------- session ---------------- */
  function logout() {
    D.api('api/auth/logout.php', { method: 'POST', noRedirect: true }).then(function (d) { location.href = d.redirect || D.url('index.php'); },
      function () { location.href = D.url('index.php'); });
  }

  /* ---------------- notifications dropdown ---------------- */
  function setUnread(n, m) {
    var dot = document.getElementById('notifDot');
    if (dot && n != null) dot.hidden = !n;
    var sb = document.getElementById('sbMsgCount');
    if (sb && m != null) { sb.textContent = m; sb.hidden = !m; }
  }
  D.setUnread = setUnread;
  function renderNotifPanel(list) {
    var panel = document.getElementById('notifPanel');
    if (!panel) return;
    panel.innerHTML = '<div class="dd-head" style="display:flex;justify-content:space-between;align-items:center;"><b>Notifications</b>' +
      (list.some(function (n) { return !n.read; }) ? '<button class="link-btn" data-action="mark-all-read">Mark all read</button>' : '') + '</div>' +
      (list.length ? list.map(function (n) {
        return '<a class="notif-item ' + (n.read ? 'read' : '') + '" href="' + D.esc(n.link || D.url('pages/notifications.php')) + '" data-notif-id="' + n.id + '">' +
          '<span class="n-dot"></span><span><span class="n-text">' + D.esc(n.body) + '</span><span class="n-time">' + D.timeAgo(n.createdAt) + '</span></span></a>';
      }).join('') : '<div style="padding:24px 12px;text-align:center;color:var(--ink-soft);font-size:13px;">No notifications yet.</div>') +
      '<div class="divider" style="margin:6px 0;"></div><a href="' + D.url('pages/notifications.php') + '" style="text-align:center;font-weight:700;">See all</a>';
    panel.querySelectorAll('[data-notif-id]').forEach(function (a) {
      a.addEventListener('click', function () {
        // mark read in the background; navigation proceeds normally
        D.api('api/notifications/read.php', { method: 'POST', data: { id: a.dataset.notifId } }).catch(function () {});
      });
    });
  }
  function toggleNotif() {
    var nd = document.getElementById('notifDropdown'), ud = document.getElementById('userDropdown');
    if (ud) ud.classList.remove('open');
    var opening = !nd.classList.contains('open');
    nd.classList.toggle('open');
    if (opening) {
      D.api('api/notifications/list.php', { query: { limit: 8 } }).then(function (d) { renderNotifPanel(d.notifications); setUnread(d.unread, null); },
        function (err) { document.getElementById('notifPanel').innerHTML = '<div style="padding:20px;color:var(--ink-soft);font-size:13px;">' + D.esc(err.message) + '</div>'; });
    }
  }
  function markAllRead() {
    D.api('api/notifications/read.php', { method: 'POST', data: { all: true } }).then(function () {
      document.querySelectorAll('.notif-item').forEach(function (n) { n.classList.add('read'); });
      var b = document.querySelector('[data-action="mark-all-read"]'); if (b) b.remove();
      setUnread(0, null);
      if (D.onNotifsRead) D.onNotifsRead();
    }, function (err) { D.toast(err.message, 'error'); });
  }
  function pollUnread() {
    if (document.hidden || !C.user) return;
    D.api('api/messages/unread.php', { noRedirect: true }).then(function (d) { setUnread(d.notifications, d.messages); }, function () {});
  }

  /* ---------------- boot ---------------- */
  window.addEventListener('DOMContentLoaded', function () {
    if (C.user) setInterval(pollUnread, 30000);
    var view = D.views[C.page];
    var root = document.getElementById('viewRoot');
    if (view && root) {
      try { view(root, C.params || {}); }
      catch (err) { if (window.console) console.error(err); D.errorState(root, 'This page could not be displayed.'); }
    }
  });
})();
