/* Docket views: dashboard, jobs, job details, post/edit job, proposals. All data comes from /api/*. */
(function () {
  'use strict';
  var D = window.Docket, C = D.cfg, esc = D.esc, U = D.url;
  var me = C.user || {};
  var jobsUrl = function (id) { return U('pages/job-details.php?id=' + id); };

  /* ---------- shared card renderers ---------- */
  D.jobCard = function (j, opts) {
    opts = opts || {};
    var canSave = me.role === 'freelancer' && !opts.hideSave;
    return '<div class="job-card"><div class="job-card-top"><div style="min-width:0;">' +
      '<a href="' + jobsUrl(j.id) + '"><h3>' + esc(j.title) + '</h3></a>' +
      '<div class="badge-row">' + D.badges.job(j.status) + '<span class="badge badge-gold">' + esc(D.budgetRange(j)) + '</span>' +
      '<span class="badge badge-grey">' + esc(j.experienceLevel) + '</span>' + (j.urgency === 'urgent' ? '<span class="badge badge-coral">Urgent</span>' : '') +
      (j.isFlagged && me.role === 'admin' ? '<span class="pill-flag">Flagged</span>' : '') + '</div></div>' +
      (canSave ? '<button class="save-btn ' + (j.saved ? 'saved' : '') + '" data-action="toggle-save-job" data-id="' + j.id + '" title="Save job" aria-label="Save job">' + (j.saved ? '★' : '☆') + '</button>' : '') +
      '</div><p class="jc-desc">' + esc(j.description.slice(0, 150)) + (j.description.length > 150 ? '…' : '') + '</p>' +
      '<div class="badge-row">' + j.skills.slice(0, 4).map(function (s) { return '<span class="skill-tag">' + esc(s) + '</span>'; }).join('') + '</div>' +
      '<div class="jc-meta"><span>' + esc(j.durationEstimate || '') + '</span><span>' + j.proposalsCount + ' proposal' + (j.proposalsCount === 1 ? '' : 's') + '</span><span>' + D.timeAgo(j.createdAt) + '</span>' +
      '<span>' + esc(j.client.company) + (j.client.paymentVerified ? ' ✓' : '') + '</span></div></div>';
  };
  function jobCardOwner(j) {
    return '<div class="job-card"><div class="job-card-top"><div style="min-width:0;"><a href="' + jobsUrl(j.id) + '"><h3>' + esc(j.title) + '</h3></a>' +
      '<div class="badge-row">' + D.badges.job(j.status) + '<span class="badge badge-grey">' + j.proposalsCount + ' proposals</span>' +
      (j.isFlagged ? '<span class="pill-flag">Flagged</span>' : '') + '</div></div></div>' +
      '<div class="jc-meta" style="margin-top:14px;padding-top:14px;"><span>Posted ' + D.timeAgo(j.createdAt) + '</span><span>' + esc(D.budgetRange(j)) + '</span></div>' +
      '<div style="display:flex;gap:8px;margin-top:14px;flex-wrap:wrap;">' +
      '<a class="btn btn-sm btn-outline" href="' + U('pages/job-applications.php?job=' + j.id) + '">View proposals</a>' +
      '<a class="btn btn-sm btn-ghost" href="' + jobsUrl(j.id) + '">View job</a>' +
      (['open', 'closed', 'draft', 'pending'].indexOf(j.status) > -1 ? '<a class="btn btn-sm btn-ghost" href="' + U('pages/post-job.php?id=' + j.id) + '">Edit</a>' : '') +
      '</div></div>';
  }
  D.actions['toggle-save-job'] = function (el) {
    D.act(el, function () { return D.api('api/jobs/save.php', { method: 'POST', data: { id: el.dataset.id } }); }).then(function (d) {
      if (!d) return;
      el.classList.toggle('saved', d.saved);
      el.textContent = el.classList.contains('save-btn') && el.dataset.long ? (d.saved ? '★ Saved' : '☆ Save job') : (d.saved ? '★' : '☆');
      if (D.onSaveToggle) D.onSaveToggle(el, d.saved);
    });
  };

  /* =============================== DASHBOARD =============================== */
  D.views.dashboard = function (root) {
    D.loading(root);
    D.api('api/misc/dashboard.php').then(function (d) {
      var s = d.stats, first = esc(me.name.split(' ')[0]);
      if (d.role === 'client') {
        root.innerHTML =
          '<div class="page-head"><div><h1>' + D.greeting() + ', ' + first + ' 👋</h1><p class="sub">Here\'s what\'s happening across your jobs today.</p></div>' +
          '<a class="btn btn-coral" href="' + U('pages/post-job.php') + '">Post a job</a></div>' +
          '<div class="grid grid-4">' + D.statCard('Active jobs', s.activeJobs) + D.statCard('Applications', s.applications, s.newApplications + ' awaiting review') +
          D.statCard('Active contracts', s.activeContracts) + D.statCard('Completed projects', s.completedProjects) + '</div>' +
          '<div class="grid grid-4" style="margin-top:16px;">' + D.statCard('Total spent', D.fmtMoney(s.totalSpent), 'Released to freelancers') + D.statCard('In escrow', D.fmtMoney(s.inEscrow), 'Funded, not yet released') +
          D.statCard('Work to review', s.awaitingReview + s.timesheetsToReview, s.awaitingReview + ' milestones · ' + s.timesheetsToReview + ' timesheets') + D.statCard('Profile', d.completion + '%', 'Company profile complete') + '</div>' +
          '<div class="two-col" style="margin-top:22px;"><div>' +
          '<div class="card"><h3 style="font-size:16px;margin-bottom:14px;">Your jobs</h3>' +
          (d.jobs.length ? d.jobs.map(function (j) {
            return '<div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid var(--line);gap:10px;"><div>' +
              '<a href="' + jobsUrl(j.id) + '" style="font-weight:700;font-size:14px;">' + esc(j.title) + '</a><div style="font-size:12.5px;color:var(--ink-soft);margin-top:3px;">' +
              j.proposalsCount + ' proposal' + (j.proposalsCount === 1 ? '' : 's') + ' · ' + D.timeAgo(j.createdAt) + '</div></div>' + D.badges.job(j.status) + '</div>';
          }).join('') + '<a class="link-btn" style="display:inline-block;margin-top:12px;" href="' + U('pages/my-jobs.php') + '">All my jobs →</a>'
            : D.emptyState('▥', 'No jobs posted yet', 'Post your first job to start receiving proposals.', '<a class="btn btn-primary" style="margin-top:12px;" href="' + U('pages/post-job.php') + '">Post a job</a>')) + '</div>' +
          '<div class="card" style="margin-top:18px;"><h3 style="font-size:16px;margin-bottom:14px;">Recent proposals</h3>' +
          (d.applications.length ? d.applications.map(function (p) {
            return '<div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid var(--line);gap:10px;">' +
              '<div style="display:flex;gap:10px;align-items:center;min-width:0;">' + D.avatar(p.freelancer, 34) + '<div style="min-width:0;"><div style="font-weight:700;font-size:13.5px;">' + esc(p.freelancer.name) +
              '</div><div style="font-size:12px;color:var(--ink-soft);">on ' + esc(p.jobTitle) + '</div></div></div>' +
              '<a class="btn btn-sm btn-outline" href="' + U('pages/job-applications.php?job=' + p.jobId) + '">Review</a></div>';
          }).join('') : D.emptyState('✎', 'No new proposals', 'When freelancers apply to your jobs, they will show up here.')) + '</div></div>' +
          '<div><div class="card"><h3 style="font-size:16px;margin-bottom:12px;">Quick actions</h3><div style="display:flex;flex-direction:column;gap:8px;">' +
          '<a class="btn btn-outline btn-block" href="' + U('pages/post-job.php') + '">Post a job</a>' +
          '<a class="btn btn-outline btn-block" href="' + U('pages/applications.php') + '">Review proposals</a>' +
          '<a class="btn btn-outline btn-block" href="' + U('pages/freelancers.php') + '">Find talent</a>' +
          '<a class="btn btn-outline btn-block" href="' + U('pages/messages.php') + '">Messages</a>' +
          '<a class="btn btn-outline btn-block" href="' + U('pages/contracts.php') + '">Manage contracts</a></div></div>' +
          '<div class="card" style="margin-top:18px;"><h3 style="font-size:16px;margin-bottom:10px;">Company profile</h3><div class="sc-sub">Completion</div>' +
          '<div class="progress-track" style="margin:6px 0 10px;"><div class="progress-fill" style="width:' + d.completion + '%;"></div></div>' +
          '<a class="link-btn" href="' + U('pages/profile.php') + '">Complete your profile →</a></div></div></div>';
        return;
      }
      root.innerHTML =
        '<div class="page-head"><div><h1>' + D.greeting() + ', ' + first + ' 👋</h1><p class="sub">Here\'s your activity at a glance today.</p></div>' +
        '<a class="btn btn-coral" href="' + U('pages/jobs.php') + '">Find work</a></div>' +
        '<div class="grid grid-4">' + D.statCard('Available balance', D.fmtMoney(s.available), 'Ready to withdraw') + D.statCard('Pending balance', D.fmtMoney(s.pending), 'In escrow, not yet released') +
        D.statCard('Total earnings', D.fmtMoney(s.totalEarnings)) + D.statCard('Active contracts', s.activeContracts) + '</div>' +
        '<div class="grid grid-4" style="margin-top:16px;">' + D.statCard('Open applications', s.pendingApplications) + D.statCard('Completed projects', s.completedProjects) +
        D.statCard('Hours this week', s.hoursThisWeek + ' h', s.milestonesDue + ' milestones to deliver') + D.statCard('Profile', d.completion + '%', 'Profile complete') + '</div>' +
        (s.agencyInvites ? '<div class="alert alert-success" style="margin-top:18px;"><span>⚑</span><span>You were invited to join an agency. <a class="link-btn" href="' + U('pages/agency.php') + '">View invitation</a></span></div>' : '') +
        (s.pendingInvites ? '<div class="alert alert-success" style="margin-top:18px;"><span>✉</span><span>You have <b>' + s.pendingInvites + '</b> pending job invitation' + (s.pendingInvites === 1 ? '' : 's') + '. <a class="link-btn" href="' + U('pages/invitations.php') + '">View invitations</a></span></div>' : '') +
                (d.completion < 100 ? '<div class="alert alert-warn" style="margin-top:18px;"><span>ⓘ</span><span>Your profile is ' + d.completion + '% complete. <a class="link-btn" href="' + U('pages/profile.php') + '">Finish it</a> — clients are more likely to reply to complete profiles.</span></div>' : '') +
        '<div class="two-col" style="margin-top:22px;"><div><div class="card"><h3 style="font-size:16px;margin-bottom:14px;">Recommended jobs</h3>' +
        (d.recommended.length ? d.recommended.map(function (j) {
          return '<div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid var(--line);gap:10px;"><div>' +
            '<a href="' + jobsUrl(j.id) + '" style="font-weight:700;font-size:14px;">' + esc(j.title) + '</a><div style="font-size:12.5px;color:var(--ink-soft);margin-top:3px;">' +
            esc(j.client.company) + ' · ' + esc(D.money(j)) + '</div></div><a class="btn btn-sm btn-outline" href="' + jobsUrl(j.id) + '">View</a></div>';
        }).join('') : D.emptyState('⌕', 'No open jobs right now', 'Check back soon.')) +
        '<a class="link-btn" style="display:inline-block;margin-top:14px;" href="' + U('pages/jobs.php') + '">Browse all open jobs →</a></div>' +
        '<div class="card" style="margin-top:18px;"><h3 style="font-size:16px;margin-bottom:14px;">My proposals</h3>' +
        (d.applications.length ? d.applications.map(function (p) {
          return '<div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid var(--line);gap:10px;"><div>' +
            '<a href="' + jobsUrl(p.jobId) + '" style="font-weight:700;font-size:14px;">' + esc(p.jobTitle) + '</a><div style="font-size:12px;color:var(--ink-soft);margin-top:3px;">Sent ' + D.timeAgo(p.createdAt) + '</div></div>' +
            D.badges.application(p.status) + '</div>';
        }).join('') : D.emptyState('✎', 'No proposals yet', 'Send your first proposal to start working.', '<a class="btn btn-primary" style="margin-top:12px;" href="' + U('pages/jobs.php') + '">Find work</a>')) + '</div></div>' +
        '<div><div class="card"><h3 style="font-size:16px;margin-bottom:12px;">Quick actions</h3><div style="display:flex;flex-direction:column;gap:8px;">' +
        '<a class="btn btn-outline btn-block" href="' + U('pages/jobs.php') + '">Find work</a><a class="btn btn-outline btn-block" href="' + U('pages/applications.php') + '">My proposals</a>' +
        '<a class="btn btn-outline btn-block" href="' + U('pages/messages.php') + '">Messages</a><a class="btn btn-outline btn-block" href="' + U('pages/payments.php') + '">Withdraw earnings</a></div></div>' +
        '<div class="card" style="margin-top:18px;"><h3 style="font-size:16px;margin-bottom:10px;">Profile completion</h3>' +
        '<div class="progress-track" style="margin:6px 0 10px;"><div class="progress-fill" style="width:' + d.completion + '%;"></div></div><span class="sc-sub">' + d.completion + '% complete</span><br>' +
        '<a class="link-btn" href="' + U('pages/freelancer-profile.php?id=' + me.id) + '">View public profile →</a></div></div></div>';
    }).catch(function (e) { D.errorState(root, e.message, function () { D.views.dashboard(root); }); });
  };

  /* =============================== JOB BROWSE =============================== */
  D.views.jobs = function (root) {
    var f = { q: D.param('q'), category: D.param('category'), budgetType: D.param('budgetType'), experience: D.param('experience'), minBudget: D.param('minBudget'), maxBudget: D.param('maxBudget'), sort: D.param('sort', 'newest'), page: parseInt(D.param('page', 1), 10) || 1 };
    var cats = [];
    root.innerHTML = '<div class="page-head"><div><h1>Find work</h1><p class="sub" id="jobsSub">Loading jobs…</p></div></div>' +
      '<div class="app-search" style="display:block;max-width:none;margin-bottom:14px;"><input type="search" id="jobSearchInput" placeholder="Search job title, skill or keyword…" value="' + esc(f.q) + '"></div>' +
      '<div class="badge-row" id="catChips" style="margin-bottom:10px;"></div>' +
      '<div class="filter-bar"><select id="fBudgetType" class="filter-chip"><option value="">Any budget type</option><option value="fixed">Fixed price</option><option value="hourly">Hourly</option></select>' +
      '<select id="fExp" class="filter-chip"><option value="">Any experience level</option><option>Entry</option><option>Intermediate</option><option>Expert</option></select>' +
      '<input type="number" id="fMin" min="0" placeholder="Min $" value="' + esc(f.minBudget) + '" aria-label="Minimum budget"><input type="number" id="fMax" min="0" placeholder="Max $" value="' + esc(f.maxBudget) + '" aria-label="Maximum budget">' +
      '<select id="fSort" class="filter-chip"><option value="newest">Newest</option><option value="budget-high">Budget: high to low</option><option value="budget-low">Budget: low to high</option><option value="proposals">Most proposals</option></select>' +
      '<button class="link-btn" id="fClear" hidden>Clear filters</button>' + (me.role === 'freelancer' ? '<button class="btn btn-sm btn-outline" id="fSave" style="margin-left:auto;">🔔 Save search &amp; get alerts</button>' : '') + '</div><div id="jobsList"></div><div id="jobsPager"></div>';
    var $ = function (id) { return document.getElementById(id); };
    $('fBudgetType').value = f.budgetType; $('fExp').value = f.experience; $('fSort').value = f.sort;

    function chips() {
      $('catChips').innerHTML = '<button class="filter-chip ' + (!f.category ? 'active' : '') + '" data-cat="">All categories</button>' +
        cats.map(function (c) { return '<button class="filter-chip ' + (String(f.category) === String(c.id) ? 'active' : '') + '" data-cat="' + c.id + '">' + esc(c.name) + '</button>'; }).join('');
    }
    function load() {
      $('jobsList').innerHTML = '<div class="page-loading"><span class="spinner"></span></div>';
      var q = { q: f.q, category: f.category, budgetType: f.budgetType, experience: f.experience, minBudget: f.minBudget, maxBudget: f.maxBudget, sort: f.sort, page: f.page };
      history.replaceState(null, '', location.pathname + (D.qs(q) ? '?' + D.qs(q) : ''));
      $('fClear').hidden = !(f.q || f.category || f.budgetType || f.experience || f.minBudget || f.maxBudget);
      D.api('api/jobs/list.php', { query: q }).then(function (d) {
        $('jobsSub').textContent = d.total + ' open job' + (d.total === 1 ? '' : 's') + ' match' + (d.total === 1 ? 'es' : '') + ' your filters.';
        $('jobsList').innerHTML = d.jobs.length ? '<div class="grid grid-2">' + d.jobs.map(function (j) { return D.jobCard(j); }).join('') + '</div>' :
          D.emptyState('⌕', 'No jobs match your filters', 'Try widening your search or clearing filters.', '<button class="btn btn-outline" style="margin-top:12px;" id="fClear2">Clear filters</button>');
        $('jobsPager').innerHTML = D.pagination(d.page, d.pages);
        var c2 = $('fClear2'); if (c2) c2.addEventListener('click', clear);
        D.onPage = function (p) { f.page = p; load(); window.scrollTo({ top: 0, behavior: 'smooth' }); };
        if (window.Docket.staggerRefresh) window.Docket.staggerRefresh();
      }, function (e) { $('jobsList').innerHTML = D.emptyState('⚠', 'Could not load jobs', e.message); });
    }
    function clear() { f = { q: '', category: '', budgetType: '', experience: '', minBudget: '', maxBudget: '', sort: 'newest', page: 1 }; $('jobSearchInput').value = ''; $('fBudgetType').value = ''; $('fExp').value = ''; $('fMin').value = ''; $('fMax').value = ''; $('fSort').value = 'newest'; chips(); load(); }
    $('fClear').addEventListener('click', clear);
    if ($('fSave')) $('fSave').addEventListener('click', function () {
      if (!(f.q || f.category || f.budgetType || f.experience || f.minBudget || f.maxBudget)) { D.toast('Set a keyword or filter first, then save the search.', 'error'); return; }
      var cname = (cats.filter(function (c) { return String(c.id) === String(f.category); })[0] || {}).name;
      D.modal('<h3>Save this search</h3><form class="modal-form" id="ssForm" style="margin-top:12px;"><div class="field"><label>Name</label><input name="name" maxlength="80" value="' + esc(f.q || cname || 'My search') + '"><div class="err-msg"></div></div>' +
        '<label class="checkbox-row"><input type="checkbox" name="alerts" checked> Alert me when a new matching job is posted</label>' +
        '<div class="gmodal-actions"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button class="btn btn-primary" type="submit">Save search</button></div></form>');
      var fm = document.getElementById('ssForm');
      fm.addEventListener('submit', function (e) {
        e.preventDefault(); D.clearErrors(fm);
        var data = { name: fm.elements.name.value, alerts: fm.elements.alerts.checked, q: f.q, category: f.category, budgetType: f.budgetType, experience: f.experience, minBudget: f.minBudget, maxBudget: f.maxBudget };
        D.act(fm.querySelector('[type=submit]'), function () { return D.api('api/searches/save.php', { method: 'POST', data: data }).catch(function (err) { D.showErrors(fm, err.errors); throw err; }); }).then(function (r) { if (r) D.closeModal(); });
      });
    });
    $('jobSearchInput').addEventListener('input', D.debounce(function (e) { f.q = e.target.value; f.page = 1; load(); }, 350));
    $('fBudgetType').addEventListener('change', function (e) { f.budgetType = e.target.value; f.page = 1; load(); });
    $('fExp').addEventListener('change', function (e) { f.experience = e.target.value; f.page = 1; load(); });
    $('fSort').addEventListener('change', function (e) { f.sort = e.target.value; f.page = 1; load(); });
    $('fMin').addEventListener('input', D.debounce(function (e) { f.minBudget = e.target.value; f.page = 1; load(); }, 450));
    $('fMax').addEventListener('input', D.debounce(function (e) { f.maxBudget = e.target.value; f.page = 1; load(); }, 450));
    $('catChips').addEventListener('click', function (e) { var b = e.target.closest('[data-cat]'); if (!b) return; f.category = b.dataset.cat; f.page = 1; chips(); load(); });
    D.api('api/jobs/meta.php').then(function (m) { cats = m.categories; chips(); }, function () {});
    chips(); load();
  };

  /* =============================== JOB DETAIL =============================== */
  D.views['job-details'] = function (root) {
    var id = D.param('id');
    D.loading(root);
    D.api('api/jobs/get.php', { query: { id: id } }).then(function (d) { render(d.job); }, function (e) {
      root.innerHTML = D.emptyState('⚠', 'Job not found', e.message, '<a class="btn btn-primary" style="margin-top:14px;" href="' + U('pages/jobs.php') + '">Browse jobs</a>');
    });
    function render(job) {
      var isOwner = me.id === job.clientId, isFree = me.role === 'freelancer', app = job.myApplication;
      var ownerBtns = '';
      if (isOwner) {
        ownerBtns = '<a class="btn btn-primary btn-block" href="' + U('pages/job-applications.php?job=' + job.id) + '">View ' + job.proposalsCount + ' proposal' + (job.proposalsCount === 1 ? '' : 's') + '</a>';
        if (['open', 'closed', 'draft', 'pending'].indexOf(job.status) > -1) ownerBtns += '<a class="btn btn-outline btn-block" style="margin-top:8px;" href="' + U('pages/post-job.php?id=' + job.id) + '">Edit job</a>';
        if (job.status === 'open') ownerBtns += '<button class="btn btn-outline btn-block" style="margin-top:8px;" data-job-act="close">Close job to new proposals</button>';
        if (job.status === 'closed') ownerBtns += '<button class="btn btn-outline btn-block" style="margin-top:8px;" data-job-act="reopen">Reopen job</button>';
        if (job.status === 'draft') ownerBtns += '<button class="btn btn-coral btn-block" style="margin-top:8px;" data-job-act="publish">Publish job</button>';
        if (['in_progress', 'completed'].indexOf(job.status) === -1) ownerBtns += '<button class="btn btn-ghost btn-block" style="margin-top:8px;color:#C1432D;" data-job-act="delete">Delete job</button>';
      }
      var freeBtns = '';
      if (isFree) {
        if (app && app.status !== 'withdrawn') freeBtns = '<div class="alert alert-success"><span>✓</span><span>You applied ' + D.timeAgo(app.createdAt) + '. Status: ' + D.badges.application(app.status) + '</span></div>' +
          '<a class="btn btn-outline btn-block" style="margin-top:8px;" href="' + U('pages/applications.php') + '">View my proposals</a>';
        else if (job.status === 'open') freeBtns = '<a class="btn btn-primary btn-block" href="' + U('pages/apply.php?job=' + job.id) + '">' + (app ? 'Apply again' : 'Submit a proposal') + '</a>';
        else freeBtns = '<div class="alert alert-info"><span>ⓘ</span><span>This job is no longer accepting proposals.</span></div>';
        freeBtns += '<button class="save-btn ' + (job.saved ? 'saved' : '') + '" data-long="1" style="width:100%;margin-top:8px;border-radius:10px;" data-action="toggle-save-job" data-id="' + job.id + '">' + (job.saved ? '★ Saved' : '☆ Save job') + '</button>';
      }
      if (!isOwner) freeBtns += '<button class="btn btn-ghost btn-block" data-action="report-job" data-id="' + job.id + '">Report job</button>';
      if (!isOwner) freeBtns += '<a class="btn btn-ghost btn-block" href="' + U('pages/messages.php?with=' + job.clientId) + '">Message client</a>';
      root.innerHTML =
        '<div class="breadcrumb"><a href="' + U(me.role === 'client' ? 'pages/my-jobs.php' : 'pages/jobs.php') + '">' + (me.role === 'client' ? 'My jobs' : 'Find work') + '</a> / ' + esc(job.title) + '</div>' +
        '<div class="two-col"><div><div class="card"><div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;"><h1 style="font-size:22px;">' + esc(job.title) + '</h1>' + D.badges.job(job.status) + '</div>' +
        '<div class="badge-row" style="margin-top:10px;"><span class="badge badge-gold">' + esc(D.budgetRange(job)) + '</span><span class="badge badge-grey">' + esc(job.experienceLevel) + ' level</span>' +
        (job.durationEstimate ? '<span class="badge badge-grey">' + esc(job.durationEstimate) + '</span>' : '') + '<span class="badge badge-grey">' + (job.locationType === 'remote' ? 'Remote' : esc(job.locationType)) + '</span>' +
        (job.category ? '<span class="badge badge-grey">' + esc(job.category) + '</span>' : '') + (job.deadline ? '<span class="badge badge-grey">Deadline ' + D.fmtDate(job.deadline) + '</span>' : '') +
        (job.nda ? '<span class="badge badge-violet">NDA required</span>' : '') + (job.urgency === 'urgent' ? '<span class="badge badge-coral">Urgent</span>' : '') + '</div>' +
        '<div class="divider"></div><p style="white-space:pre-wrap;line-height:1.6;font-size:14.5px;">' + esc(job.description) + '</p><div class="divider"></div>' +
        '<h4 style="font-size:14px;margin-bottom:8px;">Skills required</h4><div class="badge-row">' + (job.skills.length ? job.skills.map(function (s) { return '<span class="skill-tag">' + esc(s) + '</span>'; }).join('') : '<span class="fine-print">None listed</span>') + '</div>' +
        (job.attachments.length ? '<div class="divider"></div><h4 style="font-size:14px;margin-bottom:8px;">Attachments</h4>' + job.attachments.map(function (a) { return '<div class="file-row"><a href="' + esc(a.url) + '" target="_blank" rel="noopener">📎 ' + esc(a.name) + '</a></div>'; }).join('') : '') +
        '</div></div><div><div class="card" id="jobActions">' + ownerBtns + freeBtns + '</div>' +
        '<div class="card" style="margin-top:16px;"><h4 style="font-size:14px;margin-bottom:10px;">About the client</h4><div style="display:flex;gap:10px;align-items:center;">' +
        '<span class="avatar" style="background:' + D.colorFor(job.client.id) + ';">' + esc(job.client.logoInitials) + '</span><div><a href="' + U('pages/freelancer-profile.php?id=' + job.client.id) + '"><b style="font-size:14px;">' + esc(job.client.company) + '</b></a>' +
        '<div style="font-size:12.5px;color:var(--ink-soft);">' + esc(job.client.location || '') + '</div></div></div><div class="divider"></div>' +
        '<div class="kv-row"><span>Jobs posted</span><span>' + job.client.jobsPosted + '</span></div><div class="kv-row"><span>Total spent</span><span>' + D.fmtMoney(job.client.amountSpent) + '</span></div>' +
        '<div class="kv-row"><span>Payment</span><span>' + (job.client.paymentVerified ? 'Verified ✓' : 'Not verified') + '</span></div><div class="kv-row"><span>Posted</span><span>' + D.fmtDate(job.createdAt) + '</span></div></div></div></div>';

      root.querySelectorAll('[data-job-act]').forEach(function (b) {
        b.addEventListener('click', function () {
          var a = b.dataset.jobAct;
          var run = function () {
            D.act(b, function () { return D.api(a === 'delete' ? 'api/jobs/delete.php' : 'api/jobs/status.php', { method: 'POST', data: { id: job.id, action: a } }); }).then(function (d) {
              if (!d) return; if (d.redirect) { location.href = d.redirect; return; }
              D.api('api/jobs/get.php', { query: { id: job.id } }).then(function (x) { render(x.job); });
            });
          };
          if (a === 'delete') D.confirm('Delete this job?', 'This permanently removes the job and its proposals.', run, true);
          else if (a === 'close') D.confirm('Close this job?', 'Freelancers will no longer be able to send proposals.', run);
          else run();
        });
      });
    }
    D.on('report-job', function (el) { reportModal('job', el.dataset.id, 'Report this job'); });
    D.onSaveToggle = function (el, saved) { if (el.dataset.long) el.textContent = saved ? '★ Saved' : '☆ Save job'; };
  };

  function reportModal(type, id, title) {
    D.modal('<h3>' + esc(title) + '</h3><form class="modal-form" id="reportForm" style="margin-top:12px;"><div class="field"><label>Reason</label><select name="reason"><option>Spam or misleading</option><option>Inappropriate content</option><option>Suspicious payment request</option><option>Misleading budget</option><option>Other</option></select></div>' +
      '<div class="field"><label>Details (optional)</label><textarea name="details" maxlength="2000"></textarea></div><div class="gmodal-actions"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button class="btn btn-primary" type="submit">Submit report</button></div></form>');
    document.getElementById('reportForm').addEventListener('submit', function (e) {
      e.preventDefault(); var fm = e.target;
      D.act(fm.querySelector('[type=submit]'), function () { return D.api('api/misc/report.php', { method: 'POST', data: { targetType: type, targetId: id, reason: fm.elements.reason.value, details: fm.elements.details.value } }); }).then(function (d) { if (d) D.closeModal(); });
    });
  }
  D.reportModal = reportModal;

  /* =============================== POST / EDIT JOB =============================== */
  D.views['post-job'] = function (root) {
    var editId = parseInt(D.param('id', 0), 10) || 0;
    var PJ = { step: 1, data: { skills: [], budgetType: 'fixed', experienceLevel: 'Intermediate', locationType: 'remote', urgency: 'standard', numFreelancers: 1 }, files: [], existing: [], remove: [], status: 'new' };
    var cats = [], skillSuggest = [];
    D.loading(root);
    var calls = [D.api('api/jobs/meta.php')];
    if (editId) calls.push(D.api('api/jobs/get.php', { query: { id: editId } }));
    Promise.all(calls).then(function (r) {
      cats = r[0].categories; skillSuggest = r[0].skills;
      if (editId) {
        var j = r[1].job;
        if (j.clientId !== me.id) throw new D.ApiError('You can only edit your own jobs.', 403);
        PJ.status = j.status;
        PJ.data = { title: j.title, description: j.description, categoryId: j.categoryId, subcategory: j.subcategory || '', budgetType: j.budgetType, budgetMin: j.budgetMin || '', budgetMax: j.budget || '', durationEstimate: j.durationEstimate || '',
          experienceLevel: j.experienceLevel, deadline: j.deadline || '', locationType: j.locationType, numFreelancers: j.numFreelancers, urgency: j.urgency, nda: j.nda, skills: j.skills.slice() };
        PJ.existing = j.attachments;
      }
      draw();
    }).catch(function (e) { D.errorState(root, e.message); });

    var steps = ['Details', 'Scope & budget', 'Requirements', 'Preview'];
    function val(id) { var e = document.getElementById(id); return e ? e.value : ''; }
    function collect() {
      var d = PJ.data;
      if (PJ.step === 1) { d.title = val('pj-title'); d.categoryId = val('pj-category'); d.subcategory = val('pj-subcategory'); d.description = val('pj-desc'); }
      if (PJ.step === 2) {
        var r = document.querySelector('input[name=budgetType]:checked'); d.budgetType = r ? r.value : 'fixed';
        d.budgetMin = val('pj-min'); d.budgetMax = val('pj-max'); d.durationEstimate = val('pj-duration'); d.experienceLevel = val('pj-exp'); d.deadline = val('pj-deadline');
      }
      if (PJ.step === 3) {
        var sk = document.getElementById('pj-skills-input'); if (sk && sk._getValues) d.skills = sk._getValues();
        d.locationType = val('pj-location'); d.numFreelancers = val('pj-numfl') || 1; d.urgency = val('pj-urgency'); d.nda = document.getElementById('pj-nda').checked;
      }
    }
    function sel(opts, cur) { return opts.map(function (o) { return '<option' + (cur === o ? ' selected' : '') + '>' + o + '</option>'; }).join(''); }
    function draw() {
      var d = PJ.data, body = '';
      if (PJ.step === 1) {
        body = '<div class="field"><label>Job title <span class="req">*</span></label><input name="title" id="pj-title" maxlength="150" value="' + esc(d.title || '') + '" placeholder="e.g. Redesign a 6-page marketing site"><div class="err-msg"></div></div>' +
          '<div class="form-grid cols-2" style="margin-top:14px;"><div class="field"><label>Category <span class="req">*</span></label><select name="categoryId" id="pj-category"><option value="">Select a category</option>' +
          cats.map(function (c) { return '<option value="' + c.id + '"' + (String(d.categoryId) === String(c.id) ? ' selected' : '') + '>' + esc(c.name) + '</option>'; }).join('') + '</select><div class="err-msg"></div></div>' +
          '<div class="field"><label>Subcategory</label><input name="subcategory" id="pj-subcategory" maxlength="100" value="' + esc(d.subcategory || '') + '" placeholder="e.g. Web Design"></div></div>' +
          '<div class="field" style="margin-top:14px;"><label>Description <span class="req">*</span></label><textarea name="description" id="pj-desc" maxlength="5000" placeholder="What do you need done? Be specific about scope and deliverables.">' + esc(d.description || '') + '</textarea><div class="err-msg"></div></div>';
      } else if (PJ.step === 2) {
        body = '<div class="field"><label>Budget type</label><div class="role-pick"><label><input type="radio" name="budgetType" value="fixed" ' + (d.budgetType === 'fixed' ? 'checked' : '') + '> Fixed price</label><label><input type="radio" name="budgetType" value="hourly" ' + (d.budgetType === 'hourly' ? 'checked' : '') + '> Hourly</label></div></div>' +
          '<div class="form-grid cols-2" style="margin-top:14px;"><div class="field"><label id="lblMin">Minimum budget (USD)</label><input name="budgetMin" id="pj-min" type="number" min="0" step="1" value="' + esc(d.budgetMin || '') + '"><div class="err-msg"></div></div>' +
          '<div class="field"><label id="lblMax">Maximum budget (USD) <span class="req">*</span></label><input name="budgetMax" id="pj-max" type="number" min="1" step="1" value="' + esc(d.budgetMax || '') + '"><div class="err-msg"></div></div></div>' +
          '<div class="form-grid cols-2" style="margin-top:14px;"><div class="field"><label>Estimated duration</label><select id="pj-duration">' + sel(['Less than 1 week', '1 to 2 weeks', '2 to 4 weeks', '1 to 3 months', '3 to 6 months', 'Ongoing'], d.durationEstimate || '2 to 4 weeks') + '</select></div>' +
          '<div class="field"><label>Experience level</label><select id="pj-exp">' + sel(['Entry', 'Intermediate', 'Expert'], d.experienceLevel) + '</select></div></div>' +
          '<div class="field" style="margin-top:14px;max-width:260px;"><label>Deadline (optional)</label><input name="deadline" id="pj-deadline" type="date" min="' + new Date().toISOString().slice(0, 10) + '" value="' + esc(d.deadline || '') + '"><div class="err-msg"></div></div>';
      } else if (PJ.step === 3) {
        body = '<div class="field"><label>Required skills</label><div class="chip-input" id="pj-skills-input"><input type="text" placeholder="Type a skill and press enter"></div><div class="hint">Skills help the right freelancers find your job.</div></div>' +
          '<div class="form-grid cols-2" style="margin-top:14px;"><div class="field"><label>Location</label><select id="pj-location"><option value="remote"' + (d.locationType === 'remote' ? ' selected' : '') + '>Remote</option><option value="onsite"' + (d.locationType === 'onsite' ? ' selected' : '') + '>On-site</option><option value="hybrid"' + (d.locationType === 'hybrid' ? ' selected' : '') + '>Hybrid</option></select></div>' +
          '<div class="field"><label>Freelancers needed</label><input id="pj-numfl" type="number" min="1" max="20" value="' + (d.numFreelancers || 1) + '"></div></div>' +
          '<div class="field" style="margin-top:14px;"><label>Urgency</label><select id="pj-urgency"><option value="standard"' + (d.urgency === 'standard' ? ' selected' : '') + '>Standard</option><option value="urgent"' + (d.urgency === 'urgent' ? ' selected' : '') + '>Urgent</option></select></div>' +
          '<label class="checkbox-row" style="margin-top:14px;"><input type="checkbox" id="pj-nda" ' + (d.nda ? 'checked' : '') + '> Freelancers must sign an NDA</label>' +
          '<div class="field" style="margin-top:14px;"><label>Attachments (up to 5 · PDF, DOCX, images, ZIP · max ' + Math.round(C.maxUpload / 1048576) + ' MB each)</label><input class="file-input" type="file" id="pj-files" multiple accept=".pdf,.doc,.docx,.txt,.zip,.png,.jpg,.jpeg,.gif,.webp"><div id="pj-filelist" style="margin-top:8px;"></div></div>';
      } else {
        body = '<div class="card" style="background:var(--paper);"><h3 style="font-size:18px;">' + esc(d.title || 'Untitled job') + '</h3><div class="badge-row" style="margin-top:8px;">' +
          '<span class="badge badge-gold">' + esc(D.budgetRange({ budgetType: d.budgetType, budgetMin: parseFloat(d.budgetMin) || 0, budget: parseFloat(d.budgetMax) || parseFloat(d.budgetMin) || 0 })) + '</span><span class="badge badge-grey">' + esc(d.experienceLevel) + '</span><span class="badge badge-grey">' + esc(d.durationEstimate || '') + '</span>' +
          (d.urgency === 'urgent' ? '<span class="badge badge-coral">Urgent</span>' : '') + '</div><p style="margin-top:12px;font-size:14px;color:var(--ink-soft);white-space:pre-wrap;">' + esc(d.description || '') + '</p>' +
          '<div class="badge-row" style="margin-top:10px;">' + (d.skills || []).map(function (s) { return '<span class="skill-tag">' + esc(s) + '</span>'; }).join('') + '</div></div>' +
          '<p class="hint" style="margin-top:14px;">This is how freelancers will see your job. ' + (editId ? '' : 'You can edit it any time after posting.') + '</p>';
      }
      var isDraftish = !editId || PJ.status === 'draft';
      root.innerHTML = '<div class="page-head"><div><h1>' + (editId ? 'Edit job' : 'Post a job') + '</h1><p class="sub">' + (editId ? 'Update your job details.' : 'Free to post. Most jobs get their first proposal within a day.') + '</p></div></div>' +
        '<div class="wizard-steps">' + steps.map(function (s, i) { return '<div class="wizard-step ' + (i + 1 === PJ.step ? 'active' : (i + 1 < PJ.step ? 'done' : '')) + '">' + (i + 1) + '. ' + s + '</div>'; }).join('') + '</div>' +
        '<div class="card"><div id="pjForm">' + body + '</div><div style="display:flex;justify-content:space-between;margin-top:22px;gap:8px;flex-wrap:wrap;">' +
        (PJ.step > 1 ? '<button class="btn btn-outline" id="pjBack">Back</button>' : (isDraftish ? '<button class="btn btn-ghost" id="pjDraft">Save as draft</button>' : '<span></span>')) +
        '<span style="display:flex;gap:8px;flex-wrap:wrap;">' + (PJ.step === 4 && isDraftish ? '<button class="btn btn-outline" id="pjDraft">Save as draft</button>' : '') +
        (PJ.step < 4 ? '<button class="btn btn-primary" id="pjNext">Continue</button>' : '<button class="btn btn-coral" id="pjPublish">' + (editId ? (PJ.status === 'draft' ? 'Publish job' : 'Save changes') : 'Publish job') + '</button>') + '</span></div></div>';

      if (PJ.step === 3) {
        D.chipInput(document.getElementById('pj-skills-input'), d.skills, skillSuggest);
        var fi = document.getElementById('pj-files');
        var list = function () {
          var h = PJ.existing.filter(function (a) { return PJ.remove.indexOf(a.id) === -1; }).map(function (a) { return '<div class="file-row"><span>📎 ' + esc(a.name) + '</span><button type="button" class="link-btn" data-rm-ex="' + a.id + '">Remove</button></div>'; }).join('') +
            PJ.files.map(function (f, i) { return '<div class="file-row"><span>📄 ' + esc(f.name) + ' (' + Math.ceil(f.size / 1024) + ' KB)</span><button type="button" class="link-btn" data-rm-new="' + i + '">Remove</button></div>'; }).join('');
          document.getElementById('pj-filelist').innerHTML = h;
        };
        fi.addEventListener('change', function () {
          Array.prototype.forEach.call(fi.files, function (f) {
            if (f.size > C.maxUpload) { D.toast(f.name + ' is larger than ' + Math.round(C.maxUpload / 1048576) + ' MB.', 'error'); return; }
            if (PJ.files.length + PJ.existing.length - PJ.remove.length >= 5) { D.toast('Up to 5 attachments.', 'error'); return; }
            PJ.files.push(f);
          });
          fi.value = ''; list();
        });
        document.getElementById('pj-filelist').addEventListener('click', function (e) {
          var n = e.target.closest('[data-rm-new]'), x = e.target.closest('[data-rm-ex]');
          if (n) { PJ.files.splice(parseInt(n.dataset.rmNew, 10), 1); list(); }
          if (x) { PJ.remove.push(parseInt(x.dataset.rmEx, 10)); list(); }
        });
        list();
      }
      if (PJ.step === 2) {
        var upd = function () { var h = (document.querySelector('input[name=budgetType]:checked') || {}).value === 'hourly'; document.getElementById('lblMin').textContent = h ? 'Minimum hourly rate (USD)' : 'Minimum budget (USD)'; document.getElementById('lblMax').innerHTML = (h ? 'Maximum hourly rate (USD)' : 'Maximum budget (USD)') + ' <span class="req">*</span>'; };
        document.querySelectorAll('input[name=budgetType]').forEach(function (r) { r.addEventListener('change', upd); }); upd();
      }
      var b = document.getElementById('pjBack'); if (b) b.addEventListener('click', function () { collect(); PJ.step--; draw(); window.scrollTo(0, 0); });
      var n = document.getElementById('pjNext'); if (n) n.addEventListener('click', function () { collect(); if (!validate()) return; PJ.step++; draw(); window.scrollTo(0, 0); });
      var dr = document.getElementById('pjDraft'); if (dr) dr.addEventListener('click', function () { collect(); submit('draft', dr); });
      var pb = document.getElementById('pjPublish'); if (pb) pb.addEventListener('click', function () { submit('publish', pb); });
    }
    function validate() {
      var d = PJ.data, err = {};
      if (PJ.step === 1) {
        if ((d.title || '').trim().length < 5) err.title = 'Title must be at least 5 characters.';
        if (!d.categoryId) err.categoryId = 'Select a category.';
        if ((d.description || '').trim().length < 20) err.description = 'Describe the work in at least 20 characters.';
      }
      if (PJ.step === 2) {
        var mn = parseFloat(d.budgetMin) || 0, mx = parseFloat(d.budgetMax) || 0;
        if (!mx && !mn) err.budgetMax = 'Enter a budget greater than zero.';
        else if (mn && mx && mn > mx) err.budgetMin = 'Minimum cannot be higher than maximum.';
        if (d.deadline && d.deadline < new Date().toISOString().slice(0, 10)) err.deadline = 'Deadline cannot be in the past.';
      }
      if (Object.keys(err).length) { D.showErrors(document.getElementById('pjForm'), err); return false; }
      return true;
    }
    function submit(mode, btn) {
      var d = PJ.data, fd = new FormData();
      ['title', 'description', 'categoryId', 'subcategory', 'budgetType', 'budgetMin', 'budgetMax', 'durationEstimate', 'experienceLevel', 'deadline', 'locationType', 'numFreelancers', 'urgency'].forEach(function (k) { fd.append(k, d[k] == null ? '' : d[k]); });
      fd.append('nda', d.nda ? '1' : '0');
      (d.skills || []).forEach(function (s) { fd.append('skills[]', s); });
      PJ.files.forEach(function (f) { fd.append('attachments[]', f); });
      PJ.remove.forEach(function (id) { fd.append('removeAttachments[]', id); });
      if (mode === 'draft') fd.append('status', 'draft');
      var url = editId ? 'api/jobs/update.php' : 'api/jobs/create.php';
      if (editId) fd.append('id', editId);
      D.act(btn, function () { return D.api(url, { method: 'POST', form: fd }); }).then(function (res) {
        if (!res) return;
        var finish = function () { setTimeout(function () { location.href = res.redirect || U('pages/my-jobs.php'); }, 350); };
        if (editId && PJ.status === 'draft' && mode === 'publish') {
          D.api('api/jobs/status.php', { method: 'POST', data: { id: editId, action: 'publish' } }).then(function (p) { D.toast(p._message, 'success'); finish(); }, function (e) { D.toast(e.message, 'error'); });
        } else finish();
      }, null);
      // field errors: jump to the right step
    }
    // map server-side field errors back onto the wizard
    var _show = D.showErrors;
    D.showErrors = function (form, errors) {
      if (!document.getElementById('pjForm')) return _show(form, errors);
      var s1 = ['title', 'categoryId', 'description', 'subcategory'], s2 = ['budgetType', 'budgetMin', 'budgetMax', 'deadline'];
      var keys = Object.keys(errors || {}), step = PJ.step;
      if (keys.some(function (k) { return s1.indexOf(k) > -1; })) step = 1; else if (keys.some(function (k) { return s2.indexOf(k) > -1; })) step = 2;
      if (step !== PJ.step) { PJ.step = step; draw(); }
      _show(document.getElementById('pjForm'), errors);
    };
  };

  /* =============================== MY JOBS (client) =============================== */
  D.views['my-jobs'] = function (root) {
    var f = { status: D.param('status'), page: 1 };
    root.innerHTML = '<div class="page-head"><div><h1>My jobs</h1><p class="sub">Everything you have posted.</p></div><a class="btn btn-coral" href="' + U('pages/post-job.php') + '">Post a job</a></div>' +
      '<div class="tabbar" id="jobTabs">' + [['', 'All'], ['open', 'Open'], ['in_progress', 'In progress'], ['draft', 'Drafts'], ['closed', 'Closed'], ['completed', 'Completed']].map(function (t) {
        return '<button data-st="' + t[0] + '" class="' + (f.status === t[0] ? 'active' : '') + '">' + t[1] + '</button>'; }).join('') + '</div><div id="myJobs"></div><div id="myJobsPager"></div>';
    function load() {
      var box = document.getElementById('myJobs'); box.innerHTML = '<div class="page-loading"><span class="spinner"></span></div>';
      D.api('api/jobs/list.php', { query: { mine: 1, status: f.status, page: f.page } }).then(function (d) {
        box.innerHTML = d.jobs.length ? '<div class="grid grid-2">' + d.jobs.map(jobCardOwner).join('') + '</div>' :
          D.emptyState('▥', 'No jobs here', f.status ? 'No jobs with this status.' : 'Post a job to start receiving proposals.', '<a class="btn btn-primary" style="margin-top:12px;" href="' + U('pages/post-job.php') + '">Post a job</a>');
        document.getElementById('myJobsPager').innerHTML = D.pagination(d.page, d.pages);
        D.onPage = function (p) { f.page = p; load(); };
      }, function (e) { box.innerHTML = D.emptyState('⚠', 'Could not load jobs', e.message); });
    }
    document.getElementById('jobTabs').addEventListener('click', function (e) {
      var b = e.target.closest('[data-st]'); if (!b) return; f.status = b.dataset.st; f.page = 1;
      document.querySelectorAll('#jobTabs button').forEach(function (x) { x.classList.toggle('active', x === b); }); load();
    });
    load();
  };

  /* =============================== PROPOSALS FOR A JOB (client) =============================== */
  D.views['job-applications'] = function (root) {
    var jobId = D.param('job'), jobInfo = {};
    function load() {
      D.loading(root);
      D.api('api/applications/list.php', { query: { jobId: jobId } }).then(function (d) {
        var job = d.job, apps = d.applications; jobInfo = job;
        root.innerHTML = '<div class="breadcrumb"><a href="' + jobsUrl(job.id) + '">' + esc(job.title) + '</a> / Proposals</div>' +
          '<div class="page-head"><div><h1>Proposals for "' + esc(job.title) + '"</h1><p class="sub">' + apps.length + ' freelancer' + (apps.length === 1 ? '' : 's') + ' applied · ' + D.badges.job(job.status) + '</p></div></div>' +
          (apps.length ? apps.map(function (p) { return proposalCard(p, job); }).join('') : D.emptyState('✎', 'No proposals yet', 'Once freelancers apply, you will be able to compare them here.'));
      }).catch(function (e) { D.errorState(root, e.message); });
    }
    function proposalCard(p, job) {
      var f = p.freelancer, canAct = (p.status === 'pending' || p.status === 'shortlisted') && job.status === 'open';
      return '<div class="card" style="margin-bottom:14px;"><div style="display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap;"><div style="display:flex;gap:12px;">' +
        '<a href="' + U('pages/freelancer-profile.php?id=' + f.id) + '">' + D.avatar(f, 44) + '</a><div><a href="' + U('pages/freelancer-profile.php?id=' + f.id) + '" style="font-weight:700;font-size:15px;">' + esc(f.name) + '</a>' +
        '<div style="margin-bottom:3px;">' + D.levelPill(f.levelKey, f.level) + (p.agency ? ' <a class="badge badge-violet" href="' + U('agency.php?id=' + p.agency.id) + '" target="_blank">⚑ ' + esc(p.agency.name) + ' · team of ' + p.agency.members + '</a>' : '') + '</div><div style="font-size:13px;color:var(--ink-soft);">' + esc(f.title || '') + ' · ' + (f.rating ? '★ ' + f.rating.toFixed(1) + ' · ' : 'New · ') + f.completedJobs + ' jobs done</div>' +
        '<div class="badge-row" style="margin-top:6px;">' + f.skills.map(function (s) { return '<span class="skill-tag">' + esc(s) + '</span>'; }).join('') + '</div></div></div>' +
        '<div style="text-align:right;">' + D.badges.application(p.status) + '<div style="font-family:\'Space Grotesk\';font-weight:800;font-size:20px;margin-top:6px;">' + D.fmtMoney(p.price) + (job.budgetType === 'hourly' ? '/hr' : '') + '</div>' +
        '<div style="font-size:12px;color:var(--ink-soft);">Delivers in ' + esc(p.deliveryTime) + '</div></div></div>' +
        '<p style="margin-top:12px;font-size:13.5px;color:var(--ink-soft);white-space:pre-wrap;">' + esc(p.coverLetter) + '</p>' +
        (p.milestones.length ? '<div class="divider"></div><div class="badge-row">' + p.milestones.map(function (m) { return '<span class="badge badge-grey">' + esc(m.title) + ' · ' + D.fmtMoney(m.amount) + '</span>'; }).join('') + '</div>' : '') +
        '<div style="display:flex;gap:8px;margin-top:14px;flex-wrap:wrap;">' +
        (canAct ? '<button class="btn btn-sm btn-teal" data-hire="' + p.id + '">Hire</button>' + (p.status === 'pending' ? '<button class="btn btn-sm btn-outline" data-st="shortlisted" data-id="' + p.id + '">Shortlist</button>' : '<span class="badge badge-gold">Shortlisted</span>') +
          '<a class="btn btn-sm btn-ghost" href="' + U('pages/messages.php?with=' + f.id) + '">Message</a><button class="btn btn-sm btn-danger" data-st="rejected" data-id="' + p.id + '">Reject</button>' :
          p.status === 'accepted' ? '<a class="btn btn-sm btn-outline" href="' + U('pages/contracts.php') + '">View contract</a><a class="btn btn-sm btn-ghost" href="' + U('pages/messages.php?with=' + f.id) + '">Message</a>' :
          '<span class="fine-print">' + (p.status === 'rejected' ? 'This proposal was not selected.' : 'This job is not open for hiring.') + '</span>') + '</div></div>';
    }
    root.addEventListener('click', function (e) {
      var s = e.target.closest('[data-st]'), h = e.target.closest('[data-hire]');
      if (s) {
        var go = function () { D.act(s, function () { return D.api('api/applications/status.php', { method: 'POST', data: { id: s.dataset.id, status: s.dataset.st } }); }).then(function (d) { if (d) load(); }); };
        if (s.dataset.st === 'rejected') D.confirm('Reject this proposal?', 'The freelancer will be notified.', go, true); else go();
      }
      if (h) {
        D.modal('<h3>Hire this freelancer</h3><p style="color:var(--ink-soft);font-size:14px;margin-top:6px;">A contract and its milestones will be created. Other open proposals are declined once all positions are filled.</p>' +
          '<form class="modal-form" id="hireForm" style="margin-top:14px;">' + (jobInfo.budgetType === 'hourly' ? '<div class="field"><label>Weekly hour limit (optional)</label><input name="weeklyLimit" type="number" min="1" max="80" placeholder="e.g. 20"><div class="hint">Hours are tracked on Docket and billed weekly after you approve each timesheet. The limit stops logging above this many hours per week.</div><div class="err-msg"></div></div>' : '') + '<div class="field"><label>Deliverables (one per line, optional)</label><textarea name="deliverables" maxlength="2000" placeholder="Figma wireframes&#10;High-fidelity screens"></textarea></div>' +
          '<div class="field"><label>Contract terms (optional)</label><textarea name="terms" maxlength="3000" placeholder="Leave blank to use the standard Docket terms."></textarea></div>' +
          '<div class="gmodal-actions"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button type="submit" class="btn btn-teal">Hire &amp; create contract</button></div></form>');
        document.getElementById('hireForm').addEventListener('submit', function (ev) {
          ev.preventDefault(); var fm = ev.target;
          D.act(fm.querySelector('[type=submit]'), function () { return D.api('api/applications/hire.php', { method: 'POST', data: { id: h.dataset.hire, terms: fm.elements.terms.value, deliverables: fm.elements.deliverables.value, weeklyLimit: fm.elements.weeklyLimit ? fm.elements.weeklyLimit.value : '' } }).catch(function (err) { D.showErrors(fm, err.errors); throw err; }); }).then(function (d) {
            if (!d) return; D.closeModal(); if (D.confetti) D.confetti(); setTimeout(function () { location.href = d.redirect; }, 700);
          });
        });
      }
    });
    if (!jobId) { D.errorState(root, 'No job selected.'); return; }
    load();
  };

  /* =============================== APPLY (freelancer) =============================== */
  D.views.apply = function (root) {
    var jobId = D.param('job'), ms = [];
    D.loading(root);
    Promise.all([D.api('api/jobs/get.php', { query: { id: jobId } }), D.api('api/profile/get.php'), D.api('api/agencies/mine.php').catch(function () { return { agency: null }; })]).then(function (r) {
      var job = r[0].job, port = (r[1].profile.portfolio || []), myAgency = r[2].agency && r[2].agency.myRole === 'owner' ? r[2].agency : null;
      if (job.status !== 'open') { root.innerHTML = D.emptyState('ⓘ', 'Not accepting proposals', 'This job is no longer open.', '<a class="btn btn-primary" style="margin-top:12px;" href="' + U('pages/jobs.php') + '">Find work</a>'); return; }
      if (job.myApplication && job.myApplication.status !== 'withdrawn') { location.href = jobsUrl(job.id); return; }
      root.innerHTML = '<div class="breadcrumb"><a href="' + jobsUrl(job.id) + '">' + esc(job.title) + '</a> / Submit a proposal</div><div class="two-col"><div><div class="card"><h1 style="font-size:20px;">Submit a proposal</h1>' +
        '<form id="proposalForm" style="margin-top:16px;display:flex;flex-direction:column;gap:16px;" novalidate>' +
        '<div class="field"><label>Cover letter <span class="req">*</span></label><textarea name="coverLetter" maxlength="3000" style="min-height:160px;" placeholder="Why are you a good fit? Reference something specific from the job post."></textarea><div class="hint" id="clCount">0/3000</div><div class="err-msg"></div></div>' +
        '<div class="form-grid cols-2"><div class="field"><label>Your price (' + (job.budgetType === 'fixed' ? 'total, USD' : 'per hour, USD') + ') <span class="req">*</span></label><input type="number" name="price" min="1" step="1" value="' + (job.budget || '') + '"><div class="err-msg"></div></div>' +
        '<div class="field"><label>Estimated duration <span class="req">*</span></label><input type="text" name="deliveryTime" maxlength="80" placeholder="e.g. 2 weeks"><div class="err-msg"></div></div></div>' +
        (job.budgetType === 'fixed' ? '<div class="field"><label>Milestones (optional — break the project into stages)</label><div id="msBuilder"></div><div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;"><input type="text" id="msTitle" placeholder="Milestone title" maxlength="150" style="flex:2;min-width:140px;"><input type="number" id="msAmt" placeholder="Amount $" min="1" style="flex:1;min-width:100px;"><button type="button" class="btn btn-sm btn-outline" id="msAdd">Add</button></div><input type="hidden" name="milestones"><div class="err-msg"></div></div>' : '') +
        '<div class="field"><label>Relevant portfolio item (optional)</label><select name="portfolioItemId"><option value="">None</option>' + port.map(function (p) { return '<option value="' + p.id + '">' + esc(p.title) + '</option>'; }).join('') + '</select></div>' +
        (myAgency ? '<label class="checkbox-row" style="align-items:flex-start;"><input type="checkbox" name="asAgency"> <span>Apply as my agency <b>' + esc(myAgency.name) + '</b> (' + myAgency.members.filter(function (m) { return m.status === 'active'; }).length + ' members). If hired, the whole team can work on the contract and payments are split by your shares.</span></label>' : '') +
        '<button type="submit" class="btn btn-coral btn-block">Submit proposal</button></form></div></div>' +
        '<div><div class="card"><h4 style="font-size:14px;margin-bottom:10px;">Job summary</h4><b style="font-size:14.5px;">' + esc(job.title) + '</b><div class="badge-row" style="margin-top:8px;"><span class="badge badge-gold">' + esc(D.budgetRange(job)) + '</span><span class="badge badge-grey">' + esc(job.experienceLevel) + '</span></div>' +
        '<p style="font-size:13px;color:var(--ink-soft);margin-top:10px;white-space:pre-wrap;">' + esc(job.description.slice(0, 260)) + (job.description.length > 260 ? '…' : '') + '</p></div></div></div>';
      var fm = document.getElementById('proposalForm'), ta = fm.elements.coverLetter;
      ta.addEventListener('input', function () { document.getElementById('clCount').textContent = ta.value.length + '/3000'; });
      function drawMs() {
        var b = document.getElementById('msBuilder'); if (!b) return;
        var sum = ms.reduce(function (a, m) { return a + m.amount; }, 0);
        b.innerHTML = ms.map(function (m, i) { return '<div class="file-row"><span>' + esc(m.title) + ' — ' + D.fmtMoney(m.amount) + '</span><button type="button" class="link-btn" data-rm="' + i + '">Remove</button></div>'; }).join('') +
          (ms.length ? '<div class="fine-print" style="margin-top:4px;">Total ' + D.fmtMoney(sum) + ' — must equal your price.</div>' : '');
      }
      if (job.budgetType === 'fixed') {
        document.getElementById('msAdd').addEventListener('click', function () {
          var t = document.getElementById('msTitle').value.trim(), a = parseFloat(document.getElementById('msAmt').value);
          if (!t || !(a > 0)) { D.toast('Enter a milestone title and amount.', 'error'); return; }
          if (ms.length >= 10) { D.toast('Up to 10 milestones.', 'error'); return; }
          ms.push({ title: t, amount: a }); document.getElementById('msTitle').value = ''; document.getElementById('msAmt').value = ''; drawMs();
        });
        document.getElementById('msBuilder').addEventListener('click', function (e) { var b = e.target.closest('[data-rm]'); if (b) { ms.splice(parseInt(b.dataset.rm, 10), 1); drawMs(); } });
      }
      fm.addEventListener('submit', function (e) {
        e.preventDefault(); D.clearErrors(fm);
        var data = { jobId: job.id, coverLetter: fm.elements.coverLetter.value, price: fm.elements.price.value, deliveryTime: fm.elements.deliveryTime.value, portfolioItemId: fm.elements.portfolioItemId.value, milestones: ms, asAgency: fm.elements.asAgency ? fm.elements.asAgency.checked : false };
        D.act(fm.querySelector('[type=submit]'), function () { return D.api('api/applications/apply.php', { method: 'POST', data: data }); }).then(function (d) { if (d) setTimeout(function () { location.href = d.redirect; }, 400); });
      });
    }).catch(function (e) { D.errorState(root, e.message); });
  };

  /* =============================== APPLICATIONS LIST =============================== */
  D.views.applications = function (root) {
    if (me.role === 'client') {
      root.innerHTML = '<div class="page-head"><div><h1>Proposals</h1><p class="sub">Pick a job to review its proposals.</p></div></div><div id="appJobs"></div>';
      D.api('api/jobs/list.php', { query: { mine: 1, perPage: 30 } }).then(function (d) {
        var jobs = d.jobs.filter(function (j) { return j.status !== 'draft'; });
        document.getElementById('appJobs').innerHTML = jobs.length ? '<div class="grid grid-2">' + jobs.map(function (j) {
          return '<div class="job-card"><a href="' + U('pages/job-applications.php?job=' + j.id) + '"><h3>' + esc(j.title) + '</h3></a><div class="badge-row" style="margin-top:8px;">' + D.badges.job(j.status) + '<span class="badge badge-grey">' + j.proposalsCount + ' proposals</span></div>' +
            '<a class="btn btn-sm btn-outline" style="margin-top:14px;" href="' + U('pages/job-applications.php?job=' + j.id) + '">Review proposals</a></div>'; }).join('') + '</div>' :
          D.emptyState('✎', 'No jobs posted yet', 'Post a job first to start receiving proposals.', '<a class="btn btn-primary" style="margin-top:12px;" href="' + U('pages/post-job.php') + '">Post a job</a>');
      }, function (e) { document.getElementById('appJobs').innerHTML = D.emptyState('⚠', 'Error', e.message); });
      return;
    }
    var st = D.param('status');
    root.innerHTML = '<div class="page-head"><div><h1>My proposals</h1><p class="sub">Track everything you have applied to.</p></div></div>' +
      '<div class="tabbar" id="appTabs">' + [['', 'All'], ['pending', 'Submitted'], ['shortlisted', 'Shortlisted'], ['accepted', 'Hired'], ['rejected', 'Not selected'], ['withdrawn', 'Withdrawn']].map(function (t) { return '<button data-st="' + t[0] + '" class="' + (st === t[0] ? 'active' : '') + '">' + t[1] + '</button>'; }).join('') + '</div><div id="appList"></div>';
    function load() {
      var box = document.getElementById('appList'); box.innerHTML = '<div class="page-loading"><span class="spinner"></span></div>';
      D.api('api/applications/list.php', { query: { status: st } }).then(function (d) {
        box.innerHTML = d.applications.length ? '<div class="table-wrap"><table class="dtable"><thead><tr><th>Job</th><th>Your price</th><th>Sent</th><th>Status</th><th></th></tr></thead><tbody>' + d.applications.map(function (p) {
          return '<tr><td><a href="' + jobsUrl(p.jobId) + '" style="font-weight:600;">' + esc(p.jobTitle) + '</a></td><td>' + D.fmtMoney(p.price) + (p.jobBudgetType === 'hourly' ? '/hr' : '') + '</td><td>' + D.fmtDate(p.createdAt) + '</td><td>' + D.badges.application(p.status) + '</td><td>' +
            ((p.status === 'pending' || p.status === 'shortlisted') ? '<button class="link-btn" data-withdraw="' + p.id + '">Withdraw</button>' : '') + '</td></tr>'; }).join('') + '</tbody></table></div>' :
          D.emptyState('✎', 'No proposals here', 'Browse open jobs and send your first proposal.', '<a class="btn btn-primary" style="margin-top:12px;" href="' + U('pages/jobs.php') + '">Find work</a>');
      }, function (e) { box.innerHTML = D.emptyState('⚠', 'Error', e.message); });
    }
    document.getElementById('appTabs').addEventListener('click', function (e) {
      var b = e.target.closest('[data-st]'); if (!b) return; st = b.dataset.st;
      document.querySelectorAll('#appTabs button').forEach(function (x) { x.classList.toggle('active', x === b); }); load();
    });
    root.addEventListener('click', function (e) {
      var w = e.target.closest('[data-withdraw]'); if (!w) return;
      D.confirm('Withdraw this proposal?', 'The client will be notified. You can apply again while the job is open.', function () {
        D.act(w, function () { return D.api('api/applications/withdraw.php', { method: 'POST', data: { id: w.dataset.withdraw } }); }).then(function (d) { if (d) load(); });
      }, true);
    });
    load();
  };
})();
