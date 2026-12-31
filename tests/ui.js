const { JSDOM, VirtualConsole } = require('jsdom');
const fs = require('fs');
const BASE = process.env.DOCKET_TEST_URL || 'http://127.0.0.1:8080';
const ROOT = (process.env.DOCKET_JS || require('path').join(__dirname, '..', 'assets', 'js')) + '/';
// usage: npm i jsdom (in this folder) && node ui.js
let pass = 0, fail = 0;
const ok = (n, c, x) => { if (c) { pass++; console.log('  PASS ', n); } else { fail++; console.log('  FAIL ', n, x || ''); } };

async function login(email, pw) {
  let cookie = '';
  const jar = (r) => { (r.headers.getSetCookie?.() || []).forEach(c => { const kv = c.split(';')[0]; const k = kv.split('=')[0]; cookie = cookie.split('; ').filter(x => x && !x.startsWith(k + '=')).concat(kv).join('; '); }); };
  let r = await fetch(BASE + '/api/auth/me.php'); jar(r); const csrf = (await r.json()).data.csrf;
  r = await fetch(BASE + '/api/auth/login.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, cookie }, body: JSON.stringify({ email, password: pw }) }); jar(r);
  const j = await r.json(); if (!j.success) throw new Error('login failed ' + email + JSON.stringify(j));
  return { get cookie() { return cookie; }, jar };
}

async function render(sess, path, wait = 700, interact) {
  const r = await fetch(BASE + '/' + path, { headers: { cookie: sess.cookie }, redirect: 'manual' });
  if (sess.jar) sess.jar(r);
  const html = await r.text();
  if (r.status !== 200) return { status: r.status, html };
  const errors = [];
  const vc = new VirtualConsole(); vc.on('jsdomError', e => errors.push('jsdomError: ' + (e.detail || e.message))); vc.on('error', (...a) => errors.push('console.error: ' + a.join(' ')));
  const dom = new JSDOM(html.replace(/<script src="[^"]*"><\/script>/g, ''), { url: BASE + '/' + path, runScripts: 'dangerously', pretendToBeVisual: true, virtualConsole: vc });
  const w = dom.window;
  w.fetch = (u, o = {}) => fetch(new URL(u, BASE + '/').href, { ...o, headers: { ...(o.headers || {}), cookie: sess.cookie } });
  w.scrollTo = () => {}; w.matchMedia = w.matchMedia || (() => ({ matches: false, addListener() {}, removeListener() {}, addEventListener() {} }));
  w.IntersectionObserver = class { observe() {} unobserve() {} disconnect() {} };
  w.requestAnimationFrame = (f) => setTimeout(f, 0);
  const scripts = [...html.matchAll(/<script src="([^"]*assets\/js\/[^"]*)"><\/script>/g)].map(m => m[1].split('/').pop());
  for (const s of scripts) { try { w.eval(fs.readFileSync(ROOT + s, 'utf8')); } catch (e) { errors.push('load ' + s + ': ' + e.message); } }
  w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
  await new Promise(r => setTimeout(r, wait));
  if (interact) await interact(w, errors);
  return { status: 200, w, errors, root: w.document.getElementById('viewRoot'), html };
}
const text = (r) => r.root ? r.root.textContent.replace(/\s+/g, ' ') : '';
const bad = (r) => /Something went wrong|could not be displayed|Could not load/i.test(text(r));

(async () => {
  const jr = await login('junior@example.com', 'demo1234'), mc = await login('marcus@brightloop.io', 'demo1234'), am = await login('amara@example.com', 'demo1234'), tq = await login('tariq@example.com', 'demo1234'), cl = await login('client@docket.app', 'demo1234'), fr = await login('freelancer@docket.app', 'demo1234'), ad = await login('admin@docket.app', 'admin123');
  const cases = [
    ['client', cl, 'pages/dashboard.php', 'Active jobs'], ['client', cl, 'pages/jobs.php', 'open job'], ['client', cl, 'pages/job-details.php?id=1', 'About the client'],
    ['client', cl, 'pages/post-job.php', 'Post a job'], ['client', cl, 'pages/post-job.php?id=1', 'Edit job'], ['client', cl, 'pages/my-jobs.php', 'My jobs'],
    ['client', cl, 'pages/job-applications.php?job=1', 'Proposals for'], ['client', cl, 'pages/applications.php', 'Proposals'], ['client', cl, 'pages/freelancers.php', 'freelancer'],
    ['client', cl, 'pages/freelancer-profile.php?id=4', 'Portfolio'], ['client', cl, 'pages/freelancer-profile.php?id=2', 'Jobs posted'], ['client', cl, 'pages/profile.php', 'Company profile'],
    ['client', cl, 'pages/settings.php', 'Change password'], ['client', cl, 'pages/messages.php', 'Messages'], ['client', cl, 'pages/notifications.php', 'Notifications'],
    ['client', cl, 'pages/contracts.php', 'Contracts'], ['client', cl, 'pages/contract-details.php?id=1', 'Milestones'], ['client', cl, 'pages/milestones.php', 'Milestones'],
    ['client', cl, 'pages/payments.php', 'Total spent'], ['client', cl, 'pages/saved.php', 'Saved freelancers'], ['client', cl, 'pages/disputes.php', 'Disputes'], ['client', cl, 'pages/dispute-new.php?contract=1', 'Open a dispute'],
    ['client', cl, 'pages/help.php', 'Help center'], ['client', cl, 'pages/legal.php?page=privacy', 'Privacy Policy'],
    ['freelancer', fr, 'pages/dashboard.php', 'Available balance'], ['freelancer', fr, 'pages/jobs.php', 'open job'], ['freelancer', fr, 'pages/job-details.php?id=3', 'Submit a proposal'],
    ['freelancer', fr, 'pages/apply.php?job=3', 'Cover letter'], ['freelancer', fr, 'pages/applications.php', 'My proposals'], ['freelancer', fr, 'pages/profile.php', 'Portfolio'],
    ['freelancer', fr, 'pages/freelancer-profile.php?id=4', 'Edit profile'], ['freelancer', fr, 'pages/contracts.php', 'Contracts'], ['freelancer', fr, 'pages/contract-details.php?id=1', 'Waiting for the client'],
    ['freelancer', fr, 'pages/payments.php', 'Available balance'], ['freelancer', fr, 'pages/saved.php', 'Saved jobs'], ['freelancer', fr, 'pages/settings.php', 'Notifications'], ['freelancer', fr, 'pages/milestones.php', 'Milestones'],
  ];
  console.log('\n== UI: every page executes its JS views against the live API ==');
  for (const [role, s, p, expect] of cases) {
    const r = await render(s, p);
    ok(`${role}: ${p}`, r.status === 200 && !bad(r) && text(r).includes(expect) && r.errors.length === 0 && !/undefined|\[object Object\]|NaN/.test(text(r)), r.status !== 200 ? r.status : (r.errors[0] || text(r).slice(0, 160)));
  }

  console.log('\n== UI: interactions ==');
  // messages: open thread, send message
  let r = await render(fr, 'pages/messages.php?c=1', 900, async (w) => {
    const inp = w.document.querySelector('#msgForm input[name=body]'); if (inp) { inp.value = 'jsdom hello'; w.document.getElementById('msgForm').dispatchEvent(new w.Event('submit', { cancelable: true, bubbles: true })); await new Promise(r => setTimeout(r, 700)); }
  });
  ok('messages: thread opens and message sends via fetch', r.root.querySelectorAll('.bubble').length >= 3 && /jsdom hello/.test(r.root.textContent), r.errors[0] || r.root.querySelectorAll('.bubble').length);
  // notifications dropdown
  r = await render(cl, 'pages/dashboard.php', 600, async (w) => { w.document.querySelector('[data-action="toggle-notif"]').dispatchEvent(new w.MouseEvent('click', { bubbles: true })); await new Promise(r => setTimeout(r, 600)); });
  ok('notification dropdown loads real notifications', r.w.document.querySelectorAll('#notifPanel .notif-item').length >= 1 && r.w.document.getElementById('notifDropdown').classList.contains('open'), r.errors[0]);
  // jobs filtering/search triggers new fetch and re-renders
  r = await render(fr, 'pages/jobs.php', 600, async (w) => { const i = w.document.getElementById('jobSearchInput'); i.value = 'Shopify'; i.dispatchEvent(new w.Event('input', { bubbles: true })); await new Promise(r => setTimeout(r, 1100)); });
  ok('jobs: search re-queries API and shows 1 result', r.root.querySelectorAll('.job-card').length === 1 && /Shopify/.test(r.root.textContent), r.root.querySelectorAll('.job-card').length);
  r = await render(fr, 'pages/jobs.php', 600, async (w) => { w.document.querySelector('#catChips [data-cat="4"]').dispatchEvent(new w.MouseEvent('click', { bubbles: true })); await new Promise(r => setTimeout(r, 700)); });
  ok('jobs: category chip filters', r.root.querySelectorAll('.job-card').length >= 1 && r.root.querySelectorAll('.job-card').length < 9, r.root.querySelectorAll('.job-card').length);
  // post-job wizard validation + step navigation
  r = await render(cl, 'pages/post-job.php', 500, async (w) => { w.document.getElementById('pjNext').click(); await new Promise(r => setTimeout(r, 100)); });
  ok('post-job: step 1 validation blocks empty form', r.root.querySelectorAll('.field.error').length >= 2 && r.root.querySelector('.wizard-step.active').textContent.includes('1.'));
  r = await render(cl, 'pages/post-job.php', 500, async (w) => {
    const d = w.document; d.getElementById('pj-title').value = 'UI test job posting'; d.getElementById('pj-category').value = '1'; d.getElementById('pj-desc').value = 'A long enough description for the UI test job.';
    d.getElementById('pjNext').click(); await new Promise(r => setTimeout(r, 100));
    d.getElementById('pj-max').value = '500'; d.getElementById('pjNext').click(); await new Promise(r => setTimeout(r, 100));
    d.getElementById('pjNext').click(); await new Promise(r => setTimeout(r, 100));
  });
  ok('post-job: wizard reaches preview with entered data', r.root.querySelector('.wizard-step.active').textContent.includes('4.') && /UI test job posting/.test(r.root.textContent) && /\$500/.test(r.root.textContent), r.errors[0] || text(r).slice(0, 200));
  // contract detail: freelancer sees submit action on funded/revision milestone, client sees approve
  r = await render(cl, 'pages/contract-details.php?id=1', 600);
  ok('contract: client sees Approve + Request revision on submitted milestone', /Approve/.test(r.root.textContent) && /Request revision/.test(r.root.textContent) && r.root.querySelector('[data-m="fund"]'));
  r = await render(fr, 'pages/contract-details.php?id=1', 600);
  ok('contract: freelancer gets no client-only actions', !r.root.querySelector('[data-m="approve"],[data-m="fund"],[data-m="release"]'));
  // apply page milestone builder
  r = await render(fr, 'pages/apply.php?job=3', 600);
  ok('apply: hourly job has no milestone builder', !r.root.querySelector('#msBuilder'));
  r = await render(fr, 'pages/apply.php?job=6', 600);
  ok('apply: fixed job shows milestone builder', !!r.root.querySelector('#msBuilder'));
  // XSS: job title with markup must render as text
  const csrfR = await fetch(BASE + '/api/auth/me.php', { headers: { cookie: cl.cookie } }); const csrf = (await csrfR.json()).data.csrf;
  const cr = await fetch(BASE + '/api/jobs/create.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, cookie: cl.cookie }, body: JSON.stringify({ title: 'XSS <img src=x onerror=window.__xss=1> test', description: '<script>window.__xss=1</script> description long enough here', categoryId: 1, budgetType: 'fixed', budgetMax: 100 }) });
  const xid = (await cr.json()).data.id;
  r = await render(fr, 'pages/job-details.php?id=' + xid, 600);
  ok('XSS: malicious job title/description render as inert text', !r.root.querySelector('img[src="x"]') && !r.root.querySelector('script') && r.w.__xss === undefined && /XSS <img/.test(r.root.textContent));
  r = await render(fr, 'pages/jobs.php?q=XSS', 800);
  ok('XSS: job cards escape markup', !r.root.querySelector('img[src="x"]') && r.w.__xss === undefined);
  // 404 handling in view
  r = await render(fr, 'pages/job-details.php?id=99999', 500);
  ok('job-details: missing job shows friendly state', /Job not found/.test(text(r)));
  r = await render(fr, 'pages/contract-details.php?id=2', 500);
  ok('contract-details: non-party gets "not found"', /Contract not found/.test(text(r)));

  console.log('\n== UI: Phase 1 ==');
  for (const [role, sess, p, expect] of [['client', cl, 'pages/invitations.php', 'Freelancers you invited'], ['freelancer', fr, 'pages/invitations.php', 'No invitations yet'], ['freelancer', tq, 'pages/invitations.php', 'Apply now'],
      ['freelancer', fr, 'pages/saved-searches.php', 'Figma design jobs'], ['freelancer', tq, 'pages/dashboard.php', 'pending job invitation']]) {
    const x = await render(sess, p); ok(`${role}: ${p} (${expect})`, x.status === 200 && !bad(x) && text(x).includes(expect) && x.errors.length === 0, x.errors[0] || text(x).slice(0, 150));
  }
  r = await render(tq, 'pages/invitations.php', 600);
  ok('invitations: shows client message and Decline button', /Shopify|love a proposal/.test(text(r)) && !!r.root.querySelector('[data-decline]'));
  r = await render(cl, 'pages/freelancer-profile.php?id=6', 600);
  ok('profile: level pill + review reply visible', /Rising Talent/.test(text(r)) && /replied:/.test(text(r)) && /Thank you Marcus/.test(text(r)));
  r = await render(cl, 'pages/freelancer-profile.php?id=4', 600, async (w) => { w.document.querySelector('[data-action="invite-fl"]').dispatchEvent(new w.MouseEvent('click', { bubbles: true })); await new Promise(r => setTimeout(r, 700)); });
  ok('profile: client can open the "Invite to job" modal listing their open jobs', !!r.w.document.getElementById('invForm') && r.w.document.querySelectorAll('#invForm option').length >= 2, r.errors[0]);
  r = await render(cl, 'pages/freelancer-profile.php?id=4', 600, async (w) => {
    w.document.querySelector('[data-action="invite-fl"]').dispatchEvent(new w.MouseEvent('click', { bubbles: true })); await new Promise(r => setTimeout(r, 700));
    const f = w.document.getElementById('invForm'); f.elements.message.value = 'UI test invite'; f.dispatchEvent(new w.Event('submit', { cancelable: true, bubbles: true })); await new Promise(r => setTimeout(r, 800));
  });
  ok('profile: sending an invitation succeeds (toast)', /Invitation sent/.test(r.w.document.getElementById('toastContainer').textContent), r.w.document.getElementById('toastContainer').textContent);
  r = await render(fr, 'pages/freelancer-profile.php?id=4', 500); ok('own profile has no invite button', !r.root.querySelector('[data-action="invite-fl"]'));
  r = await render(cl, 'pages/freelancers.php', 600); ok('talent cards show level pills', r.root.querySelectorAll('.talent-card .badge').length >= 3 && /Rising Talent|New/.test(text(r)));
  r = await render(fr, 'pages/jobs.php', 600, async (w) => { w.document.getElementById('fSave').click(); await new Promise(r => setTimeout(r, 200)); });
  ok('jobs: "Save search" with no filters shows a hint, no modal', !r.w.document.getElementById('ssForm') && /Set a keyword or filter/.test(r.w.document.getElementById('toastContainer').textContent));
  r = await render(fr, 'pages/jobs.php?q=design', 700, async (w) => { w.document.getElementById('fSave').click(); await new Promise(r => setTimeout(r, 300)); });
  ok('jobs: "Save search" with a filter opens the modal', !!r.w.document.getElementById('ssForm') && r.w.document.getElementById('ssForm').elements.name.value === 'design');
  r = await render(cl, 'pages/jobs.php', 500); ok('clients do not get the save-search button', !r.root.querySelector('#fSave'));
  r = await render(cl, 'pages/contract-details.php?id=1', 700);
  ok('contract: client sees pending change request with Accept/Decline', /Pending change requests/.test(text(r)) && !!r.root.querySelector('[data-cr="accept"]') && !!r.root.querySelector('[data-cr="decline"]') && !!r.root.querySelector('[data-m="change"]'));
  ok('contract: invoice link for released milestone + contract invoice', !!r.root.querySelector('a[href*="invoice.php?milestone=1"]') && !!r.root.querySelector('a[href*="invoice.php?contract=1"]'));
  r = await render(fr, 'pages/contract-details.php?id=1', 700); ok('contract: requester sees "Cancel request", not Accept', !!r.root.querySelector('[data-cr="cancel"]') && !r.root.querySelector('[data-cr="accept"]') && /Earnings statement/.test(text(r)));
  r = await render(cl, 'pages/contract-details.php?id=1', 700, async (w) => { w.document.querySelector('[data-m="change"]').dispatchEvent(new w.MouseEvent('click', { bubbles: true })); await new Promise(r => setTimeout(r, 200)); });
  ok('contract: "Request change" modal opens with deadline/amount switch', !!r.w.document.getElementById('crForm') && !!r.w.document.getElementById('crForm').elements.type);
  r = await render(fr, 'pages/payments.php', 600); ok('payments: freelancer gets Statement links', !!r.root.querySelector('a[href*="invoice.php?milestone="]'));
  r = await render(cl, 'pages/payments.php', 600); ok('payments: client gets Invoice links', !!r.root.querySelector('a[href*="invoice.php?milestone="]'));
  r = await render(cl, 'pages/messages.php?c=1', 800); ok('messages: attach button present in composer', !!r.root.querySelector('#msgFile') && !!r.root.querySelector('.attach-btn'));
  r = await render(fr, 'pages/messages.php?c=1', 800, async (w) => { const f = w.document.getElementById('msgForm'); f.elements.body.value = 'ui attach test'; f.dispatchEvent(new w.Event('submit', { cancelable: true, bubbles: true })); await new Promise(r => setTimeout(r, 700)); });
  ok('messages: text send still works with new composer', /ui attach test/.test(r.root.textContent), r.errors[0]);

  console.log('\n== UI: Phase 2 ==');
  for (const [role, sess, p, expect] of [['client', mc, 'pages/timesheets.php', 'Waiting for your approval'], ['freelancer', jr, 'pages/timesheets.php', 'Track time'], ['freelancer', fr, 'pages/skill-tests.php', 'Passed'],
      ['client', cl, 'pages/referrals.php', 'Your referral link'], ['freelancer', tq, 'pages/agency.php', 'Alavi Labs'],
      ['freelancer', fr, 'pages/agency.php', 'Create your agency'], ['freelancer', am, 'pages/agency.php', 'Invitations to join an agency'], ['freelancer', jr, 'pages/dashboard.php', 'Hours this week'],
      ['client', mc, 'pages/dashboard.php', 'timesheets'], ['freelancer', tq, 'pages/apply.php?job=6', 'Apply as my agency'], ['client', mc, 'pages/contract-details.php?id=3', 'Time & weekly billing']]) {
    const x = await render(sess, p, 800); ok(`${role}: ${p} (${expect})`, x.status === 200 && !bad(x) && text(x).includes(expect) && x.errors.length === 0 && !/undefined|\[object Object\]|NaN/.test(text(x)), x.errors[0] || text(x).slice(0, 160));
  }
  r = await render(jr, 'pages/contract-details.php?id=3', 900);
  ok('hourly contract (freelancer): timer, manual entry, submit buttons', !!r.root.querySelector('#tStart') && !!r.root.querySelector('#manualForm') && !!r.root.querySelector('#submitWeek') && !r.root.querySelector('[data-m="fund"]'));
  ok('hourly contract: no milestone card is shown', /Hourly rate/.test(text(r)) && !r.root.querySelector('#msList') || getComputedStyleHidden(r));
  function getComputedStyleHidden(x) { const c = x.root.querySelector('#msList'); return c && c.closest('.card').style.display === 'none'; }
  r = await render(jr, 'pages/contract-details.php?id=3', 900, async (w) => { w.document.getElementById('tStart').click(); await new Promise(r => setTimeout(r, 900)); });
  ok('start timer: running clock + Stop button appear', !!r.root.querySelector('#tClock') && !!r.root.querySelector('#tStop') && /\d\d:\d\d:\d\d/.test(r.root.querySelector('#tClock').textContent), r.errors[0] || r.w.document.getElementById('toastContainer').textContent);
  r = await render(jr, 'pages/contract-details.php?id=3', 900, async (w) => {
    const f = w.document.getElementById('manualForm'); f.elements.hours.value = '1'; f.elements.mins.value = '30'; f.elements.description.value = 'ui manual entry'; f.dispatchEvent(new w.Event('submit', { cancelable: true, bubbles: true })); await new Promise(r => setTimeout(r, 900));
  });
  ok('manual time entry saves and appears in the table', /ui manual entry/.test(text(r)) && /1:30/.test(text(r)), r.errors[0] || r.w.document.getElementById('toastContainer').textContent);
  r = await render(mc, 'pages/contract-details.php?id=3', 900, async (w) => { w.document.querySelector('[data-week]').click(); await new Promise(r => setTimeout(r, 900)); });
  ok('client: opens last week from history and sees Approve & pay', !!r.root.querySelector('#approveWeek') && !!r.root.querySelector('#rejectWeek') && /Approve & pay \$312.50/.test(text(r)), r.errors[0] || text(r).slice(0, 200));
  r = await render(mc, 'pages/contract-details.php?id=3', 900, async (w) => { w.document.querySelector('[data-week]').click(); await new Promise(r => setTimeout(r, 800)); w.document.getElementById('rejectWeek').click(); await new Promise(r => setTimeout(r, 200)); });
  ok('client: "Send back" opens a reason modal', !!r.w.document.getElementById('rjForm'));
  r = await render(mc, 'pages/contract-details.php?id=3', 900); ok('client: Complete/End contract actions for hourly', !!r.root.querySelector('[data-act="complete"]') && !r.root.querySelector('[data-act="add-ms"]'));
  r = await render(jr, 'pages/contract-details.php?id=3', 900); ok('freelancer does not get "Complete contract"', !r.root.querySelector('[data-act="complete"]'));
  r = await render(fr, 'pages/skill-test.php?id=2', 700);
  ok('skill test: 5 questions, 4 options each, countdown clock', r.root.querySelectorAll('input[type=radio]').length === 20 && /\d\d:\d\d/.test(r.root.querySelector('#qClock').textContent) && !/correct/i.test(r.root.innerHTML));
  r = await render(fr, 'pages/skill-test.php?id=1', 600); ok('skill test: already passed → friendly message', /already passed/i.test(text(r)));
  r = await render(tq, 'pages/agency.php', 800); ok('agency owner: invite form, share buttons, delete', !!r.root.querySelector('#invForm') && r.root.querySelectorAll('[data-share]').length >= 1 && !!r.root.querySelector('#delAg') && /Revenue|Share 25%/.test(text(r)));
  r = await render(jr, 'pages/agency.php', 800); ok('agency member: Leave button, no owner controls', !!r.root.querySelector('[data-leave]') && !r.root.querySelector('#invForm') && !r.root.querySelector('#delAg'));
  r = await render(am, 'pages/agency.php', 800);
  ok('agency invitation shows Accept / Decline', !!r.root.querySelector('[data-inv="accept"]') && !!r.root.querySelector('[data-inv="decline"]'));
  r = await render(cl, 'pages/referrals.php', 800, async (w) => { w.document.getElementById('copyRef').click(); await new Promise(r => setTimeout(r, 200)); });
  ok('referrals: link input holds the sign-up URL with code', /register\.php\?ref=[A-Z0-9]{6,}/.test(r.root.querySelector('#refLink').value));
  r = await render(cl, 'pages/freelancer-profile.php?id=4', 700); ok('profile: verified skills badge visible to clients', /Verified skills/.test(text(r)) && /✓ Figma/.test(text(r)));
  r = await render(cl, 'pages/freelancer-profile.php?id=5', 700); ok('profile: agency badge shows on team lead', /Alavi Labs/.test(text(r)));
  r = await render(fr, 'pages/settings.php', 700); ok('settings: online-status toggle', !!r.root.querySelector('[data-pref="presence"]'));
  r = await render(cl, 'pages/messages.php?c=1', 900); ok('messages: presence dot + typing line present', !!r.root.querySelector('#typingLine') && !!r.root.querySelector('.presence-dot'), text(r).slice(0, 120));
  r = await render(mc, 'pages/job-applications.php?job=12', 700); ok('proposals page for an hourly job renders', !bad(r) && r.errors.length === 0);
  r = await render(cl, 'pages/post-job.php', 400); ok('sidebar has Timesheets + Refer & earn (client)', /Timesheets/.test(text({root: r.w.document.getElementById('appSidebar')})) && /Refer & earn/.test(r.w.document.getElementById('appSidebar').textContent));
  r = await render(fr, 'pages/jobs.php', 400); ok('sidebar has Skill tests, My agency, Refer & earn (freelancer)', /Skill tests/.test(r.w.document.getElementById('appSidebar').textContent) && /My agency/.test(r.w.document.getElementById('appSidebar').textContent));

  console.log('\n== UI: admin pages (server-rendered + admin.js) ==');
  for (const p of ['admin/index.php', 'admin/users.php', 'admin/jobs.php', 'admin/reports.php', 'admin/categories.php', 'admin/settings.php', 'admin/disputes.php', 'admin/tests.php', 'admin/referrals.php', 'admin/agencies.php']) {
    const x = await render(ad, p, 300); ok('admin: ' + p, x.status === 200 && x.errors.length === 0 && x.root.textContent.length > 50, x.errors[0]);
  }
  r = await render(ad, 'admin/users.php', 300, async (w) => { const b = w.document.querySelector('[data-admin][data-do="verify"]'); w.document.__b = !!b; });
  ok('admin: users table has action buttons wired', r.w.document.querySelectorAll('[data-admin]').length >= 5);
  r = await render(ad, 'admin/categories.php', 300, async (w) => { w.document.querySelector('[data-cat-edit="0"]').dispatchEvent(new w.MouseEvent('click', { bubbles: true })); });
  ok('admin: add-category modal opens', r.w.document.getElementById('formModal').classList.contains('open') && !!r.w.document.getElementById('catForm'));

  r = await render(ad, 'admin/tests.php', 300, async (w) => { w.document.querySelector('[data-test-edit="0"]').dispatchEvent(new w.MouseEvent('click', { bubbles: true })); await new Promise(r => setTimeout(r, 200)); });
  ok('admin: skill-test editor modal opens with a question builder', !!r.w.document.getElementById('testForm') && r.w.document.querySelectorAll('#testForm [data-q]').length === 1 && !!r.w.document.getElementById('addQ'));
  r = await render(ad, 'admin/tests.php', 300, async (w) => { w.document.querySelector('[data-test-edit="0"]').dispatchEvent(new w.MouseEvent('click', { bubbles: true })); await new Promise(r => setTimeout(r, 100)); w.document.getElementById('addQ').click(); await new Promise(r => setTimeout(r, 100)); });
  ok('admin: "Add question" adds a second question block', r.w.document.querySelectorAll('#testForm [data-q]').length === 2);

  console.log('\n== UI: auth pages ==');
  const guest = () => { let cookie = ''; return { get cookie() { return cookie; }, jar(r) { (r.headers.getSetCookie?.() || []).forEach(c => { const kv = c.split(';')[0]; const k = kv.split('=')[0]; cookie = cookie.split('; ').filter(x => x && !x.startsWith(k + '=')).concat(kv).join('; '); }); } }; };
  const anon = guest();
  for (const [p, e] of [['login.php', 'Log in to Docket'], ['register.php', 'Create your account'], ['forgot-password.php', 'Reset your password']]) {
    const x = await render(anon, p, 200); ok('guest: ' + p, x.status === 200 && x.root.textContent.includes(e) && x.errors.length === 0, x.errors[0]);
  }
  r = await render(guest(), 'login.php', 200, async (w) => { const f = w.document.querySelector('form[data-ajax]'); f.elements.email.value = 'client@docket.app'; f.elements.password.value = 'wrong'; f.dispatchEvent(new w.Event('submit', { cancelable: true, bubbles: true })); await new Promise(r => setTimeout(r, 700)); });
  ok('login form: wrong password shows inline error + toast', r.root.querySelector('.field.error') && /Incorrect/.test(r.w.document.getElementById('toastContainer').textContent), r.errors[0]);
  r = await render(guest(), 'register.php', 200, async (w) => { const f = w.document.querySelector('form[data-ajax]'); f.elements.password.value = 'abcdefgh'; f.elements.password2.value = 'different'; f.dispatchEvent(new w.Event('submit', { cancelable: true, bubbles: true })); await new Promise(r => setTimeout(r, 200)); });
  ok('register form: password mismatch caught client-side', /do not match/.test(r.root.textContent));
  r = await render(anon, 'index.php', 400);
  ok('landing page: no JS errors, nav + live stats present', r.errors.length === 0 && /Docket/.test(r.w.document.title), r.errors[0]);

  console.log(`\n==== UI: ${pass} passed, ${fail} failed ====`);
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
