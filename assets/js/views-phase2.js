/* Docket Phase 2 views: hourly time tracking, skill tests, referrals, agencies. */
(function () {
  'use strict';
  var D = window.Docket, C = D.cfg, esc = D.esc, U = D.url, me = C.user || {};
  var isClient = me.role === 'client';

  function hm(min) { min = Math.max(0, Math.round(min)); return Math.floor(min / 60) + ':' + ('0' + (min % 60)).slice(-2); }
  function fmtWeek(start, end) {
    var a = new Date(start + 'T00:00:00Z'), b = new Date(end + 'T00:00:00Z'), o = { month: 'short', day: 'numeric', timeZone: 'UTC' };
    return a.toLocaleDateString(undefined, o) + ' – ' + b.toLocaleDateString(undefined, Object.assign({ year: 'numeric' }, o));
  }
  D.sheetBadge = function (s) {
    var m = { open: ['badge-grey', 'Open'], submitted: ['badge-gold', 'Awaiting approval'], approved: ['badge-teal', 'Approved & paid'], rejected: ['badge-coral', 'Sent back'] }[s] || ['badge-grey', s];
    return '<span class="status-pill ' + m[0] + '">' + m[1] + '</span>';
  };

  /* ============================ shared ticking timer ============================ */
  var tick = null;
  function startTicker(el, startedAtIso, serverNowIso) {
    clearInterval(tick);
    var offset = Date.now() - new Date(serverNowIso).getTime(), start = new Date(startedAtIso).getTime();
    function paint() { var s = Math.max(0, Math.floor((Date.now() - offset - start) / 1000)); el.textContent = ('0' + Math.floor(s / 3600)).slice(-2) + ':' + ('0' + Math.floor(s % 3600 / 60)).slice(-2) + ':' + ('0' + s % 60).slice(-2); }
    paint(); tick = setInterval(paint, 1000);
  }

  /* ============================ time & billing panel ============================ */
  D.timePanel = function (contract, host, reloadContract) {
    if (!host) return;
    var st = { week: '' };
    function load() {
      host.innerHTML = '<div class="card"><div class="page-loading"><span class="spinner"></span></div></div>';
      D.api('api/time/list.php', { query: { contractId: contract.id, week: st.week } }).then(draw, function (e) { host.innerHTML = '<div class="card">' + D.emptyState('⚠', 'Could not load time', e.message) + '</div>'; });
    }
    function draw(d) {
      var k = d.contract, w = d.week, sheet = d.sheet, canLog = k.isFreelancerSide && k.status === 'active' && d.editable;
      var over = k.weeklyLimit && d.minutes > k.limitMinutes;
      var days = [];
      for (var i = 0; i < 7; i++) { var dt = new Date(new Date(w.start + 'T00:00:00Z').getTime() + i * 86400000), iso = dt.toISOString().slice(0, 10); if (iso <= d.serverNow.slice(0, 10)) days.push(iso); }
      var pct = k.limitMinutes ? Math.min(100, Math.round(d.minutes / k.limitMinutes * 100)) : 0;
      var run = d.running;
      var timerHtml = '';
      if (canLog && w.isCurrent) {
        if (run && run.contractId === k.id) timerHtml = '<div class="timer-box running"><div><div class="fine-print">Timer running</div><div class="timer-clock" id="tClock">00:00:00</div></div><div style="flex:1;min-width:160px;"><input type="text" id="tDesc" maxlength="255" placeholder="What did you work on?" value="' + esc(run.description || '') + '" style="width:100%;"></div><button class="btn btn-danger" id="tStop">Stop</button></div>';
        else if (run) timerHtml = '<div class="alert alert-info"><span>ⓘ</span><span>You have a timer running on <b>' + esc(run.jobTitle) + '</b>. Stop it there before starting another.</span></div>';
        else timerHtml = '<div class="timer-box"><div style="flex:1;min-width:160px;"><input type="text" id="tDesc" maxlength="255" placeholder="What are you about to work on?" style="width:100%;"></div><button class="btn btn-teal" id="tStart">▶ Start timer</button></div>';
      }
      host.innerHTML = '<div class="card"><div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;"><h3 style="font-size:16px;">Time &amp; weekly billing</h3>' +
        '<div class="week-nav"><button class="btn btn-sm btn-ghost" id="wPrev">‹</button><b style="font-size:13.5px;">' + fmtWeek(w.start, w.end) + '</b><button class="btn btn-sm btn-ghost" id="wNext" ' + (w.next ? '' : 'disabled') + '>›</button></div></div>' +
        '<div class="grid grid-3" style="margin:14px 0;"><div class="stat-card"><div class="sc-label">Hours this week</div><div class="sc-value" data-nocount>' + hm(d.minutes) + '</div>' + (k.weeklyLimit ? '<div class="progress-track" style="margin-top:8px;"><div class="progress-fill" style="width:' + pct + '%;' + (over ? 'background:var(--coral);' : '') + '"></div></div><div class="sc-sub">of ' + k.weeklyLimit + ' h weekly limit</div>' : '<div class="sc-sub">No weekly limit</div>') + '</div>' +
        '<div class="stat-card"><div class="sc-label">Amount</div><div class="sc-value" data-nocount>' + D.fmtMoney(sheet && sheet.status !== 'open' && sheet.status !== 'rejected' ? sheet.amount : d.amount) + '</div><div class="sc-sub">at ' + D.fmtMoney(k.hourlyRate) + '/h</div></div>' +
        '<div class="stat-card"><div class="sc-label">Week status</div><div style="margin-top:8px;">' + D.sheetBadge(sheet ? sheet.status : 'open') + '</div></div></div>' +
        (sheet && sheet.status === 'rejected' ? '<div class="alert alert-warn" style="margin-bottom:12px;"><span>!</span><span><b>Sent back by the client:</b> ' + esc(sheet.note || '') + '</span></div>' : '') +
        timerHtml +
        (canLog ? '<form id="manualForm" class="manual-row"><select name="date" aria-label="Date">' + days.map(function (x) { return '<option value="' + x + '"' + (x === d.serverNow.slice(0, 10) ? ' selected' : '') + '>' + D.fmtDate(x) + '</option>'; }).join('') + '</select>' +
          '<input name="hours" type="number" min="0" max="16" placeholder="h" aria-label="Hours" style="width:70px;"><input name="mins" type="number" min="0" max="59" placeholder="min" aria-label="Minutes" style="width:76px;">' +
          '<input name="description" type="text" maxlength="255" placeholder="What did you work on?" style="flex:1;min-width:150px;"><button class="btn btn-outline" type="submit">Add time</button></form><div class="err-msg" id="mfErr" style="display:block;"></div>' : '') +
        '<div style="margin-top:10px;">' + (d.entries.length ? '<div class="table-wrap"><table class="dtable"><thead><tr><th>Date</th><th>Who</th><th>Work</th><th>Time</th><th></th></tr></thead><tbody>' + d.entries.map(function (e) {
          return '<tr><td>' + D.fmtDate(e.date) + '</td><td>' + esc(e.user.name.split(' ')[0]) + '</td><td>' + esc(e.description || '—') + (e.source === 'timer' ? ' <span class="fine-print">⏱</span>' : '') + '</td><td>' + (e.running ? '<span class="badge badge-teal">running</span>' : hm(e.minutes) + ' h') + '</td><td>' + (e.canDelete ? '<button class="link-btn" data-del="' + e.id + '">Remove</button>' : '') + '</td></tr>'; }).join('') + '</tbody></table></div>' :
          '<div class="fine-print" style="padding:14px 0;">No time logged this week' + (canLog ? ' — start the timer or add time above.' : '.') + '</div>') + '</div>' +
        '<div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:14px;">' +
        (k.isFreelancerSide && k.status === 'active' && d.editable && d.minutes > 0 && w.start <= d.serverNow.slice(0, 10) ? '<button class="btn btn-primary" id="submitWeek">Submit week for approval — ' + hm(d.minutes) + ' h · ' + D.fmtMoney(d.amount) + '</button>' : '') +
        (k.isClient && sheet && sheet.status === 'submitted' ? '<button class="btn btn-teal" id="approveWeek">Approve &amp; pay ' + D.fmtMoney(sheet.amount) + '</button><button class="btn btn-outline" id="rejectWeek">Send back</button>' : '') +
        (sheet && sheet.status === 'approved' ? '<a class="btn btn-ghost" target="_blank" href="' + U('pages/invoice.php?timesheet=' + sheet.id + '&contract=' + k.id) + '">' + (k.isClient ? 'Invoice' : 'Statement') + '</a>' : '') + '</div>' +
        (d.history.length > 0 ? '<div class="divider"></div><h4 style="font-size:14px;margin-bottom:8px;">Weekly billing history</h4><div class="table-wrap"><table class="dtable"><thead><tr><th>Week</th><th>Hours</th><th>Amount</th><th>Status</th></tr></thead><tbody>' + d.history.map(function (h) {
          return '<tr><td><button class="link-btn" data-week="' + h.weekStart + '">' + fmtWeek(h.weekStart, h.weekEnd) + '</button></td><td>' + hm(h.minutes) + '</td><td>' + D.fmtMoney(h.amount) + '</td><td>' + D.sheetBadge(h.status) + '</td></tr>'; }).join('') + '</tbody></table></div>' : '') + '</div>';

      clearInterval(tick);
      var $ = function (id) { return document.getElementById(id); };
      if ($('tClock')) startTicker($('tClock'), run.startedAt, d.serverNow);
      $('wPrev').addEventListener('click', function () { st.week = w.prev; load(); });
      if (w.next) $('wNext').addEventListener('click', function () { st.week = w.next; load(); });
      host.querySelectorAll('[data-week]').forEach(function (b) { b.addEventListener('click', function () { st.week = b.dataset.week; load(); window.scrollTo({ top: host.offsetTop - 80, behavior: 'smooth' }); }); });
      function act(btn, path, data, after) { D.act(btn, function () { return D.api(path, { method: 'POST', data: data }); }).then(function (r) { if (r) { (after || load)(r); } }); }
      if ($('tStart')) $('tStart').addEventListener('click', function () { act($('tStart'), 'api/time/start.php', { contractId: k.id, description: $('tDesc').value }); });
      if ($('tStop')) $('tStop').addEventListener('click', function () { act($('tStop'), 'api/time/stop.php', { description: $('tDesc').value }); });
      host.querySelectorAll('[data-del]').forEach(function (b) { b.addEventListener('click', function () { D.confirm('Remove this entry?', 'The logged time is deleted.', function () { act(b, 'api/time/delete.php', { id: b.dataset.del }); }, true); }); });
      var mf = $('manualForm');
      if (mf) mf.addEventListener('submit', function (e) {
        e.preventDefault(); $('mfErr').textContent = '';
        var mins = (parseInt(mf.elements.hours.value, 10) || 0) * 60 + (parseInt(mf.elements.mins.value, 10) || 0);
        D.act(mf.querySelector('[type=submit]'), function () { return D.api('api/time/add.php', { method: 'POST', data: { contractId: k.id, date: mf.elements.date.value, minutes: mins, description: mf.elements.description.value } }).catch(function (err) { var m = err.errors && (err.errors.minutes || err.errors.description || err.errors.date); if (m) $('mfErr').textContent = m; throw err; }); }).then(function (r) { if (r) load(); });
      });
      if ($('submitWeek')) $('submitWeek').addEventListener('click', function () { D.confirm('Submit this week?', 'You will not be able to change this week\'s time after submitting, unless the client sends it back.', function () { act($('submitWeek'), 'api/time/submit.php', { contractId: k.id, weekStart: w.start }, function () { load(); if (reloadContract) reloadContract(); }); }); });
      if ($('approveWeek')) $('approveWeek').addEventListener('click', function () { D.confirm('Approve and pay ' + D.fmtMoney(sheet.amount) + '?', 'The hours are billed and the freelancer is paid (simulated). This cannot be undone.', function () { act($('approveWeek'), 'api/time/decide.php', { id: sheet.id, action: 'approve' }, function () { if (D.confetti) D.confetti(); load(); if (reloadContract) reloadContract(); }); }); });
      if ($('rejectWeek')) $('rejectWeek').addEventListener('click', function () {
        D.modal('<h3>Send this timesheet back</h3><form class="modal-form" id="rjForm" style="margin-top:12px;"><div class="field"><label>What should be fixed?</label><textarea name="note" maxlength="1000"></textarea><div class="err-msg"></div></div><div class="gmodal-actions"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button class="btn btn-primary" type="submit">Send back</button></div></form>');
        var f = document.getElementById('rjForm');
        f.addEventListener('submit', function (ev) { ev.preventDefault(); D.clearErrors(f); D.act(f.querySelector('[type=submit]'), function () { return D.api('api/time/decide.php', { method: 'POST', data: { id: sheet.id, action: 'reject', note: f.elements.note.value } }).catch(function (err) { D.showErrors(f, err.errors); throw err; }); }).then(function (r) { if (r) { D.closeModal(); load(); } }); });
      });
    }
    load();
  };

  /* ============================ timesheets overview ============================ */
  D.views.timesheets = function (root) {
    root.innerHTML = '<div class="page-head"><div><h1>Timesheets</h1><p class="sub">' + (isClient ? 'Hours your freelancers logged on hourly contracts.' : 'Track hours on your hourly contracts. Billing is weekly.') + '</p></div></div><div id="tsBox"><div class="page-loading"><span class="spinner"></span></div></div>';
    D.api('api/time/overview.php').then(function (d) {
      var box = document.getElementById('tsBox'), out = '';
      if (d.running) out += '<div class="timer-box running" style="margin-bottom:16px;"><div><div class="fine-print">Timer running on ' + esc(d.running.jobTitle) + '</div><div class="timer-clock" id="oClock">00:00:00</div></div><a class="btn btn-outline" href="' + U('pages/contract-details.php?id=' + d.running.contractId) + '">Open contract</a></div>';
      if (d.attention.length) out += '<div class="card" style="margin-bottom:16px;border-color:var(--gold-dark);"><h3 style="font-size:16px;margin-bottom:10px;">' + (isClient ? 'Waiting for your approval' : 'Sent back to you') + '</h3>' + d.attention.map(function (s) {
        return '<div class="kv-row" style="align-items:center;"><span><b>' + esc(s.jobTitle) + '</b><div class="fine-print">' + fmtWeek(s.weekStart, s.weekEnd) + ' · ' + hm(s.minutes) + ' h · ' + D.fmtMoney(s.amount) + (s.note ? ' · “' + esc(s.note) + '”' : '') + '</div></span><a class="btn btn-sm btn-primary" href="' + U('pages/contract-details.php?id=' + s.contractId) + '">' + (isClient ? 'Review' : 'Fix & resubmit') + '</a></div>'; }).join('') + '</div>';
      out += d.contracts.length ? '<div class="table-wrap"><table class="dtable"><thead><tr><th>Contract</th><th>' + (isClient ? 'Freelancer' : 'Client') + '</th><th>Rate</th><th>This week</th><th>Status</th><th></th></tr></thead><tbody>' + d.contracts.map(function (c) {
        return '<tr><td><a href="' + U('pages/contract-details.php?id=' + c.id) + '" style="font-weight:600;">' + esc(c.jobTitle) + '</a><div class="fine-print">' + D.badges.contract(c.status) + '</div></td><td>' + esc(c.other ? c.other.name : '') + '</td><td>' + D.fmtMoney(c.hourlyRate) + '/h</td>' +
          '<td>' + hm(c.weekMinutes) + ' h' + (c.weeklyLimit ? ' / ' + c.weeklyLimit + ' h' : '') + ' · ' + D.fmtMoney(c.weekAmount) + '</td><td>' + D.sheetBadge(c.sheetStatus) + '</td><td><a class="btn btn-sm btn-outline" href="' + U('pages/contract-details.php?id=' + c.id) + '">' + (isClient ? 'Open' : 'Track time') + '</a></td></tr>'; }).join('') + '</tbody></table></div>' :
        D.emptyState('⏱', 'No hourly contracts yet', isClient ? 'When you hire someone on an hourly job, their timesheets appear here.' : 'When a client hires you on an hourly job, you track your time here.');
      box.innerHTML = out;
      if (d.running) startTicker(document.getElementById('oClock'), d.running.startedAt, d.serverNow);
    }, function (e) { D.errorState(root, e.message); });
  };

  /* ============================ skill tests ============================ */
  D.views['skill-tests'] = function (root) {
    root.innerHTML = '<div class="page-head"><div><h1>Skill tests</h1><p class="sub">Pass a test to earn a verified-skill badge on your profile. Clients can see it next to your proposals.</p></div></div><div id="stBox"><div class="page-loading"><span class="spinner"></span></div></div>';
    D.api('api/tests/list.php').then(function (d) {
      document.getElementById('stBox').innerHTML = d.tests.length ? '<div class="grid grid-2">' + d.tests.map(function (t) {
        var action = t.passed ? '<span class="badge badge-teal">✓ Passed · ' + t.passed.score + '%</span>' :
          (t.retakeAt ? '<span class="fine-print">Last score ' + t.lastScore + '%. Retake on ' + D.fmtDate(t.retakeAt) + '</span>' :
            '<a class="btn btn-primary btn-sm" href="' + U('pages/skill-test.php?id=' + t.id) + '">' + (t.inProgress ? 'Resume test' : 'Take test') + '</a>');
        return '<div class="job-card"><div class="job-card-top"><div><h3>' + esc(t.title) + '</h3><div class="badge-row"><span class="badge badge-grey">' + t.questions + ' questions</span><span class="badge badge-grey">' + t.timeLimit + ' min</span><span class="badge badge-grey">Pass at ' + t.passPercent + '%</span></div></div></div>' +
          '<p class="jc-desc">' + esc(t.description || '') + '</p><div style="margin-top:12px;">' + action + '</div></div>'; }).join('') + '</div>' :
        D.emptyState('✓', 'No tests available yet', 'Check back soon.');
    }, function (e) { D.errorState(root, e.message); });
  };

  D.views['skill-test'] = function (root) {
    var tid = D.param('id'), timer = null;
    D.loading(root);
    D.api('api/tests/start.php', { method: 'POST', data: { testId: tid } }).then(run, function (e) {
      root.innerHTML = D.emptyState('ⓘ', 'Cannot start this test', e.message, '<a class="btn btn-primary" style="margin-top:12px;" href="' + U('pages/skill-tests.php') + '">Back to tests</a>');
    });
    function run(d) {
      var answers = {}, left = d.secondsLeft, qs = d.questions;
      root.innerHTML = '<div class="breadcrumb"><a href="' + U('pages/skill-tests.php') + '">Skill tests</a> / ' + esc(d.test.title) + '</div>' +
        '<div class="page-head"><div><h1>' + esc(d.test.title) + '</h1><p class="sub">' + qs.length + ' questions · pass at ' + d.test.passPercent + '% · you can leave and resume until the time runs out.</p></div><div class="timer-box" style="padding:10px 16px;"><div class="timer-clock" id="qClock">--:--</div></div></div>' +
        '<form id="testForm">' + qs.map(function (q, i) {
          return '<div class="card" style="margin-bottom:14px;"><div style="font-weight:700;margin-bottom:10px;">' + (i + 1) + '. ' + esc(q.question) + '</div>' + q.options.map(function (o, j) {
            return '<label class="checkbox-row" style="display:flex;gap:10px;padding:8px 10px;border:1px solid var(--line);border-radius:10px;margin-bottom:6px;cursor:pointer;"><input type="radio" name="q' + q.id + '" value="' + j + '"> <span>' + esc(o) + '</span></label>'; }).join('') + '</div>'; }).join('') +
        '<button class="btn btn-primary" type="submit" id="tSubmit">Submit answers</button></form>';
      var form = document.getElementById('testForm'), clock = document.getElementById('qClock'), done = false;
      function paint() { clock.textContent = ('0' + Math.floor(left / 60)).slice(-2) + ':' + ('0' + left % 60).slice(-2); if (left <= 0 && !done) { finish(true); } }
      function finish(auto) {
        if (done) return; done = true; clearInterval(timer);
        qs.forEach(function (q) { var c = form.querySelector('input[name="q' + q.id + '"]:checked'); if (c) answers[q.id] = parseInt(c.value, 10); });
        D.act(document.getElementById('tSubmit'), function () { return D.api('api/tests/submit.php', { method: 'POST', data: { attemptId: d.attemptId, answers: answers } }); }, false).then(function (r) {
          if (!r) { done = false; return; }
          if (r.passed && D.confetti) D.confetti();
          root.innerHTML = '<div class="card" style="max-width:560px;margin:30px auto;text-align:center;"><div style="font-size:44px;">' + (r.passed ? '🎉' : (r.expired ? '⏰' : '📚')) + '</div><h1 style="font-size:24px;margin:8px 0;">' + (r.passed ? 'You passed!' : (r.expired ? 'Time ran out' : 'Not quite this time')) + '</h1>' +
            '<p style="color:var(--ink-soft);">' + (r.expired ? 'This attempt did not count.' : 'You scored <b>' + r.score + '%</b> (' + r.correct + ' of ' + r.total + ' correct). Pass mark: ' + r.passPercent + '%.') + '</p>' +
            (r.passed ? '<p>A verified-skill badge now appears on your profile.</p>' : '<p class="fine-print">You can retake it on ' + esc(r.retakeOn || '') + '.</p>') +
            '<a class="btn btn-primary" style="margin-top:14px;" href="' + U('pages/skill-tests.php') + '">Back to tests</a></div>';
        });
      }
      form.addEventListener('submit', function (e) { e.preventDefault(); var unanswered = qs.filter(function (q) { return !form.querySelector('input[name="q' + q.id + '"]:checked'); }).length; if (unanswered) { D.confirm('Submit with ' + unanswered + ' unanswered?', 'Unanswered questions count as wrong.', function () { finish(false); }, true); } else finish(false); });
      paint(); timer = setInterval(function () { left--; paint(); }, 1000);
    }
  };

  /* ============================ referrals ============================ */
  D.views.referrals = function (root) {
    D.loading(root);
    D.api('api/referrals/summary.php').then(function (d) {
      var s = d.stats;
      root.innerHTML = '<div class="page-head"><div><h1>Refer &amp; earn</h1><p class="sub">Invite people to Docket. When someone you invite gets their first payment, you earn <b>' + D.fmtMoney(d.bonus) + '</b>.</p></div></div>' +
        '<div class="card"><h3 style="font-size:16px;margin-bottom:8px;">Your referral link</h3><div style="display:flex;gap:8px;flex-wrap:wrap;"><input type="text" id="refLink" readonly value="' + esc(d.link) + '" style="flex:1;min-width:240px;"><button class="btn btn-primary" id="copyRef">Copy link</button></div>' +
        '<div class="fine-print" style="margin-top:8px;">Your code: <b class="mono">' + esc(d.code) + '</b> · Share it anywhere. Sign-ups from the same network as you, or more than 10 in a day, do not earn bonuses.</div></div>' +
        '<div class="grid grid-4" style="margin-top:18px;">' + D.statCard('Sign-ups', s.signups) + D.statCard('Waiting for first payment', s.pending) + D.statCard('Bonuses earned', D.fmtMoney(s.earned), s.rewarded + ' rewarded') + D.statCard('Available to withdraw', D.fmtMoney(s.available)) + '</div>' +
        (s.available > 0 ? '<div style="margin:16px 0;"><button class="btn btn-outline" id="refWd">Withdraw ' + D.fmtMoney(s.available) + '</button></div>' : '') +
        '<div class="card" style="margin-top:18px;"><h3 style="font-size:16px;margin-bottom:10px;">Your referrals</h3>' + (d.referrals.length ? '<div class="table-wrap"><table class="dtable"><thead><tr><th>Person</th><th>Joined</th><th>Status</th><th>Reward</th></tr></thead><tbody>' + d.referrals.map(function (r) {
          return '<tr><td>' + esc(r.name) + '</td><td>' + D.timeAgo(r.createdAt) + '</td><td><span class="badge ' + ({ pending: 'badge-gold', rewarded: 'badge-teal', rejected: 'badge-coral' }[r.status]) + '">' + r.status + '</span>' + (r.reason && r.status === 'rejected' ? '<div class="fine-print">' + esc(r.reason) + '</div>' : '') + '</td><td>' + (r.reward ? D.fmtMoney(r.reward) : '—') + '</td></tr>'; }).join('') + '</tbody></table></div>' :
          D.emptyState('🎁', 'No referrals yet', 'Share your link with friends and colleagues.')) + '</div>';
      document.getElementById('copyRef').addEventListener('click', function () {
        var i = document.getElementById('refLink'); i.select();
        (navigator.clipboard ? navigator.clipboard.writeText(i.value) : Promise.reject()).then(function () { D.toast('Link copied.', 'success'); }, function () { document.execCommand && document.execCommand('copy'); D.toast('Link copied.', 'success'); });
      });
      var wd = document.getElementById('refWd');
      if (wd) wd.addEventListener('click', function () { D.confirm('Withdraw ' + D.fmtMoney(s.available) + '?', 'Records a simulated withdrawal of your available balance.', function () { D.act(wd, function () { return D.api('api/payments/withdraw.php', { method: 'POST', data: {} }); }).then(function (r) { if (r) D.views.referrals(root); }); }); });
    }, function (e) { D.errorState(root, e.message); });
  };

  /* ============================ agency (manage) ============================ */
  D.views.agency = function (root) {
    function load() {
      D.loading(root);
      D.api('api/agencies/mine.php').then(draw, function (e) { D.errorState(root, e.message, load); });
    }
    function form(a) {
      return '<form id="agForm" class="card" novalidate><h3 style="font-size:16px;margin-bottom:12px;">' + (a ? 'Agency details' : 'Create your agency') + '</h3>' +
        '<div class="field"><label>Agency name</label><input name="name" maxlength="100" value="' + esc(a ? a.name : '') + '"><div class="err-msg"></div></div>' +
        '<div class="field"><label>Tagline</label><input name="tagline" maxlength="160" value="' + esc(a ? (a.tagline || '') : '') + '" placeholder="One line about what your team does"></div>' +
        '<div class="field"><label>About</label><textarea name="description" maxlength="2000">' + esc(a ? (a.description || '') : '') + '</textarea></div>' +
        '<button class="btn btn-primary" type="submit">' + (a ? 'Save changes' : 'Create agency') + '</button></form>';
    }
    function draw(d) {
      var a = d.agency, owner = a && a.myRole === 'owner';
      var invites = d.invites.length ? '<div class="card" style="border-color:var(--gold-dark);margin-bottom:16px;"><h3 style="font-size:16px;margin-bottom:10px;">Invitations to join an agency</h3>' + d.invites.map(function (i) {
        return '<div class="kv-row" style="align-items:center;"><span><b>' + esc(i.name) + '</b><div class="fine-print">Invited by ' + esc(i.owner) + ' · your share ' + i.share + '% of payments on agency contracts</div></span><span style="display:flex;gap:8px;"><button class="btn btn-sm btn-teal" data-inv="accept" data-id="' + i.agencyId + '">Accept</button><button class="btn btn-sm btn-ghost" data-inv="decline" data-id="' + i.agencyId + '">Decline</button></span></div>'; }).join('') + '</div>' : '';
      root.innerHTML = '<div class="page-head"><div><h1>My agency</h1><p class="sub">' + (a ? '<b>' + esc(a.name) + '</b> · ' + a.members.filter(function (m) { return m.status === 'active'; }).length + ' active member(s) · you are ' + (owner ? 'the team lead' : 'a member') : 'Team up with other freelancers: apply to jobs together and split payments automatically.') + '</p></div>' + (a ? '<a class="btn btn-outline" href="' + U('agency.php?id=' + a.id) + '" target="_blank">View public page</a>' : '') + '</div>' + invites +
        (!a ? '<div class="two-col"><div>' + form(null) + '</div><div class="card"><h4 style="font-size:14px;margin-bottom:8px;">How agencies work</h4><ul style="padding-left:18px;font-size:13.5px;color:var(--ink-soft);line-height:1.8;"><li>You are the <b>team lead</b>; invite other Docket freelancers.</li><li>Apply to a job “as my agency” — the client hires the team under one contract.</li><li>Every member can log time and deliver milestones on agency contracts.</li><li>Each payment is split automatically using the shares you set (you keep at least 10%).</li></ul></div></div>' :
        '<div class="two-col"><div>' + (owner ? form(a) : '<div class="card"><h3 style="font-size:20px;">' + esc(a.name) + '</h3><p class="sub" style="color:var(--ink-soft);">' + esc(a.tagline || '') + '</p><p style="font-size:14px;white-space:pre-wrap;">' + esc(a.description || '') + '</p></div>') +
          '<div class="card" style="margin-top:18px;"><h3 style="font-size:16px;margin-bottom:12px;">Team</h3>' + a.members.map(function (m) {
            return '<div class="kv-row" style="align-items:center;gap:10px;"><span style="display:flex;gap:10px;align-items:center;">' + D.avatar({ id: m.userId, name: m.name, avatar: m.avatar, initials: m.initials }, 36) + '<span><b>' + esc(m.name) + '</b>' + (m.isMe ? ' <span class="fine-print">(you)</span>' : '') + '<div class="fine-print">' + (m.role === 'owner' ? 'Team lead · keeps ' + m.share + '%' : (m.status === 'invited' ? 'Invitation pending · ' : '') + 'Share ' + m.share + '%') + '</div></span></span>' +
              '<span style="display:flex;gap:6px;flex-wrap:wrap;">' + (owner && m.role === 'member' ? '<button class="btn btn-sm btn-outline" data-share="' + m.userId + '" data-cur="' + m.share + '" data-name="' + esc(m.name) + '">Set share</button><button class="btn btn-sm btn-ghost" style="color:#C1432D;" data-remove="' + m.userId + '">Remove</button>' : '') +
              (!owner && m.isMe ? '<button class="btn btn-sm btn-ghost" style="color:#C1432D;" data-leave="1">Leave agency</button>' : '') + '</span></div>'; }).join('') +
          (owner ? '<div class="divider"></div><h4 style="font-size:14px;margin-bottom:8px;">Invite a freelancer</h4><form id="invForm" style="display:flex;gap:8px;flex-wrap:wrap;"><input name="email" type="email" placeholder="their Docket email" style="flex:2;min-width:180px;"><input name="share" type="number" min="0" max="90" step="1" placeholder="Share %" style="width:100px;"><button class="btn btn-primary" type="submit">Invite</button></form><div class="err-msg" id="invErr" style="display:block;"></div>' : '') + '</div></div>' +
        '<div><div class="grid" style="gap:14px;">' + D.statCard('Billed by the agency', D.fmtMoney(a.billed)) + D.statCard('Your earnings from the agency', D.fmtMoney(a.myEarnings)) + '</div>' +
          '<div class="card" style="margin-top:16px;"><h4 style="font-size:14px;margin-bottom:8px;">Agency contracts</h4>' + (a.contracts.length ? a.contracts.map(function (c) { return '<div class="kv-row"><span><a href="' + U('pages/contract-details.php?id=' + c.id) + '">' + esc(c.jobTitle) + '</a><div class="fine-print">' + c.type + '</div></span>' + D.badges.contract(c.status) + '</div>'; }).join('') : '<div class="fine-print">No contracts yet. Apply to a job “as my agency”.</div>') + '</div>' +
          (owner ? '<div class="card" style="margin-top:16px;"><button class="btn btn-ghost btn-block" style="color:#C1432D;" id="delAg">Delete agency</button></div>' : '') + '</div></div>');
      wire(d);
    }
    function wire(d) {
      var a = d.agency;
      var ag = document.getElementById('agForm');
      if (ag) ag.addEventListener('submit', function (e) {
        e.preventDefault(); D.clearErrors(ag);
        D.act(ag.querySelector('[type=submit]'), function () { return D.api('api/agencies/save.php', { method: 'POST', data: { name: ag.elements.name.value, tagline: ag.elements.tagline.value, description: ag.elements.description.value } }).catch(function (err) { D.showErrors(ag, err.errors); throw err; }); }).then(function (r) { if (r) load(); });
      });
      root.querySelectorAll('[data-inv]').forEach(function (b) { b.addEventListener('click', function () { D.act(b, function () { return D.api('api/agencies/respond.php', { method: 'POST', data: { agencyId: b.dataset.id, action: b.dataset.inv } }); }).then(function (r) { if (r) load(); }); }); });
      var inv = document.getElementById('invForm');
      if (inv) inv.addEventListener('submit', function (e) { e.preventDefault(); document.getElementById('invErr').textContent = ''; D.act(inv.querySelector('[type=submit]'), function () { return D.api('api/agencies/invite.php', { method: 'POST', data: { email: inv.elements.email.value, share: inv.elements.share.value || 0 } }).catch(function (err) { var m = err.errors && (err.errors.email || err.errors.share); if (m) document.getElementById('invErr').textContent = m; throw err; }); }).then(function (r) { if (r) load(); }); });
      root.querySelectorAll('[data-share]').forEach(function (b) { b.addEventListener('click', function () {
        D.modal('<h3>Revenue share for ' + esc(b.dataset.name) + '</h3><p class="fine-print" style="margin-top:4px;">Percentage of every future payment on agency contracts. Max 90% across all members.</p><form class="modal-form" id="shForm" style="margin-top:12px;"><div class="field"><input name="share" type="number" min="0" max="90" step="0.5" value="' + b.dataset.cur + '"></div><div class="gmodal-actions"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button class="btn btn-primary" type="submit">Save</button></div></form>');
        var f = document.getElementById('shForm'); f.addEventListener('submit', function (e) { e.preventDefault(); D.act(f.querySelector('[type=submit]'), function () { return D.api('api/agencies/member.php', { method: 'POST', data: { action: 'share', userId: b.dataset.share, share: f.elements.share.value } }); }).then(function (r) { if (r) { D.closeModal(); load(); } }); });
      }); });
      root.querySelectorAll('[data-remove]').forEach(function (b) { b.addEventListener('click', function () { D.confirm('Remove this member?', 'They lose access to agency contracts.', function () { D.act(b, function () { return D.api('api/agencies/member.php', { method: 'POST', data: { action: 'remove', userId: b.dataset.remove } }); }).then(function (r) { if (r) load(); }); }, true); }); });
      var lv = root.querySelector('[data-leave]'); if (lv) lv.addEventListener('click', function () { D.confirm('Leave this agency?', 'You will lose access to its contracts.', function () { D.act(lv, function () { return D.api('api/agencies/member.php', { method: 'POST', data: { action: 'leave' } }); }).then(function (r) { if (r) load(); }); }, true); });
      var del = document.getElementById('delAg'); if (del) del.addEventListener('click', function () { D.confirm('Delete "' + a.name + '"?', 'Members are removed. Not possible while agency contracts are active.', function () { D.act(del, function () { return D.api('api/agencies/delete.php', { method: 'POST', data: {} }); }).then(function (r) { if (r) load(); }); }, true); });
    }
    load();
  };
})();
