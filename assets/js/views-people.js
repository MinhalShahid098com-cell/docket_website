/* Docket views: talent search, profiles, profile editor, settings, messaging, notifications, saved, onboarding, help, legal. */
(function () {
  'use strict';
  var D = window.Docket, C = D.cfg, esc = D.esc, U = D.url, me = C.user || {};

  /* ---------- talent card ---------- */
  D.talentCard = function (f) {
    return '<div class="talent-card"><div style="display:flex;gap:12px;align-items:center;"><a href="' + U('pages/freelancer-profile.php?id=' + f.id) + '">' + D.avatar(f, 52) + '</a><div style="min-width:0;flex:1;">' +
      '<a href="' + U('pages/freelancer-profile.php?id=' + f.id) + '" style="font-weight:700;font-size:15px;">' + esc(f.name) + '</a>' + (f.idVerified ? ' <span class="badge badge-teal" style="font-size:10px;">ID</span>' : '') +
      '<div style="font-size:13px;color:var(--ink-soft);">' + esc(f.title || '') + '</div><div style="margin-top:4px;">' + D.levelPill(f.levelKey, f.level) + '</div></div>' +
      (me.role === 'client' ? '<button class="save-btn ' + (f.saved ? 'saved' : '') + '" data-action="toggle-save-fl" data-id="' + f.id + '" aria-label="Save freelancer">' + (f.saved ? '★' : '☆') + '</button>' : '') + '</div>' +
      '<p style="font-size:13px;color:var(--ink-soft);margin:12px 0;min-height:36px;">' + esc(f.bio || '') + '</p>' +
      '<div class="badge-row">' + (f.skills || []).map(function (s) { return '<span class="skill-tag">' + esc(s) + '</span>'; }).join('') + '</div>' +
      '<div class="jc-meta" style="margin-top:12px;padding-top:12px;"><span><b>' + (f.hourlyRate ? D.fmtMoney(f.hourlyRate) + '/hr' : '—') + '</b></span><span>' + (f.rating ? '★ ' + f.rating.toFixed(1) : 'New') + '</span><span>' + (f.completedJobs || 0) + ' jobs</span><span>' + esc(f.location || '') + '</span></div></div>';
  };
  D.actions['toggle-save-fl'] = function (el) {
    D.act(el, function () { return D.api('api/users/save-freelancer.php', { method: 'POST', data: { id: el.dataset.id } }); }).then(function (d) {
      if (!d) return; el.classList.toggle('saved', d.saved); el.textContent = d.saved ? '★' : '☆';
      if (D.onFlUnsave && !d.saved) D.onFlUnsave(el);
    });
  };

  /* =============================== FIND TALENT =============================== */
  D.views.freelancers = function (root) {
    var f = { q: D.param('q'), skill: D.param('skill'), minRate: D.param('minRate'), maxRate: D.param('maxRate'), experience: D.param('experience'), sort: D.param('sort', 'rating'), page: 1 };
    root.innerHTML = '<div class="page-head"><div><h1>Find talent</h1><p class="sub" id="flSub">Browse freelancers on Docket.</p></div></div>' +
      '<div class="app-search" style="display:block;max-width:none;margin-bottom:14px;"><input type="search" id="flSearch" placeholder="Search by name, title or skill…" value="' + esc(f.q) + '"></div>' +
      '<div class="filter-bar"><select id="flExp" class="filter-chip"><option value="">Any experience</option><option>Entry</option><option>Intermediate</option><option>Expert</option></select>' +
      '<input type="number" id="flMin" min="0" placeholder="Min $/hr" value="' + esc(f.minRate) + '"><input type="number" id="flMax" min="0" placeholder="Max $/hr" value="' + esc(f.maxRate) + '">' +
      '<select id="flSort" class="filter-chip"><option value="rating">Top rated</option><option value="rate-low">Rate: low to high</option><option value="rate-high">Rate: high to low</option><option value="newest">Newest</option></select></div>' +
      '<div id="flList"></div><div id="flPager"></div>';
    var $ = function (id) { return document.getElementById(id); };
    $('flExp').value = f.experience; $('flSort').value = f.sort;
    function load() {
      $('flList').innerHTML = '<div class="page-loading"><span class="spinner"></span></div>';
      var q = { q: f.q, skill: f.skill, minRate: f.minRate, maxRate: f.maxRate, experience: f.experience, sort: f.sort, page: f.page };
      D.api('api/users/freelancers.php', { query: q }).then(function (d) {
        $('flSub').textContent = d.total + ' freelancer' + (d.total === 1 ? '' : 's') + ' found.';
        $('flList').innerHTML = d.freelancers.length ? '<div class="grid grid-3">' + d.freelancers.map(D.talentCard).join('') + '</div>' : D.emptyState('⌕', 'No freelancers match', 'Try a different search or clear the filters.');
        $('flPager').innerHTML = D.pagination(d.page, d.pages);
        D.onPage = function (p) { f.page = p; load(); window.scrollTo({ top: 0, behavior: 'smooth' }); };
      }, function (e) { $('flList').innerHTML = D.emptyState('⚠', 'Error', e.message); });
    }
    var re = function () { f.page = 1; load(); };
    $('flSearch').addEventListener('input', D.debounce(function (e) { f.q = e.target.value; re(); }, 350));
    $('flExp').addEventListener('change', function (e) { f.experience = e.target.value; re(); });
    $('flSort').addEventListener('change', function (e) { f.sort = e.target.value; re(); });
    $('flMin').addEventListener('input', D.debounce(function (e) { f.minRate = e.target.value; re(); }, 450));
    $('flMax').addEventListener('input', D.debounce(function (e) { f.maxRate = e.target.value; re(); }, 450));
    load();
  };

  /* =============================== PUBLIC PROFILE =============================== */
  D.views['profile-view'] = function (root) {
    var id = D.param('id', me.id);
    D.loading(root);
    D.api('api/users/profile.php', { query: { id: id } }).then(function (r) { render(r.profile); }, function (e) {
      root.innerHTML = D.emptyState('⚠', 'Profile not found', e.message, '<a class="btn btn-primary" style="margin-top:12px;" href="' + U('index.php') + '">Home</a>'); });
    function render(p) {
      var fl = p.role === 'freelancer', own = p.isOwn;
      var actions = own ? '<a class="btn btn-coral" href="' + U('pages/profile.php') + '">Edit profile</a>' : '<a class="btn btn-coral" href="' + U('pages/messages.php?with=' + p.id) + '">Message</a>' +
        (me.role === 'client' && fl ? '<button class="btn btn-outline" style="background:rgba(255,255,255,.1);color:#fff;border-color:rgba(255,255,255,.35);" data-action="toggle-save-fl" data-id="' + p.id + '">' + (p.saved ? '★ Saved' : '☆ Save') + '</button>' : '') +
        '<button class="btn btn-ghost" style="color:#fff;" data-action="report-user" data-id="' + p.id + '">Report</button>';
      if (me.role === 'client' && fl && !own) actions = '<button class="btn btn-teal" data-action="invite-fl" data-id="' + p.id + '" data-name="' + esc(p.name) + '">Invite to job</button>' + actions;
      root.innerHTML = '<div class="profile-banner"><div class="profile-head">' + (fl ? D.avatar(p, 88, 'xl') : '<span class="avatar xl" style="background:' + D.colorFor(p.id) + ';">' + esc(p.logoInitials || D.initials(p.name)) + '</span>') +
        '<div style="flex:1;min-width:220px;"><h1 style="font-size:26px;">' + esc(fl ? p.name : (p.company || p.name)) + '</h1><div style="opacity:.85;margin-top:2px;">' + esc(fl ? (p.title || 'Freelancer') : (p.industry || 'Client')) + (p.location ? ' · ' + esc(p.location) : '') + '</div>' + (p.presence && p.presence.visible ? '<div style="font-size:12.5px;opacity:.9;margin-top:4px;">' + D.presenceHtml(p.presence, true) + '</div>' : '') +
        '<div style="margin-top:8px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;"><span class="stars">' + D.stars(p.rating).replace(/<\/?span[^>]*>/g, function (m) { return m; }) + '</span><span style="font-size:13px;opacity:.85;">' + (p.reviewCount ? p.rating.toFixed(1) + ' (' + p.reviewCount + ' review' + (p.reviewCount === 1 ? '' : 's') + ')' : 'No reviews yet') + '</span></div>' +
        '<div style="margin-top:10px;">' + D.badges.verif(p) + '</div>' + (fl ? D.levelChips(p) : '') + '</div><div style="display:flex;gap:8px;flex-wrap:wrap;">' + actions + '</div></div></div>' +
        '<div class="two-col" style="margin-top:20px;"><div>' +
        '<div class="card"><h3 style="font-size:16px;margin-bottom:10px;">About</h3><p style="white-space:pre-wrap;font-size:14.5px;line-height:1.6;color:var(--ink-soft);">' + esc((fl ? p.bio : p.description) || (own ? 'Add a bio from Edit profile.' : 'No description yet.')) + '</p>' +
        (fl && p.tests && p.tests.length ? '<div class="divider"></div><h4 style="font-size:14px;margin-bottom:8px;">Verified skills</h4><div class="badge-row">' + p.tests.map(function (t) { return '<span class="badge badge-teal" title="Passed with ' + t.score + '%">✓ ' + esc(t.title) + '</span>'; }).join('') + '</div>' : '') +
        (fl && p.agency ? '<div class="divider"></div><h4 style="font-size:14px;margin-bottom:8px;">Agency</h4><a class="badge badge-violet" href="' + U('agency.php?id=' + p.agency.id) + '" target="_blank">⚑ ' + esc(p.agency.name) + '</a>' : '') +
        (fl ? '<div class="divider"></div><h4 style="font-size:14px;margin-bottom:8px;">Skills</h4><div class="badge-row">' + (p.skills.length ? p.skills.map(function (s) { return '<span class="skill-tag">' + esc(s) + '</span>'; }).join('') : '<span class="fine-print">No skills listed.</span>') + '</div>' : '') + '</div>' +
        (fl ? '<div class="card" style="margin-top:18px;"><h3 style="font-size:16px;margin-bottom:12px;">Portfolio</h3>' + (p.portfolio.length ? '<div class="grid grid-2">' + p.portfolio.map(portfolioCard).join('') + '</div>' : D.emptyState('▦', 'No portfolio items yet', own ? 'Add your best work from Edit profile.' : '')) + '</div>' : '') +
        '<div class="card" style="margin-top:18px;"><h3 style="font-size:16px;margin-bottom:6px;">Reviews</h3>' + (p.reviews.length ? p.reviews.map(function (r) {
          return '<div class="review-card"><div style="display:flex;justify-content:space-between;gap:10px;"><b style="font-size:14px;">' + esc(r.reviewer) + '</b>' + D.stars(r.rating) + '</div><p style="font-size:13.5px;color:var(--ink-soft);margin-top:6px;">' + esc(r.comment || '') + '</p><div class="fine-print">' + D.fmtDate(r.createdAt) + '</div>' +
          (r.reply ? '<div style="margin:10px 0 0 16px;padding:10px 12px;background:var(--paper);border-radius:10px;font-size:13px;"><b>' + esc(p.name.split(' ')[0]) + ' replied:</b> ' + esc(r.reply) + '</div>' :
            (own ? '<button class="link-btn" style="margin-top:8px;" data-action="reply-review" data-id="' + r.id + '">Reply publicly</button>' : '')) + '</div>'; }).join('') : D.emptyState('★', 'No reviews yet', 'Reviews appear after a contract is completed.')) + '</div></div>' +
        '<div><div class="card"><h4 style="font-size:14px;margin-bottom:8px;">Details</h4>' + (fl ?
          '<div class="kv-row"><span>Hourly rate</span><span>' + (p.hourlyRate ? D.fmtMoney(p.hourlyRate) + '/hr' : '—') + '</span></div><div class="kv-row"><span>Experience</span><span>' + esc(p.experienceLevel) + '</span></div>' +
          '<div class="kv-row"><span>Jobs completed</span><span>' + p.completedJobs + '</span></div><div class="kv-row"><span>Availability</span><span>' + esc(p.availability || '—') + '</span></div>' +
          (p.languages.length ? '<div class="kv-row"><span>Languages</span><span>' + esc(p.languages.join(', ')) + '</span></div>' : '') +
          (own && p.totalEarnings != null ? '<div class="kv-row"><span>Total earned</span><span>' + D.fmtMoney(p.totalEarnings) + '</span></div>' : '') :
          '<div class="kv-row"><span>Jobs posted</span><span>' + p.jobsPosted + '</span></div><div class="kv-row"><span>Total spent</span><span>' + D.fmtMoney(p.amountSpent) + '</span></div>' +
          (p.website ? '<div class="kv-row"><span>Website</span><span><a class="link-btn" href="' + esc(p.website) + '" target="_blank" rel="noopener nofollow">Visit</a></span></div>' : '')) +
          '<div class="kv-row"><span>Member since</span><span>' + D.fmtDate(p.memberSince) + '</span></div></div>' +
        (fl && (p.education.length || p.certifications.length) ? '<div class="card" style="margin-top:16px;"><h4 style="font-size:14px;margin-bottom:8px;">Education &amp; certifications</h4>' + p.education.map(function (e) { return '<div style="font-size:13.5px;margin-bottom:6px;"><b>' + esc(e.school) + '</b><div style="color:var(--ink-soft);">' + esc(e.degree || '') + ' ' + esc(e.year || '') + '</div></div>'; }).join('') +
          p.certifications.map(function (c) { return '<span class="badge badge-grey" style="margin:2px;">' + esc(c) + '</span>'; }).join('') + '</div>' : '') + '</div></div>';
    }
    D.on('report-user', function (el) { D.reportModal('user', el.dataset.id, 'Report this profile'); });
    D.on('reply-review', function (el) {
      D.modal('<h3>Reply to this review</h3><p class="fine-print" style="margin-top:4px;">Your reply is public and can\'t be edited later.</p><form class="modal-form" id="rrForm" style="margin-top:12px;"><div class="field"><textarea name="reply" maxlength="1500" placeholder="Thank them, or add context…"></textarea><div class="err-msg"></div></div>' +
        '<div class="gmodal-actions"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button class="btn btn-primary" type="submit">Post reply</button></div></form>');
      var f = document.getElementById('rrForm');
      f.addEventListener('submit', function (e) {
        e.preventDefault(); D.clearErrors(f);
        D.act(f.querySelector('[type=submit]'), function () { return D.api('api/reviews/reply.php', { method: 'POST', data: { id: el.dataset.id, reply: f.elements.reply.value } }).catch(function (err) { D.showErrors(f, err.errors); throw err; }); })
          .then(function (r) { if (r) { D.closeModal(); D.api('api/users/profile.php', { query: { id: id } }).then(function (x) { render(x.profile); }); } });
      });
    });
    D.on('invite-fl', function (el) {
      D.api('api/jobs/list.php', { query: { mine: 1, status: 'open', perPage: 30 } }).then(function (d) {
        if (!d.jobs.length) { D.modal('<h3>No open jobs</h3><p style="color:var(--ink-soft);font-size:14px;margin-top:6px;">Post a job first, then invite ' + esc(el.dataset.name) + ' to apply.</p><div class="gmodal-actions"><button class="btn btn-ghost" data-action="close-modal">Close</button><a class="btn btn-primary" href="' + U('pages/post-job.php') + '">Post a job</a></div>'); return; }
        D.modal('<h3>Invite ' + esc(el.dataset.name) + ' to a job</h3><form class="modal-form" id="invForm" style="margin-top:12px;"><div class="field"><label>Choose a job</label><select name="jobId">' + d.jobs.map(function (j) { return '<option value="' + j.id + '">' + esc(j.title) + '</option>'; }).join('') + '</select></div>' +
          '<div class="field"><label>Message (optional)</label><textarea name="message" maxlength="1500" placeholder="Why do you think they would be a great fit?"></textarea></div>' +
          '<div class="gmodal-actions"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button class="btn btn-primary" type="submit">Send invitation</button></div></form>');
        var f = document.getElementById('invForm');
        f.addEventListener('submit', function (e) {
          e.preventDefault();
          D.act(f.querySelector('[type=submit]'), function () { return D.api('api/invites/send.php', { method: 'POST', data: { jobId: f.elements.jobId.value, freelancerId: el.dataset.id, message: f.elements.message.value } }); }).then(function (r) { if (r) D.closeModal(); });
        });
      }, function (e) { D.toast(e.message, 'error'); });
    });
    D.onFlUnsave = null;
  };
  function portfolioCard(it) {
    return '<div class="portfolio-item">' + (it.image ? '<img class="thumb-img" style="border-radius:0;margin:0;height:150px;" alt="" src="' + esc(it.image) + '">' : '<div class="portfolio-thumb" style="height:150px;background:linear-gradient(135deg,var(--teal),var(--blue));"></div>') +
      '<div style="padding:12px 14px;"><b style="font-size:14px;">' + esc(it.title) + '</b><p style="font-size:12.5px;color:var(--ink-soft);margin-top:4px;">' + esc((it.description || '').slice(0, 120)) + '</p>' +
      (it.projectUrl ? '<a class="link-btn" href="' + esc(it.projectUrl) + '" target="_blank" rel="noopener nofollow">View project →</a>' : '') + '</div></div>';
  }

  /* =============================== PROFILE EDITOR =============================== */
  D.views.profile = function (root) { profileEditor(root, false); };
  D.views.onboarding = function (root) { profileEditor(root, true); };
  function profileEditor(root, onboarding) {
    D.loading(root);
    D.api('api/profile/get.php').then(function (r) { draw(r.profile); }, function (e) { D.errorState(root, e.message); });
    function draw(p) {
      var fl = p.role === 'freelancer';
      var skillsSuggest = [];
      root.innerHTML = '<div class="page-head"><div><h1>' + (onboarding ? 'Welcome to Docket 👋' : (fl ? 'Edit profile' : 'Company profile')) + '</h1><p class="sub">' + (onboarding ? 'Tell us a little about ' + (fl ? 'your work' : 'your company') + ' to get started.' : 'Keep your profile current — it is the first thing people see.') + '</p></div>' +
        (!onboarding ? '<a class="btn btn-outline" href="' + U('pages/freelancer-profile.php?id=' + p.id) + '">View public profile</a>' : '') + '</div>' +
        '<div class="card"><div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;"><span id="avWrap">' + (p.avatar ? '<span class="avatar xl"><img alt="" src="' + esc(p.avatar) + '"></span>' : D.avatar(p, 96, 'xl')) + '</span>' +
        '<div><b>Profile photo</b><div class="fine-print" style="margin:4px 0 8px;">JPG, PNG, GIF or WebP · max ' + Math.round(C.maxUpload / 1048576) + ' MB</div><input type="file" id="avatarInput" accept=".jpg,.jpeg,.png,.gif,.webp" class="file-input" style="padding:8px;"></div></div></div>' +
        '<form id="profForm" class="card" style="margin-top:18px;" novalidate><h3 style="font-size:16px;margin-bottom:14px;">' + (fl ? 'About you' : 'About your company') + '</h3>' +
        '<div class="form-grid cols-2"><div class="field"><label>Full name</label><input name="name" maxlength="120" value="' + esc(p.name) + '"><div class="err-msg"></div></div>' +
        (fl ? '<div class="field"><label>Professional title</label><input name="title" maxlength="120" value="' + esc(p.title || '') + '" placeholder="e.g. Product Designer"></div></div>' +
          '<div class="field"><label>Bio</label><textarea name="bio" maxlength="2000" style="min-height:130px;" placeholder="Tell clients what you do best…">' + esc(p.bio || '') + '</textarea></div>' +
          '<div class="form-grid cols-3"><div class="field"><label>Hourly rate (USD)</label><input name="hourlyRate" type="number" min="5" max="1000" step="1" value="' + (p.hourlyRate || '') + '"><div class="err-msg"></div></div>' +
          '<div class="field"><label>Experience level</label><select name="experienceLevel">' + ['Entry', 'Intermediate', 'Expert'].map(function (x) { return '<option' + (p.experienceLevel === x ? ' selected' : '') + '>' + x + '</option>'; }).join('') + '</select></div>' +
          '<div class="field"><label>Location</label><input name="location" maxlength="120" value="' + esc(p.location || '') + '" placeholder="City, Country"></div></div>' +
          '<div class="form-grid cols-2"><div class="field"><label>Availability</label><select name="availability">' + ['', 'More than 30 hrs/week', '20-30 hrs/week', '10-20 hrs/week', 'Less than 10 hrs/week'].map(function (x) { return '<option' + (p.availability === x ? ' selected' : '') + '>' + x + '</option>'; }).join('') + '</select></div>' +
          '<div class="field"><label>Languages</label><div class="chip-input" id="langInput"><input type="text" placeholder="Add a language"></div></div></div>' +
          '<div class="field"><label>Skills</label><div class="chip-input" id="skillInput"><input type="text" placeholder="Type a skill and press enter"></div><div class="hint">Add at least 3 skills so clients can find you.</div></div>' +
          '<div class="field"><label>Certifications</label><div class="chip-input" id="certInput"><input type="text" placeholder="Add a certification"></div></div>' +
          '<div class="field"><label>Education</label><div id="eduRows"></div><button type="button" class="btn btn-sm btn-ghost" id="eduAdd">+ Add education</button></div>' :
          '<div class="field"><label>Company name</label><input name="company" maxlength="150" value="' + esc(p.company || '') + '"></div></div>' +
          '<div class="form-grid cols-2"><div class="field"><label>Industry</label><input name="industry" maxlength="120" value="' + esc(p.industry || '') + '" placeholder="e.g. Software"></div><div class="field"><label>Location</label><input name="location" maxlength="120" value="' + esc(p.location || '') + '"></div></div>' +
          '<div class="field"><label>About the company</label><textarea name="description" maxlength="2000">' + esc(p.description || '') + '</textarea></div>' +
          '<div class="form-grid cols-2"><div class="field"><label>Website</label><input name="website" maxlength="255" value="' + esc(p.website || '') + '" placeholder="https://"><div class="err-msg"></div></div>' +
          '<div class="field"><label>Hiring preference</label><input name="hiringPreference" maxlength="120" value="' + esc(p.hiringPreference || '') + '" placeholder="e.g. Ongoing help, one-off projects"></div></div>') +
        '<div style="display:flex;gap:10px;justify-content:flex-end;margin-top:8px;flex-wrap:wrap;">' + (onboarding ? '<button type="button" class="btn btn-ghost" id="skipBtn">Skip for now</button>' : '') + '<button class="btn btn-primary" type="submit">' + (onboarding ? 'Finish setup' : 'Save profile') + '</button></div></form>' +
        (fl && !onboarding ? '<div class="card" style="margin-top:18px;"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;"><h3 style="font-size:16px;">Portfolio</h3><button class="btn btn-sm btn-primary" id="portAdd">Add item</button></div><div id="portList"></div></div>' : '');

      var fm = document.getElementById('profForm');
      var inputs = {};
      if (fl) {
        inputs.skills = document.getElementById('skillInput'); inputs.lang = document.getElementById('langInput'); inputs.cert = document.getElementById('certInput');
        D.api('api/jobs/meta.php').then(function (m) { D.chipInput(inputs.skills, p.skills, m.skills); }, function () { D.chipInput(inputs.skills, p.skills); });
        D.chipInput(inputs.lang, p.languages); D.chipInput(inputs.cert, p.certifications);
        var edu = (p.education || []).slice();
        var drawEdu = function () {
          document.getElementById('eduRows').innerHTML = edu.map(function (e, i) {
            return '<div class="form-grid cols-3" style="margin-bottom:8px;align-items:end;"><input data-e="school" data-i="' + i + '" placeholder="School" maxlength="120" value="' + esc(e.school) + '"><input data-e="degree" data-i="' + i + '" placeholder="Degree" maxlength="120" value="' + esc(e.degree || '') + '"><div style="display:flex;gap:6px;"><input data-e="year" data-i="' + i + '" placeholder="Year" maxlength="4" value="' + esc(e.year || '') + '"><button type="button" class="btn btn-sm btn-ghost" data-erm="' + i + '">×</button></div></div>'; }).join('');
        };
        drawEdu();
        document.getElementById('eduAdd').addEventListener('click', function () { if (edu.length < 5) { edu.push({ school: '', degree: '', year: '' }); drawEdu(); } });
        document.getElementById('eduRows').addEventListener('input', function (e) { var t = e.target; if (t.dataset.e) edu[t.dataset.i][t.dataset.e] = t.value; });
        document.getElementById('eduRows').addEventListener('click', function (e) { var b = e.target.closest('[data-erm]'); if (b) { edu.splice(parseInt(b.dataset.erm, 10), 1); drawEdu(); } });
      }
      var save = function (finish, btn) {
        D.clearErrors(fm);
        var data = {}; new FormData(fm).forEach(function (v, k) { data[k] = v; });
        if (fl) { data.skills = inputs.skills._getValues(); data.languages = inputs.lang._getValues(); data.certifications = inputs.cert._getValues(); data.education = edu; }
        if (finish) data.finish = true;
        return D.act(btn, function () { return D.api('api/profile/update.php', { method: 'POST', data: data }).catch(function (err) { D.showErrors(fm, err.errors); throw err; }); });
      };
      fm.addEventListener('submit', function (e) {
        e.preventDefault();
        save(onboarding, fm.querySelector('[type=submit]')).then(function (r) { if (r && onboarding) setTimeout(function () { location.href = U('pages/dashboard.php'); }, 400); });
      });
      var skip = document.getElementById('skipBtn');
      if (skip) skip.addEventListener('click', function () { D.act(skip, function () { return D.api('api/profile/update.php', { method: 'POST', data: { name: p.name, finish: true, skills: p.skills } }); }, false).then(function () { location.href = U('pages/dashboard.php'); }); });

      document.getElementById('avatarInput').addEventListener('change', function (e) {
        var f = e.target.files[0]; if (!f) return;
        if (f.size > C.maxUpload) { D.toast('That image is too large.', 'error'); e.target.value = ''; return; }
        var fd = new FormData(); fd.append('avatar', f);
        D.act(null, function () { return D.api('api/profile/avatar.php', { method: 'POST', form: fd }); }).then(function (r) {
          if (r) { document.getElementById('avWrap').innerHTML = '<span class="avatar xl"><img alt="" src="' + esc(r.avatar) + '?' + Date.now() + '"></span>'; D.toast('Profile photo updated.', 'success'); }
        });
        e.target.value = '';
      });

      if (fl && !onboarding) portfolioManager(p.portfolio);
    }
  }

  function portfolioManager(items) {
    var list = document.getElementById('portList');
    function drawList() {
      list.innerHTML = items.length ? '<div class="grid grid-2">' + items.map(function (it) {
        return '<div>' + portfolioCard(it) + '<div style="display:flex;gap:8px;margin-top:8px;"><button class="btn btn-sm btn-outline" data-pedit="' + it.id + '">Edit</button><button class="btn btn-sm btn-ghost" style="color:#C1432D;" data-pdel="' + it.id + '">Delete</button></div></div>'; }).join('') + '</div>' :
        D.emptyState('▦', 'No portfolio items', 'Show clients what you have built.');
    }
    function modal(it) {
      D.modal('<h3>' + (it ? 'Edit portfolio item' : 'Add portfolio item') + '</h3><form class="modal-form" id="pForm" style="margin-top:12px;"><div class="field"><label>Title</label><input name="title" maxlength="150" value="' + esc(it ? it.title : '') + '"><div class="err-msg"></div></div>' +
        '<div class="field"><label>Description</label><textarea name="description" maxlength="2000">' + esc(it ? (it.description || '') : '') + '</textarea></div>' +
        '<div class="field"><label>Project URL (optional)</label><input name="projectUrl" maxlength="255" value="' + esc(it ? (it.projectUrl || '') : '') + '" placeholder="https://"><div class="err-msg"></div></div>' +
        '<div class="field"><label>Image (optional · JPG, PNG, GIF, WebP)</label><input class="file-input" type="file" name="image" accept=".jpg,.jpeg,.png,.gif,.webp"></div>' +
        '<div class="gmodal-actions"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button class="btn btn-primary" type="submit">Save</button></div></form>');
      var fm = document.getElementById('pForm');
      fm.addEventListener('submit', function (e) {
        e.preventDefault(); D.clearErrors(fm);
        var fd = new FormData(); fd.append('title', fm.elements.title.value); fd.append('description', fm.elements.description.value); fd.append('projectUrl', fm.elements.projectUrl.value);
        if (it) fd.append('id', it.id);
        if (fm.elements.image.files[0]) { if (fm.elements.image.files[0].size > C.maxUpload) { D.toast('That image is too large.', 'error'); return; } fd.append('image', fm.elements.image.files[0]); }
        D.act(fm.querySelector('[type=submit]'), function () { return D.api('api/profile/portfolio-save.php', { method: 'POST', form: fd }).catch(function (err) { D.showErrors(fm, err.errors); throw err; }); }).then(function (r) {
          if (r) { items = r.portfolio; D.closeModal(); drawList(); } });
      });
    }
    document.getElementById('portAdd').addEventListener('click', function () { modal(null); });
    list.addEventListener('click', function (e) {
      var ed = e.target.closest('[data-pedit]'), dl = e.target.closest('[data-pdel]');
      if (ed) modal(items.filter(function (x) { return x.id === parseInt(ed.dataset.pedit, 10); })[0]);
      if (dl) D.confirm('Delete this portfolio item?', 'This cannot be undone.', function () {
        D.act(dl, function () { return D.api('api/profile/portfolio-delete.php', { method: 'POST', data: { id: dl.dataset.pdel } }); }).then(function (r) { if (r) { items = r.portfolio; drawList(); } }); }, true);
    });
    drawList();
  }

  /* =============================== SETTINGS =============================== */
  D.views.settings = function (root) {
    D.loading(root);
    D.api('api/profile/get.php').then(function (r) {
      var p = r.profile, u = r.user;
      var tog = function (key, label, desc, on) { return '<div class="kv-row" style="align-items:center;"><span><b style="font-size:14px;">' + label + '</b><div class="fine-print">' + desc + '</div></span><label class="switch"><input type="checkbox" data-pref="' + key + '" ' + (on ? 'checked' : '') + '><span class="slider"></span></label></div>'; };
      root.innerHTML = '<div class="page-head"><div><h1>Settings</h1><p class="sub">Manage your account, notifications and security.</p></div></div>' +
        '<div class="card"><h3 style="font-size:16px;margin-bottom:10px;">Account</h3><div class="kv-row"><span>Name</span><span>' + esc(p.name) + '</span></div><div class="kv-row"><span>Email</span><span>' + esc(p.email) + '</span></div><div class="kv-row"><span>Role</span><span style="text-transform:capitalize;">' + esc(p.role) + '</span></div>' +
        '<div class="kv-row"><span>Verification</span><span>' + D.badges.verif(p) + '</span></div>' +
        (!u.email_verified ? '<div style="margin-top:12px;"><button class="btn btn-sm btn-outline" id="resendBtn">Resend verification email</button></div>' : '') +
        '<div style="margin-top:12px;"><a class="btn btn-sm btn-ghost" href="' + U('pages/profile.php') + '">Edit profile →</a></div></div>' +
        '<div class="card" style="margin-top:18px;"><h3 style="font-size:16px;margin-bottom:6px;">Notifications</h3>' +
        tog('email', 'Email notifications', 'Account activity and contract updates.', p.prefs.email) + tog('jobs', 'Job alerts', 'Recommended jobs and proposal updates.', p.prefs.jobs) + tog('messages', 'Message alerts', 'Notify me when I get a new message.', p.prefs.messages) + tog('presence', 'Show my online status', 'Others see a green dot when you are active, and when you were last seen. Turn off to stay invisible.', p.prefs.presence) + '</div>' +
        '<div class="card" style="margin-top:18px;"><h3 style="font-size:16px;margin-bottom:12px;">Change password</h3><form id="pwForm" style="max-width:420px;" novalidate>' +
        '<div class="field"><label>Current password</label><input type="password" name="current" autocomplete="current-password"><div class="err-msg"></div></div>' +
        '<div class="field"><label>New password</label><input type="password" name="newpass" autocomplete="new-password" minlength="8"><div class="err-msg"></div></div>' +
        '<div class="field"><label>Confirm new password</label><input type="password" name="confirm" autocomplete="new-password"><div class="err-msg"></div></div><button class="btn btn-primary" type="submit">Update password</button></form></div>' +
        '<div class="card" style="margin-top:18px;border-color:#E9B8AC;"><h3 style="font-size:16px;margin-bottom:6px;color:#8C3520;">Delete account</h3><p style="font-size:13.5px;color:var(--ink-soft);">Permanently removes your profile, jobs and messages. You cannot delete an account with active contracts.</p><button class="btn btn-danger" style="margin-top:12px;" id="delBtn">Delete my account</button></div>';

      root.querySelectorAll('[data-pref]').forEach(function (c) {
        c.addEventListener('change', function () { D.act(null, function () { return D.api('api/users/prefs.php', { method: 'POST', data: { key: c.dataset.pref, value: c.checked } }); }).then(function (x) { if (!x) c.checked = !c.checked; }); });
      });
      var rs = document.getElementById('resendBtn'); if (rs) rs.addEventListener('click', function () { D.act(rs, function () { return D.api('api/auth/resend-verification.php', { method: 'POST', data: {} }); }); });
      var pf = document.getElementById('pwForm');
      pf.addEventListener('submit', function (e) {
        e.preventDefault(); D.clearErrors(pf);
        if (pf.elements.newpass.value !== pf.elements.confirm.value) { D.showErrors(pf, { confirm: 'Passwords do not match.' }); return; }
        D.act(pf.querySelector('[type=submit]'), function () { return D.api('api/users/change-password.php', { method: 'POST', data: { current: pf.elements.current.value, newpass: pf.elements.newpass.value } }).catch(function (err) { D.showErrors(pf, err.errors); throw err; }); }).then(function (x) { if (x) pf.reset(); });
      });
      document.getElementById('delBtn').addEventListener('click', function () {
        D.modal('<h3>Delete your account?</h3><p style="color:var(--ink-soft);font-size:14px;margin-top:6px;">This cannot be undone. Enter your password to confirm.</p><form class="modal-form" id="delForm" style="margin-top:12px;"><div class="field"><input type="password" name="password" placeholder="Your password" autocomplete="current-password"><div class="err-msg"></div></div>' +
          '<div class="gmodal-actions"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button class="btn btn-danger" type="submit">Delete forever</button></div></form>');
        var df = document.getElementById('delForm');
        df.addEventListener('submit', function (e) {
          e.preventDefault();
          D.act(df.querySelector('[type=submit]'), function () { return D.api('api/users/delete-account.php', { method: 'POST', data: { password: df.elements.password.value } }).catch(function (err) { D.showErrors(df, err.errors); throw err; }); }).then(function (x) { if (x) location.href = x.redirect; });
        });
      });
    }, function (e) { D.errorState(root, e.message); });
  };

  /* =============================== MESSAGES =============================== */
  D.views.messages = function (root) {
    var state = { convs: [], active: null, lastId: 0, timer: null, listTimer: null };
    root.innerHTML = '<div class="page-head"><h1>Messages</h1></div><div class="msg-shell"><div class="msg-list" id="msgList"><div class="page-loading"><span class="spinner"></span></div></div><div class="msg-thread" id="msgThread"></div></div>';
    var listEl = document.getElementById('msgList'), threadEl = document.getElementById('msgThread');

    function drawList() {
      listEl.className = 'msg-list' + (state.active ? ' hide-mobile' : '');
      listEl.innerHTML = state.convs.length ? state.convs.map(function (c) {
        return '<a class="conv-item ' + (state.active === c.id ? 'active' : '') + ' ' + (c.unread ? 'unread' : '') + '" href="#" data-conv="' + c.id + '">' + D.avatar(c.other, 38) +
          '<div style="min-width:0;"><div class="cv-name">' + D.presenceHtml(c.other.presence) + esc(c.other.name) + '</div><div class="cv-msg">' + esc(c.lastMessage || 'No messages yet') + '</div></div><span class="cv-time">' + (c.lastAt ? D.timeAgo(c.lastAt) : '') + '</span>' + (c.unread ? '<span class="unread-dot"></span>' : '') + '</a>'; }).join('') :
        '<div style="padding:24px;"><div class="empty-state"><p>No conversations yet. Message a freelancer or client from their profile.</p></div></div>';
    }
    function loadList(openId) {
      return D.api('api/messages/conversations.php', { query: openId ? { with: openId } : {} }).then(function (d) {
        state.convs = d.conversations; D.setUnread(null, d.unreadTotal);
        if (d.activeId && !state.active) state.active = d.activeId;
        drawList(); return d;
      });
    }
    function attach(m) {
      var a = m.attachment; if (!a) return '';
      return a.isImage ? '<a href="' + esc(a.url) + '" target="_blank" rel="noopener"><img class="chat-img" alt="' + esc(a.name) + '" src="' + esc(a.url) + '"></a>' :
        '<a class="chat-file" href="' + esc(a.url) + '" target="_blank" rel="noopener">📎 ' + esc(a.name) + ' <small>(' + Math.max(1, Math.ceil(a.size / 1024)) + ' KB)</small></a>';
    }
    function bubble(m) { return '<div class="bubble ' + (m.mine ? 'me' : 'them') + '" data-mid="' + m.id + '">' + attach(m) + (m.body ? esc(m.body).replace(/\n/g, '<br>') : '') + '<span class="b-time">' + D.fmtTime(m.createdAt) + (m.mine ? '<span class="b-tick">' + (m.read ? '✓✓' : '✓') + '</span>' : '') + '</span></div>'; }
    function openConv(id, first) {
      state.active = id; state.lastId = 0; clearInterval(state.timer);
      drawList();
      threadEl.innerHTML = '<div class="page-loading"><span class="spinner"></span></div>';
      D.api('api/messages/list.php', { query: { conversationId: id } }).then(function (d) {
        var o = d.other;
        threadEl.innerHTML = '<div class="msg-thread-head"><button class="icon-btn" id="msgBack" aria-label="Back" style="display:none;">←</button>' + D.avatar(o, 36) + '<div><a href="' + U('pages/freelancer-profile.php?id=' + o.id) + '" style="font-weight:700;">' + esc(o.name) + '</a><div class="fine-print">' + '<span id="presLine">' + D.presenceHtml(o.presence, true) + '</span>' + (o.presence && o.presence.visible ? ' · ' : '') + esc((o.role === 'client' ? o.company : o.title) || '') + '</div></div></div>' +
          '<div class="msg-body" id="msgBody">' + (d.messages.length ? d.messages.map(bubble).join('') : '<div class="empty-state" id="msgEmpty"><p>No messages yet. Say hello.</p></div>') + '</div>' +
          '<div class="typing-line" id="typingLine"></div><div id="msgChip" class="fine-print" style="padding:0 16px;" hidden></div><form class="msg-input-row" id="msgForm"><label class="icon-btn attach-btn" title="Attach a file or image" style="cursor:pointer;">📎<input type="file" id="msgFile" hidden accept=".pdf,.doc,.docx,.txt,.zip,.png,.jpg,.jpeg,.gif,.webp"></label><input type="text" name="body" placeholder="Write a message…" autocomplete="off" maxlength="4000"><button class="btn btn-primary" type="submit">Send</button></form>';
        document.getElementById('msgFile').addEventListener('change', function (ev) {
          var f = ev.target.files[0], chip = document.getElementById('msgChip');
          if (f && f.size > C.maxUpload) { D.toast('That file is larger than ' + Math.round(C.maxUpload / 1048576) + ' MB.', 'error'); ev.target.value = ''; f = null; }
          chip.hidden = !f; chip.innerHTML = f ? '📎 ' + esc(f.name) + ' <button type="button" class="link-btn" id="msgChipX">remove</button>' : '';
          var x = document.getElementById('msgChipX'); if (x) x.addEventListener('click', function () { document.getElementById('msgFile').value = ''; chip.hidden = true; });
        });
        var back = document.getElementById('msgBack'); if (window.innerWidth < 760) back.style.display = '';
        back.addEventListener('click', function () { state.active = null; clearInterval(state.timer); threadEl.innerHTML = ''; drawList(); });
        state.lastId = d.messages.length ? d.messages[d.messages.length - 1].id : 0;
        scroll(); D.setUnread(null, d.unreadTotal);
        var c = state.convs.filter(function (x) { return x.id === id; })[0]; if (c) { c.unread = 0; drawList(); }
        document.getElementById('msgForm').addEventListener('submit', send);
        var lastTyping = 0;
        document.querySelector('#msgForm input[name=body]').addEventListener('input', function () {
          if (Date.now() - lastTyping < 3000) return; lastTyping = Date.now();
          D.api('api/messages/typing.php', { method: 'POST', data: { conversationId: id }, noRedirect: true }).catch(function () {});
        });
        if (!first) document.querySelector('#msgForm input').focus();
        state.timer = setInterval(poll, 3000);
      }, function (e) { threadEl.innerHTML = D.emptyState('⚠', 'Could not open conversation', e.message); });
    }
    function scroll() { var b = document.getElementById('msgBody'); if (b) b.scrollTop = b.scrollHeight; }
    function append(msgs) {
      var b = document.getElementById('msgBody'); if (!b || !msgs.length) return;
      var em = document.getElementById('msgEmpty'); if (em) em.remove();
      var nearBottom = b.scrollHeight - b.scrollTop - b.clientHeight < 120;
      msgs.forEach(function (m) { if (!b.querySelector('[data-mid="' + m.id + '"]')) { b.insertAdjacentHTML('beforeend', bubble(m)); } state.lastId = Math.max(state.lastId, m.id); });
      if (nearBottom) scroll();
    }
    function poll() {
      if (document.hidden || !state.active) return;
      D.api('api/messages/list.php', { query: { conversationId: state.active, after: state.lastId }, noRedirect: true }).then(function (d) {
        append(d.messages); D.setUnread(null, d.unreadTotal);
        var tl = document.getElementById('typingLine'); if (tl) tl.innerHTML = d.otherTyping ? '<span class="typing-dots"><span></span><span></span><span></span></span> ' + esc(d.other.name.split(' ')[0]) + ' is typing…' : '';
        var pl = document.getElementById('presLine'); if (pl && d.other) pl.innerHTML = D.presenceHtml(d.other.presence, true);
      }, function () {});
    }
    function send(e) {
      e.preventDefault();
      var fm = e.target, inp = fm.elements.body, text = inp.value.trim(), file = document.getElementById('msgFile').files[0];
      if (!text && !file) return;
      var btn = fm.querySelector('button.btn'); btn.disabled = true;
      var fd = new FormData(); fd.append('conversationId', state.active); fd.append('body', text); if (file) fd.append('file', file);
      D.api('api/messages/send.php', { method: 'POST', form: fd }).then(function (d) {
        inp.value = ''; document.getElementById('msgFile').value = ''; document.getElementById('msgChip').hidden = true; btn.disabled = false; append([d.message]); scroll(); inp.focus();
        var c = state.convs.filter(function (x) { return x.id === state.active; })[0]; if (c) { c.lastMessage = text || '📎 Attachment'; c.lastAt = d.message.createdAt; state.convs.sort(function (a, b) { return new Date(b.lastAt) - new Date(a.lastAt); }); drawList(); }
      }, function (err) { btn.disabled = false; D.toast(err.message, 'error'); });
    }
    listEl.addEventListener('click', function (e) { var a = e.target.closest('[data-conv]'); if (!a) return; e.preventDefault(); openConv(parseInt(a.dataset.conv, 10)); });

    var withId = parseInt(D.param('with', 0), 10), convId = parseInt(D.param('c', 0), 10);
    loadList(withId).then(function (d) {
      var target = convId || d.activeId;
      if (target) openConv(target, true);
      else threadEl.innerHTML = '<div style="margin:auto;text-align:center;color:var(--ink-soft);padding:30px;">Select a conversation to start messaging.</div>';
    }, function (e) { listEl.innerHTML = D.emptyState('⚠', 'Could not load messages', e.message); });
    state.listTimer = setInterval(function () { if (!document.hidden) loadList().catch(function () {}); }, 15000);
    window.addEventListener('beforeunload', function () { clearInterval(state.timer); clearInterval(state.listTimer); });
  };

  /* =============================== NOTIFICATIONS =============================== */
  D.views.notifications = function (root) {
    var f = { page: 1, unread: false };
    root.innerHTML = '<div class="page-head"><div><h1>Notifications</h1><p class="sub">Everything that happened on your account.</p></div><button class="btn btn-outline" id="nAll">Mark all as read</button></div>' +
      '<div class="tabbar" id="nTabs"><button data-u="" class="active">All</button><button data-u="1">Unread</button></div><div id="nList"></div><div id="nPager"></div>';
    function load() {
      var box = document.getElementById('nList'); box.innerHTML = '<div class="page-loading"><span class="spinner"></span></div>';
      D.api('api/notifications/list.php', { query: { limit: 15, page: f.page, unread: f.unread } }).then(function (d) {
        box.innerHTML = d.notifications.length ? '<div class="card" style="padding:6px;">' + d.notifications.map(function (n) {
          return '<a class="notif-item ' + (n.read ? 'read' : '') + '" href="' + esc(n.link || '#') + '" data-nid="' + n.id + '"><span class="n-dot"></span><span><span class="n-text">' + esc(n.body) + '</span><span class="n-time">' + D.timeAgo(n.createdAt) + '</span></span></a>'; }).join('') + '</div>' :
          D.emptyState('🔔', f.unread ? 'No unread notifications' : 'No notifications yet', 'We will let you know when something happens.');
        document.getElementById('nPager').innerHTML = D.pagination(d.page, d.pages); D.onPage = function (p) { f.page = p; load(); }; D.setUnread(d.unread, null);
      }, function (e) { box.innerHTML = D.emptyState('⚠', 'Error', e.message); });
    }
    document.getElementById('nTabs').addEventListener('click', function (e) {
      var b = e.target.closest('[data-u]'); if (!b) return; f.unread = b.dataset.u === '1'; f.page = 1;
      document.querySelectorAll('#nTabs button').forEach(function (x) { x.classList.toggle('active', x === b); }); load();
    });
    document.getElementById('nAll').addEventListener('click', function () { D.act(document.getElementById('nAll'), function () { return D.api('api/notifications/read.php', { method: 'POST', data: { all: true } }); }, 'All caught up.').then(function (d) { if (d) { D.setUnread(0, null); load(); } }); });
    root.addEventListener('click', function (e) { var a = e.target.closest('[data-nid]'); if (a) { D.api('api/notifications/read.php', { method: 'POST', data: { id: a.dataset.nid } }).catch(function () {}); } });
    load();
  };

  /* =============================== SAVED =============================== */
  D.views.saved = function (root) {
    if (me.role === 'client') {
      root.innerHTML = '<div class="page-head"><div><h1>Saved freelancers</h1><p class="sub">Talent you have bookmarked.</p></div><a class="btn btn-outline" href="' + U('pages/freelancers.php') + '">Find talent</a></div><div id="svList"></div>';
      var load = function () {
        D.api('api/users/saved.php').then(function (d) {
          document.getElementById('svList').innerHTML = d.freelancers.length ? '<div class="grid grid-3">' + d.freelancers.map(function (f) { f.bio = f.title; f.skills = []; return D.talentCard(f); }).join('') + '</div>' : D.emptyState('☆', 'No saved freelancers', 'Tap the star on a profile to save it here.', '<a class="btn btn-primary" style="margin-top:12px;" href="' + U('pages/freelancers.php') + '">Find talent</a>');
        }, function (e) { document.getElementById('svList').innerHTML = D.emptyState('⚠', 'Error', e.message); });
      };
      D.onFlUnsave = load; load(); return;
    }
    root.innerHTML = '<div class="page-head"><div><h1>Saved jobs</h1><p class="sub">Jobs you bookmarked to apply to later.</p></div><a class="btn btn-outline" href="' + U('pages/jobs.php') + '">Find work</a></div><div id="svList"></div>';
    function loadJobs() {
      D.api('api/jobs/list.php', { query: { saved: 1, perPage: 30 } }).then(function (d) {
        document.getElementById('svList').innerHTML = d.jobs.length ? '<div class="grid grid-2">' + d.jobs.map(function (j) { return D.jobCard(j); }).join('') + '</div>' : D.emptyState('☆', 'No saved jobs', 'Tap the star on a job to save it.', '<a class="btn btn-primary" style="margin-top:12px;" href="' + U('pages/jobs.php') + '">Find work</a>');
      }, function (e) { document.getElementById('svList').innerHTML = D.emptyState('⚠', 'Error', e.message); });
    }
    D.onSaveToggle = function (el, saved) { if (!saved) { var card = el.closest('.job-card'); if (card) card.remove(); } };
    loadJobs();
  };

  /* =============================== HELP & LEGAL (static copy) =============================== */
  D.views.help = function (root) {
    var faqs = [
      ['How do payments work?', 'Clients fund a milestone into escrow before work starts. When the client approves the work and releases the milestone, the freelancer is paid minus the service fee. In this installation payments are simulated — no real money moves.'],
      ['What is the service fee?', 'A sliding fee on what a freelancer bills a single client: 15% on the first $500, 10% from $500.01 to $10,000, and 5% above $10,000.'],
      ['What if the finished work is not right?', 'Request a revision on the milestone. If you and the other party cannot agree, open a dispute from the contract page and Docket support will review it.'],
      ['Can I withdraw a proposal?', 'Yes. Go to My proposals and click Withdraw while the proposal is still pending or shortlisted.'],
      ['How do I get verified?', 'Verify your email from Settings. ID verification is reviewed by the Docket team.']
    ];
    root.innerHTML = '<div class="page-head"><div><h1>Help center</h1><p class="sub">Answers to common questions, and a way to reach us.</p></div></div><div class="card">' +
      faqs.map(function (f) { return '<div class="faq-item"><button class="faq-q" type="button">' + esc(f[0]) + '<span class="plus">+</span></button><div class="faq-a"><p>' + esc(f[1]) + '</p></div></div>'; }).join('') + '</div>' +
      '<div class="card" style="margin-top:18px;"><h3 style="font-size:16px;margin-bottom:10px;">Contact support</h3><form id="supForm"><div class="field"><textarea name="message" maxlength="3000" placeholder="How can we help?" style="min-height:120px;"></textarea><div class="err-msg"></div></div><button class="btn btn-primary" type="submit">Send message</button></form></div>';
    root.querySelectorAll('.faq-q').forEach(function (b) { b.addEventListener('click', function () { b.parentNode.classList.toggle('open'); }); });
    var fm = document.getElementById('supForm');
    fm.addEventListener('submit', function (e) {
      e.preventDefault(); D.clearErrors(fm);
      D.act(fm.querySelector('[type=submit]'), function () { return D.api('api/misc/support.php', { method: 'POST', data: { message: fm.elements.message.value } }).catch(function (err) { err.errors = { message: err.message }; D.showErrors(fm, err.errors); throw err; }); }).then(function (r) { if (r) fm.reset(); });
    });
  };
  D.views.legal = function (root) {
    var docs = {
      terms: ['Terms of Service', ['Docket is a marketplace connecting clients and freelancers. You are responsible for the accuracy of the information you provide and for complying with the law.', 'Clients and freelancers contract directly with each other. Docket facilitates escrow, messaging and dispute review but is not a party to the work agreement.', 'We may suspend accounts that violate these terms, post fraudulent jobs, or abuse other users.']],
      privacy: ['Privacy Policy', ['We store the information you give us (account, profile, messages, contracts) so the marketplace can function. Passwords are stored only as secure hashes.', 'We do not sell your personal data. Profile information you mark public is visible to other Docket users.', 'You can delete your account at any time from Settings, which removes your personal data from active use.']],
      payments: ['Payment policy', ['Funds for a milestone are held in escrow until the client approves and releases them. A sliding service fee is deducted from the freelancer\'s payout: 15% up to $500 billed to one client, 10% to $10,000, 5% above.', 'This installation uses a simulated escrow ledger. Connect a payment processor before handling real money.']],
      disputes: ['Dispute resolution', ['If you cannot resolve a problem directly, open a dispute from the contract page. Payments freeze while a dispute is open.', 'Our team reviews the evidence and either resumes the contract or cancels it with escrow refunded, and records the decision on the dispute.']],
      community: ['Community guidelines', ['Be honest and respectful. No harassment, discrimination, spam, or misleading job posts.', 'Keep payments and communication on Docket so both parties stay protected. Report anything that looks suspicious.']]
    };
    var key = D.param('page', 'terms'); var d = docs[key] || docs.terms;
    root.innerHTML = '<div class="page-head"><div><h1>' + esc(d[0]) + '</h1></div></div><div class="card legal">' + d[1].map(function (p) { return '<p style="font-size:14.5px;line-height:1.7;margin-bottom:14px;">' + esc(p) + '</p>'; }).join('') +
      '<div class="divider"></div><div class="badge-row">' + Object.keys(docs).map(function (k) { return '<a class="badge badge-grey" href="' + U('pages/legal.php?page=' + k) + '">' + esc(docs[k][0]) + '</a>'; }).join('') + '</div></div>';
  };

  /* =============================== INVITATIONS =============================== */
  D.views.invitations = function (root) {
    var isClient = me.role === 'client';
    root.innerHTML = '<div class="page-head"><div><h1>Invitations</h1><p class="sub">' + (isClient ? 'Freelancers you invited to apply.' : 'Clients who invited you to apply to their jobs.') + '</p></div>' + (isClient ? '<a class="btn btn-outline" href="' + U('pages/freelancers.php') + '">Find talent</a>' : '') + '</div><div id="invList"></div>';
    function load() {
      var box = document.getElementById('invList'); box.innerHTML = '<div class="page-loading"><span class="spinner"></span></div>';
      D.api('api/invites/list.php').then(function (d) {
        if (!d.invites.length) { box.innerHTML = D.emptyState('✉', 'No invitations yet', isClient ? 'Open a freelancer\'s profile and tap "Invite to job".' : 'When a client invites you to a job it will show up here.'); return; }
        box.innerHTML = isClient ? '<div class="table-wrap"><table class="dtable"><thead><tr><th>Freelancer</th><th>Job</th><th>Sent</th><th>Status</th><th></th></tr></thead><tbody>' + d.invites.map(function (i) {
          return '<tr><td><a href="' + U('pages/freelancer-profile.php?id=' + i.freelancerId) + '">' + esc(i.freelancer) + '</a></td><td><a href="' + U('pages/job-details.php?id=' + i.jobId) + '">' + esc(i.jobTitle) + '</a></td><td>' + D.timeAgo(i.createdAt) + '</td><td><span class="badge ' + ({ pending: 'badge-gold', applied: 'badge-teal', declined: 'badge-coral', cancelled: 'badge-grey' }[i.status]) + '">' + esc(i.status) + '</span></td><td>' + (i.status === 'pending' ? '<button class="link-btn" data-cancel="' + i.id + '">Cancel</button>' : '') + '</td></tr>'; }).join('') + '</tbody></table></div>' :
          '<div class="grid grid-2">' + d.invites.map(function (i) {
            return '<div class="job-card"><div class="job-card-top"><div><a href="' + U('pages/job-details.php?id=' + i.jobId) + '"><h3>' + esc(i.jobTitle) + '</h3></a><div class="badge-row"><span class="badge badge-gold">' + esc(i.budget) + '</span><span class="badge ' + ({ pending: 'badge-gold', applied: 'badge-teal', declined: 'badge-coral' }[i.status] || 'badge-grey') + '">' + esc(i.status) + '</span></div></div></div>' +
              '<p class="jc-desc"><b>' + esc(i.client) + '</b> invited you' + (i.message ? ': “' + esc(i.message) + '”' : '.') + '</p><div class="jc-meta"><span>' + D.timeAgo(i.createdAt) + '</span></div>' +
              (i.status === 'pending' && i.jobStatus === 'open' ? '<div style="display:flex;gap:8px;margin-top:12px;"><a class="btn btn-sm btn-primary" href="' + U('pages/apply.php?job=' + i.jobId) + '">Apply now</a><button class="btn btn-sm btn-ghost" data-decline="' + i.id + '">Decline</button></div>' :
                (i.status === 'pending' ? '<div class="fine-print" style="margin-top:10px;">This job is no longer open.</div>' : '')) + '</div>'; }).join('') + '</div>';
      }, function (e) { box.innerHTML = D.emptyState('⚠', 'Error', e.message); });
    }
    root.addEventListener('click', function (e) {
      var c = e.target.closest('[data-cancel]'), d = e.target.closest('[data-decline]');
      var run = function (el, id, action) { D.act(el, function () { return D.api('api/invites/respond.php', { method: 'POST', data: { id: id, action: action } }); }).then(function (r) { if (r) load(); }); };
      if (c) D.confirm('Cancel this invitation?', 'The freelancer will no longer see it.', function () { run(c, c.dataset.cancel, 'cancel'); }, true);
      if (d) D.confirm('Decline this invitation?', 'The client will be told you are not interested.', function () { run(d, d.dataset.decline, 'decline'); }, true);
    });
    load();
  };

  /* =============================== SAVED SEARCHES / JOB ALERTS =============================== */
  D.views['saved-searches'] = function (root) {
    root.innerHTML = '<div class="page-head"><div><h1>Job alerts</h1><p class="sub">Save a search and we notify you the moment a matching job is posted.</p></div><a class="btn btn-primary" href="' + U('pages/jobs.php') + '">Find work &amp; save a search</a></div><div id="ssList"></div>';
    function summary(s) {
      var parts = [];
      if (s.q) parts.push('“' + s.q + '”'); if (s.category) parts.push(s.category); if (s.skill) parts.push(s.skill);
      if (s.budgetType) parts.push(s.budgetType === 'hourly' ? 'Hourly' : 'Fixed price'); if (s.experience) parts.push(s.experience);
      if (s.minBudget != null) parts.push('≥ ' + D.fmtMoney(s.minBudget)); if (s.maxBudget != null) parts.push('≤ ' + D.fmtMoney(s.maxBudget));
      return parts;
    }
    function link(s) { return U('pages/jobs.php?' + D.qs({ q: s.q, category: s.categoryId, skill: s.skill, budgetType: s.budgetType, experience: s.experience, minBudget: s.minBudget, maxBudget: s.maxBudget })); }
    function load() {
      D.api('api/searches/list.php').then(function (d) {
        document.getElementById('ssList').innerHTML = d.searches.length ? '<div class="grid grid-2">' + d.searches.map(function (s) {
          return '<div class="card"><div style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start;"><h3 style="font-size:16px;">' + esc(s.name) + '</h3>' +
            '<label class="switch" title="Email and in-app alerts"><input type="checkbox" data-alerts="' + s.id + '" ' + (s.alerts ? 'checked' : '') + '><span class="slider"></span></label></div>' +
            '<div class="badge-row" style="margin:10px 0;">' + summary(s).map(function (x) { return '<span class="skill-tag">' + esc(x) + '</span>'; }).join('') + '</div>' +
            '<div class="fine-print">' + (s.alerts ? 'Alerts on' : 'Alerts off') + (s.lastAlertAt ? ' · last alert ' + D.timeAgo(s.lastAlertAt) : '') + '</div>' +
            '<div style="display:flex;gap:8px;margin-top:12px;"><a class="btn btn-sm btn-outline" href="' + link(s) + '">Run search</a><button class="btn btn-sm btn-ghost" style="color:#C1432D;" data-del="' + s.id + '">Delete</button></div></div>'; }).join('') + '</div>' :
          D.emptyState('🔔', 'No saved searches', 'On the Find work page, set your filters and tap "Save search & get alerts".', '<a class="btn btn-primary" style="margin-top:12px;" href="' + U('pages/jobs.php') + '">Find work</a>');
      }, function (e) { document.getElementById('ssList').innerHTML = D.emptyState('⚠', 'Error', e.message); });
    }
    root.addEventListener('change', function (e) {
      var t = e.target.closest('[data-alerts]'); if (!t) return;
      D.act(null, function () { return D.api('api/searches/update.php', { method: 'POST', data: { id: t.dataset.alerts, alerts: t.checked } }); }).then(function (r) { if (!r) t.checked = !t.checked; else load(); });
    });
    root.addEventListener('click', function (e) {
      var d = e.target.closest('[data-del]'); if (!d) return;
      D.confirm('Delete this saved search?', 'You will stop receiving alerts for it.', function () { D.act(d, function () { return D.api('api/searches/update.php', { method: 'POST', data: { id: d.dataset.del, 'delete': true } }); }).then(function (r) { if (r) load(); }); }, true);
    });
    load();
  };
})();
