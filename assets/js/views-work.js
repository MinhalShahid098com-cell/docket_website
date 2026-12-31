/* Docket views: contracts, milestones, payments, reviews, disputes. */
(function () {
  'use strict';
  var D = window.Docket, C = D.cfg, esc = D.esc, U = D.url, me = C.user || {};
  var isClient = me.role === 'client';

  /* =============================== CONTRACT LIST =============================== */
  D.views.contracts = function (root) {
    var st = D.param('status');
    root.innerHTML = '<div class="page-head"><div><h1>Contracts</h1><p class="sub">' + (isClient ? 'Your active and past engagements.' : 'Work you have been hired for.') + '</p></div></div>' +
      '<div class="tabbar" id="cTabs">' + [['', 'All'], ['active', 'Active'], ['paused', 'Paused'], ['completed', 'Completed'], ['disputed', 'Disputed'], ['cancelled', 'Cancelled']].map(function (t) {
        return '<button data-st="' + t[0] + '" class="' + (st === t[0] ? 'active' : '') + '">' + t[1] + '</button>'; }).join('') + '</div><div id="cList"></div>';
    function load() {
      var box = document.getElementById('cList'); box.innerHTML = '<div class="page-loading"><span class="spinner"></span></div>';
      D.api('api/contracts/list.php', { query: { status: st } }).then(function (d) {
        box.innerHTML = d.contracts.length ? '<div class="grid grid-2">' + d.contracts.map(function (c) {
          return '<div class="job-card"><div class="job-card-top"><div><a href="' + U('pages/contract-details.php?id=' + c.id) + '"><h3>' + esc(c.jobTitle) + '</h3></a>' +
            '<div style="display:flex;gap:8px;align-items:center;margin-top:8px;">' + D.avatar(c.other, 28) + '<span style="font-size:13px;color:var(--ink-soft);">' + esc(c.other.company && !isClient ? c.other.company : c.other.name) + '</span></div></div>' + D.badges.contract(c.status) + '</div>' +
            '<div class="jc-meta" style="margin-top:14px;padding-top:12px;"><span>' + D.fmtMoney(c.totalAmount) + ' total</span><span>Started ' + D.fmtDate(c.startDate) + '</span></div>' +
            '<a class="btn btn-sm btn-outline" style="margin-top:12px;" href="' + U('pages/contract-details.php?id=' + c.id) + '">Open contract</a></div>'; }).join('') + '</div>' :
          D.emptyState('▦', 'No contracts yet', isClient ? 'When you hire a freelancer, the contract appears here.' : 'When a client hires you, the contract appears here.');
      }, function (e) { box.innerHTML = D.emptyState('⚠', 'Error', e.message); });
    }
    document.getElementById('cTabs').addEventListener('click', function (e) {
      var b = e.target.closest('[data-st]'); if (!b) return; st = b.dataset.st;
      document.querySelectorAll('#cTabs button').forEach(function (x) { x.classList.toggle('active', x === b); }); load();
    });
    load();
  };

  /* =============================== CONTRACT DETAIL =============================== */
  D.views['contract-details'] = function (root) {
    var id = D.param('id');
    function load() {
      D.api('api/contracts/get.php', { query: { id: id } }).then(render, function (e) {
        root.innerHTML = D.emptyState('⚠', 'Contract not found', e.message, '<a class="btn btn-primary" style="margin-top:12px;" href="' + U('pages/contracts.php') + '">All contracts</a>'); });
    }
    D.loading(root); load();

    function crPanel(c) {
      if (!c.changeRequests || !c.changeRequests.length) return '';
      return '<div class="card" style="margin-bottom:16px;border-color:var(--gold-dark);"><h3 style="font-size:16px;margin-bottom:10px;">Pending change requests</h3>' + c.changeRequests.map(function (r) {
        var what = r.type === 'deadline' ? 'Due date: ' + (r.oldDueDate ? D.fmtDate(r.oldDueDate) : 'none') + ' → <b>' + D.fmtDate(r.newDueDate) + '</b>' : 'Amount: ' + D.fmtMoney(r.oldAmount) + ' → <b>' + D.fmtMoney(r.newAmount) + '</b>';
        return '<div class="cr-card"><div style="font-weight:700;font-size:14px;">' + esc(r.milestone) + '</div><div style="font-size:13.5px;margin:4px 0;">' + what + '</div>' +
          '<div class="fine-print" style="margin-bottom:8px;">' + (r.mine ? 'You' : esc(r.requester)) + ' asked ' + D.timeAgo(r.createdAt) + ': “' + esc(r.reason) + '”</div><div style="display:flex;gap:8px;flex-wrap:wrap;">' +
          (r.mine ? '<button class="btn btn-sm btn-ghost" data-cr="cancel" data-id="' + r.id + '">Cancel request</button>' :
            '<button class="btn btn-sm btn-teal" data-cr="accept" data-id="' + r.id + '">Accept</button><button class="btn btn-sm btn-outline" data-cr="decline" data-id="' + r.id + '">Decline</button>') + '</div></div>';
      }).join('') + '</div>';
    }
    function changeModal(c, m) {
      D.modal('<h3>Request a change — ' + esc(m.title) + '</h3><p class="fine-print" style="margin-top:4px;">The other party must accept before anything changes.</p><form class="modal-form" id="crForm" style="margin-top:12px;">' +
        '<div class="field"><label>What would you like to change?</label><select name="type"><option value="deadline">Due date</option><option value="budget">Amount</option></select></div>' +
        '<div class="field" id="crDate"><label>New due date</label><input type="date" name="newDueDate" min="' + new Date().toISOString().slice(0, 10) + '" value="' + esc(m.dueDate || '') + '"><div class="err-msg"></div></div>' +
        '<div class="field" id="crAmt" style="display:none;"><label>New amount (USD) — now ' + D.fmtMoney(m.amount) + '</label><input type="number" name="newAmount" min="1" step="1" value="' + m.amount + '"><div class="err-msg"></div></div>' +
        '<div class="field"><label>Reason</label><textarea name="reason" maxlength="1500" placeholder="Explain why you need this change."></textarea><div class="err-msg"></div></div>' +
        '<div class="gmodal-actions"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button class="btn btn-primary" type="submit">Send request</button></div></form>');
      var fm = document.getElementById('crForm');
      fm.elements.type.addEventListener('change', function () { var b = fm.elements.type.value === 'budget'; document.getElementById('crDate').style.display = b ? 'none' : ''; document.getElementById('crAmt').style.display = b ? '' : 'none'; });
      fm.addEventListener('submit', function (e) {
        e.preventDefault(); D.clearErrors(fm);
        var data = { milestoneId: m.id, type: fm.elements.type.value, newDueDate: fm.elements.newDueDate.value, newAmount: fm.elements.newAmount.value, reason: fm.elements.reason.value };
        D.act(fm.querySelector('[type=submit]'), function () { return D.api('api/contracts/change-request.php', { method: 'POST', data: data }).catch(function (err) { D.showErrors(fm, err.errors); throw err; }); }).then(function (r) { if (r) { D.closeModal(); load(); } });
      });
    }
    function mActions(c, m) {
      var a = '', open = c.status === 'active';
      if (isClient) {
        if (m.status === 'pending' && open) a += '<button class="btn btn-sm btn-primary" data-m="fund" data-id="' + m.id + '">Fund milestone</button><button class="btn btn-sm btn-ghost" data-m="edit" data-id="' + m.id + '">Edit</button><button class="btn btn-sm btn-ghost" data-m="remove" data-id="' + m.id + '">Remove</button>';
        else if (m.status === 'pending') a += '<button class="btn btn-sm btn-ghost" data-m="edit" data-id="' + m.id + '">Edit</button>';
        if (m.status === 'submitted' && open) a += '<button class="btn btn-sm btn-teal" data-m="approve" data-id="' + m.id + '">Approve</button><button class="btn btn-sm btn-outline" data-m="revision" data-id="' + m.id + '">Request revision</button>';
        if (m.status === 'approved' && open) a += '<button class="btn btn-sm btn-coral" data-m="release" data-id="' + m.id + '">Release payment</button>';
      } else if (open) {
        if (m.status === 'funded') a += '<button class="btn btn-sm btn-outline" data-m="start" data-id="' + m.id + '">Start work</button>';
        if (['funded', 'in_progress', 'revision_requested'].indexOf(m.status) > -1) a += '<button class="btn btn-sm btn-primary" data-m="submit" data-id="' + m.id + '">Submit work</button>';
        if (m.status === 'pending') a += '<span class="fine-print">Waiting for the client to fund this milestone.</span>';
      }
      if (open && ['pending', 'funded', 'in_progress', 'revision_requested'].indexOf(m.status) > -1) a += '<button class="btn btn-sm btn-ghost" data-m="change" data-id="' + m.id + '">Request change</button>';
      if (m.status === 'released') a += '<a class="btn btn-sm btn-ghost" href="' + U('pages/invoice.php?milestone=' + m.id) + '" target="_blank">Invoice</a>';
      return a;
    }
    function render(d) {
      var c = d.contract, other = isClient ? c.freelancer : c.client, canEnd = ['active', 'paused'].indexOf(c.status) > -1;
      var done = c.milestones.filter(function (m) { return m.status === 'released'; }).length, tot = c.milestones.filter(function (m) { return m.status !== 'cancelled'; }).length;
      var pct = tot ? Math.round(done / tot * 100) : 0;
      var hourly = c.type === 'hourly';
      var statsHtml = hourly ?
        D.statCard('Hourly rate', D.fmtMoney(c.hourlyRate) + '/h', c.weeklyLimit ? c.weeklyLimit + ' h weekly limit' : 'No weekly limit') + D.statCard('Billed so far', D.fmtMoney(c.hourly.billed), Math.round(c.hourly.minutesApproved / 6) / 10 + ' h approved') +
        D.statCard('Awaiting approval', D.fmtMoney(c.hourly.awaiting)) + D.statCard('Team', c.agency ? esc(c.agency.name) : 'Individual', c.agency ? 'Agency contract' : '', true) :
        D.statCard('Contract value', D.fmtMoney(c.totalAmount)) + D.statCard('Released', D.fmtMoney(c.released)) + D.statCard('Held in escrow', D.fmtMoney(c.held)) + D.statCard('Progress', pct + '%', done + ' of ' + tot + ' milestones');
      root.innerHTML =
        '<div class="breadcrumb"><a href="' + U('pages/contracts.php') + '">Contracts</a> / ' + esc(c.jobTitle) + '</div>' +
        '<div class="page-head"><div><h1>' + esc(c.jobTitle) + '</h1><p class="sub">' + D.badges.contract(c.status) + ' &nbsp; Started ' + D.fmtDate(c.startDate) + (c.endDate ? ' · Ended ' + D.fmtDate(c.endDate) : '') + '</p></div>' +
        '<div style="display:flex;gap:8px;flex-wrap:wrap;"><a class="btn btn-outline" href="' + U('pages/messages.php?with=' + other.id) + '">Message ' + esc(other.name.split(' ')[0]) + '</a>' +
        (isClient && c.status === 'active' && !hourly ? '<button class="btn btn-primary" data-act="add-ms">Add milestone</button>' : '') + '</div></div>' +
        (c.status === 'disputed' ? '<div class="alert alert-warn" style="margin-bottom:16px;"><span>!</span><span>This contract is under dispute. Payments and milestone actions are frozen until Docket support resolves it. ' + (c.openDispute ? '<a class="link-btn" href="' + U('pages/dispute-details.php?id=' + c.openDispute) + '">View dispute</a>' : '') + '</span></div>' : '') +
        (c.status === 'paused' ? '<div class="alert alert-info" style="margin-bottom:16px;"><span>ⓘ</span><span>This contract is paused.</span></div>' : '') +
        '<div class="grid grid-4">' + statsHtml + '</div>' +
        '<div class="two-col" style="margin-top:20px;"><div>' + (hourly ? '<div id="timePanel"></div>' : crPanel(c)) + '<div class="card"' + (hourly ? ' style="display:none"' : '') + '><h3 style="font-size:16px;margin-bottom:12px;">Milestones</h3><div id="msList">' +
        (c.milestones.length ? c.milestones.map(function (m) {
          return '<div class="milestone"><div class="m-head"><div><b>' + esc(m.title) + '</b><div style="font-size:12.5px;color:var(--ink-soft);margin-top:2px;">' + esc(m.description || '') + '</div></div>' +
            '<div style="text-align:right;"><b style="font-family:\'Space Grotesk\';">' + D.fmtMoney(m.amount) + '</b><div style="margin-top:4px;">' + D.badges.milestone(m.status) + '</div></div></div>' +
            '<div class="fine-print" style="margin-top:6px;">' + (m.dueDate ? 'Due ' + D.fmtDate(m.dueDate) : 'No due date') + (m.releasedAt ? ' · Paid ' + D.fmtDate(m.releasedAt) : '') + (m.submittedAt && m.status === 'submitted' ? ' · Submitted ' + D.timeAgo(m.submittedAt) : '') + '</div>' +
            (m.submissionNote ? '<div class="submission"><b style="font-size:12.5px;">Delivery note</b><p style="font-size:13.5px;white-space:pre-wrap;margin-top:4px;">' + esc(m.submissionNote) + '</p>' +
              (m.submissionFile ? '<a class="link-btn" href="' + esc(m.submissionFile.url) + '" target="_blank" rel="noopener">📎 ' + esc(m.submissionFile.name) + '</a>' : '') + '</div>' : '') +
            '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;">' + mActions(c, m) + '</div></div>';
        }).join('') : D.emptyState('◈', 'No milestones', 'Add a milestone to start tracking work.')) + '</div></div>' +
        (c.canReview ? reviewForm(other) : (c.reviewed ? '<div class="alert alert-success" style="margin-top:16px;"><span>✓</span><span>You reviewed this contract. Thank you!</span></div>' : '')) + '</div>' +
        '<div><div class="card"><h4 style="font-size:14px;margin-bottom:10px;">' + (isClient ? 'Freelancer' : 'Client') + '</h4><div style="display:flex;gap:10px;align-items:center;">' + D.avatar(other, 42) +
        '<div><a href="' + U('pages/freelancer-profile.php?id=' + other.id) + '" style="font-weight:700;">' + esc(other.name) + '</a><div style="font-size:12.5px;color:var(--ink-soft);">' + esc((isClient ? other.title : other.company) || '') + '</div></div></div></div>' +
        '<div class="card" style="margin-top:16px;"><h4 style="font-size:14px;margin-bottom:8px;">Deliverables</h4>' + (c.deliverables.length ? '<ul style="padding-left:18px;font-size:13.5px;color:var(--ink-soft);line-height:1.7;">' + c.deliverables.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>' : '<span class="fine-print">None specified.</span>') +
        '<div class="divider"></div><h4 style="font-size:14px;margin-bottom:8px;">Terms</h4><p style="font-size:13px;color:var(--ink-soft);white-space:pre-wrap;">' + esc(c.terms || '') + '</p></div>' +
        (canEnd || c.status === 'completed' ? '<div class="card" style="margin-top:16px;"><h4 style="font-size:14px;margin-bottom:10px;">Contract actions</h4><div style="display:flex;flex-direction:column;gap:8px;">' + (c.released > 0 ? '<a class="btn btn-outline btn-block" target="_blank" href="' + U('pages/invoice.php?contract=' + c.id) + '">' + (isClient ? 'View invoice' : 'Earnings statement') + '</a>' : '') +
          (c.status === 'active' && (isClient || c.isOwnerSide) ? '<button class="btn btn-outline btn-block" data-act="pause">Pause contract</button>' : '') + (c.status === 'paused' && (isClient || c.isOwnerSide) ? '<button class="btn btn-outline btn-block" data-act="resume">Resume contract</button>' : '') +
          (hourly && isClient && c.status === 'active' ? '<button class="btn btn-teal btn-block" data-act="complete">Complete contract</button>' : '') +
          (canEnd && (isClient || c.isOwnerSide) ? '<button class="btn btn-ghost btn-block" style="color:#C1432D;" data-act="end">End contract</button>' : '') +
          (['active', 'paused', 'completed'].indexOf(c.status) > -1 ? '<a class="btn btn-ghost btn-block" href="' + U('pages/dispute-new.php?contract=' + c.id) + '">Open a dispute</a>' : '') + '</div></div>' : '') + '</div></div>';
      wire(c);
      if (hourly) D.timePanel(c, document.getElementById('timePanel'), load);
    }

    function reviewForm(other) {
      var cats = [['communication', 'Communication'], ['quality', 'Quality of work'], ['timeliness', 'Timeliness'], ['professionalism', 'Professionalism']];
      return '<div class="card" style="margin-top:16px;"><h3 style="font-size:16px;">Review ' + esc(other.name) + '</h3><p class="sub" style="font-size:13px;color:var(--ink-soft);margin:4px 0 12px;">This contract is complete — share how it went.</p><form id="reviewForm">' +
        cats.map(function (c) { return '<div class="kv-row" style="align-items:center;"><span>' + c[1] + '</span><span class="rate-stars" data-cat="' + c[0] + '">' + [1, 2, 3, 4, 5].map(function (n) { return '<span data-v="' + n + '" role="button" aria-label="' + n + ' stars">★</span>'; }).join('') + '</span></div>'; }).join('') +
        '<div class="field" style="margin-top:12px;"><label>Comment (optional)</label><textarea name="comment" maxlength="2000"></textarea></div><button class="btn btn-primary" type="submit">Post review</button></form></div>';
    }

    function wire(c) {
      // review stars
      var ratings = {};
      root.querySelectorAll('.rate-stars').forEach(function (g) {
        g.addEventListener('click', function (e) {
          var b = e.target.closest('[data-v]'); if (!b) return; ratings[g.dataset.cat] = parseInt(b.dataset.v, 10);
          g.querySelectorAll('[data-v]').forEach(function (x) { x.classList.toggle('on', parseInt(x.dataset.v, 10) <= ratings[g.dataset.cat]); });
        });
      });
      var rf = document.getElementById('reviewForm');
      if (rf) rf.addEventListener('submit', function (e) {
        e.preventDefault();
        if (Object.keys(ratings).length < 4) { D.toast('Please rate all four categories.', 'error'); return; }
        D.act(rf.querySelector('[type=submit]'), function () { return D.api('api/reviews/create.php', { method: 'POST', data: { contractId: c.id, ratings: ratings, comment: rf.elements.comment.value } }); }).then(function (r) { if (r) load(); });
      });
      // contract-level actions
      root.querySelectorAll('[data-act]').forEach(function (b) {
        b.addEventListener('click', function () {
          var a = b.dataset.act;
          if (a === 'add-ms') { milestoneModal(c, null); return; }
          var run = function () { D.act(b, function () { return D.api('api/contracts/status.php', { method: 'POST', data: { id: c.id, action: a } }); }).then(function (r) { if (r) load(); }); };
          if (a === 'complete') D.confirm('Complete this contract?', 'No more hours can be logged. Make sure all weeks you want to pay are approved first.', run);
          else if (a === 'end') D.confirm('End this contract?', 'Unreleased escrow is refunded to the client and open milestones are cancelled. This cannot be undone.', run, true); else run();
        });
      });
      root.querySelectorAll('[data-cr]').forEach(function (b) {
        b.addEventListener('click', function () {
          var run = function () { D.act(b, function () { return D.api('api/contracts/change-respond.php', { method: 'POST', data: { id: b.dataset.id, action: b.dataset.cr } }); }).then(function (r) { if (r) load(); }); };
          if (b.dataset.cr === 'accept') D.confirm('Accept this change?', 'The milestone will be updated right away. A higher amount adds to escrow; a lower amount refunds the difference (simulated).', run); else run();
        });
      });
      // milestone actions
      root.querySelectorAll('[data-m]').forEach(function (b) {
        b.addEventListener('click', function () {
          var a = b.dataset.m, mid = parseInt(b.dataset.id, 10), m = c.milestones.filter(function (x) { return x.id === mid; })[0];
          var post = function (path, data, then) { D.act(b, function () { return D.api(path, { method: 'POST', data: data || { id: mid } }); }).then(function (r) { if (r) { if (then) then(r); load(); } }); };
          if (a === 'fund') D.confirm('Fund "' + m.title + '"?', D.fmtMoney(m.amount) + ' will be held in escrow until you approve the work. (Payments are simulated in this installation.)', function () { post('api/milestones/fund.php'); });
          else if (a === 'start') post('api/milestones/start.php');
          else if (a === 'approve') D.confirm('Approve this work?', 'You can release payment right after approving.', function () { post('api/milestones/approve.php'); });
          else if (a === 'release') D.confirm('Release ' + D.fmtMoney(m.amount) + '?', 'The freelancer is paid (minus the service fee). This cannot be undone.', function () { post('api/milestones/release.php', null, function (r) { if (D.confetti) D.confetti(); }); });
          else if (a === 'remove') D.confirm('Remove this milestone?', 'It will be cancelled and removed from the contract total.', function () { post('api/milestones/update.php', { id: mid, 'delete': true }); }, true);
          else if (a === 'edit') milestoneModal(c, m);
          else if (a === 'change') changeModal(c, m);
          else if (a === 'revision') revisionModal(m);
          else if (a === 'submit') submitModal(m);
        });
      });
    }

    function milestoneModal(c, m) {
      D.modal('<h3>' + (m ? 'Edit milestone' : 'Add milestone') + '</h3><form class="modal-form" id="msForm" style="margin-top:12px;"><div class="field"><label>Title</label><input name="title" maxlength="150" value="' + esc(m ? m.title : '') + '"><div class="err-msg"></div></div>' +
        '<div class="field"><label>Description (optional)</label><textarea name="description" maxlength="1500">' + esc(m ? (m.description || '') : '') + '</textarea></div>' +
        '<div class="form-grid cols-2"><div class="field"><label>Amount (USD)</label><input name="amount" type="number" min="1" step="1" value="' + (m ? m.amount : '') + '"><div class="err-msg"></div></div>' +
        '<div class="field"><label>Due date</label><input name="dueDate" type="date" value="' + esc(m && m.dueDate || '') + '"><div class="err-msg"></div></div></div>' +
        '<div class="gmodal-actions"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button class="btn btn-primary" type="submit">Save milestone</button></div></form>');
      var fm = document.getElementById('msForm');
      fm.addEventListener('submit', function (e) {
        e.preventDefault(); D.clearErrors(fm);
        var data = { title: fm.elements.title.value, description: fm.elements.description.value, amount: fm.elements.amount.value, dueDate: fm.elements.dueDate.value };
        if (m) data.id = m.id; else data.contractId = c.id;
        D.act(fm.querySelector('[type=submit]'), function () {
          return D.api(m ? 'api/milestones/update.php' : 'api/milestones/create.php', { method: 'POST', data: data }).catch(function (err) { D.showErrors(fm, err.errors); throw err; });
        }).then(function (r) { if (r) { D.closeModal(); load(); } });
      });
    }
    function revisionModal(m) {
      D.modal('<h3>Request a revision</h3><form class="modal-form" id="revForm" style="margin-top:12px;"><div class="field"><label>What needs to change?</label><textarea name="reason" maxlength="1500" placeholder="Be specific so the freelancer can fix it quickly."></textarea></div>' +
        '<div class="gmodal-actions"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button class="btn btn-primary" type="submit">Send request</button></div></form>');
      var fm = document.getElementById('revForm');
      fm.addEventListener('submit', function (e) { e.preventDefault(); D.act(fm.querySelector('[type=submit]'), function () { return D.api('api/milestones/revision.php', { method: 'POST', data: { id: m.id, reason: fm.elements.reason.value } }); }).then(function (r) { if (r) { D.closeModal(); load(); } }); });
    }
    function submitModal(m) {
      D.modal('<h3>Submit work for "' + esc(m.title) + '"</h3><form class="modal-form" id="subForm" style="margin-top:12px;"><div class="field"><label>Delivery note <span class="req">*</span></label><textarea name="note" maxlength="3000" placeholder="Describe what you delivered and where to find it (links, files)."></textarea><div class="err-msg"></div></div>' +
        '<div class="field"><label>Attach a file (optional · max ' + Math.round(C.maxUpload / 1048576) + ' MB)</label><input class="file-input" type="file" name="file" accept=".pdf,.doc,.docx,.txt,.zip,.png,.jpg,.jpeg,.gif,.webp"></div>' +
        '<div class="gmodal-actions"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button class="btn btn-primary" type="submit">Submit for review</button></div></form>');
      var fm = document.getElementById('subForm');
      fm.addEventListener('submit', function (e) {
        e.preventDefault(); D.clearErrors(fm);
        var fd = new FormData(); fd.append('id', m.id); fd.append('note', fm.elements.note.value);
        if (fm.elements.file.files[0]) {
          if (fm.elements.file.files[0].size > C.maxUpload) { D.toast('That file is too large.', 'error'); return; }
          fd.append('file', fm.elements.file.files[0]);
        }
        D.act(fm.querySelector('[type=submit]'), function () {
          return D.api('api/milestones/submit.php', { method: 'POST', form: fd }).catch(function (err) { D.showErrors(fm, err.errors); throw err; });
        }).then(function (r) { if (r) { D.closeModal(); load(); } });
      });
    }
  };

  /* =============================== MILESTONE TRACKER =============================== */
  D.views.milestones = function (root) {
    var st = D.param('status');
    root.innerHTML = '<div class="page-head"><div><h1>Milestones</h1><p class="sub">Every milestone across your contracts.</p></div></div>' +
      '<div class="tabbar" id="mTabs">' + [['', 'All'], ['submitted', 'Needs review'], ['funded', 'Funded'], ['in_progress', 'In progress'], ['revision_requested', 'Revisions'], ['approved', 'Approved'], ['released', 'Paid'], ['pending', 'Unfunded']].map(function (t) {
        return '<button data-st="' + t[0] + '" class="' + (st === t[0] ? 'active' : '') + '">' + t[1] + '</button>'; }).join('') + '</div><div id="mList"></div>';
    function load() {
      var box = document.getElementById('mList'); box.innerHTML = '<div class="page-loading"><span class="spinner"></span></div>';
      D.api('api/milestones/list.php', { query: { status: st } }).then(function (d) {
        box.innerHTML = d.milestones.length ? '<div class="table-wrap"><table class="dtable"><thead><tr><th>Milestone</th><th>Contract</th><th>Amount</th><th>Due</th><th>Status</th></tr></thead><tbody>' + d.milestones.map(function (m) {
          return '<tr><td style="font-weight:600;">' + esc(m.title) + '</td><td><a href="' + U('pages/contract-details.php?id=' + m.contractId) + '">' + esc(m.jobTitle) + '</a></td><td>' + D.fmtMoney(m.amount) + '</td><td>' + (m.dueDate ? D.fmtDate(m.dueDate) : '—') + '</td><td>' + D.badges.milestone(m.status) + '</td></tr>'; }).join('') + '</tbody></table></div>' :
          D.emptyState('◈', 'No milestones here', 'Milestones appear once a contract is created.');
      }, function (e) { box.innerHTML = D.emptyState('⚠', 'Error', e.message); });
    }
    document.getElementById('mTabs').addEventListener('click', function (e) {
      var b = e.target.closest('[data-st]'); if (!b) return; st = b.dataset.st;
      document.querySelectorAll('#mTabs button').forEach(function (x) { x.classList.toggle('active', x === b); }); load();
    });
    load();
  };

  /* =============================== PAYMENTS =============================== */
  D.views.payments = function (root) {
    function load() {
      D.loading(root);
      D.api('api/payments/summary.php').then(function (d) {
        if (d.role === 'client') {
          root.innerHTML = '<div class="page-head"><div><h1>Payments</h1><p class="sub">Escrow and spending for your contracts. Payments are simulated — no real money moves.</p></div></div>' +
            '<div class="grid grid-4">' + D.statCard('Total spent', D.fmtMoney(d.totalSpent), 'Released to freelancers') + D.statCard('In escrow', D.fmtMoney(d.inEscrow), 'Awaiting your approval') + D.statCard('Jobs posted', d.jobsPosted) + D.statCard('Referral balance', D.fmtMoney(d.referralBalance || 0), 'Bonuses you can withdraw') + '</div>' +
            (d.referralBalance > 0 ? '<div style="margin-top:14px;"><button class="btn btn-outline" id="wdRef">Withdraw ' + D.fmtMoney(d.referralBalance) + ' referral balance</button></div>' : '') +
            (d.hourly && d.hourly.length ? '<div class="card" style="margin-top:20px;"><h3 style="font-size:16px;margin-bottom:12px;">Hourly billing</h3><div class="table-wrap"><table class="dtable"><thead><tr><th>Job</th><th>Week</th><th>Hours</th><th>Amount</th><th></th></tr></thead><tbody>' + d.hourly.map(function (h) { return '<tr><td>' + esc(h.job) + '</td><td>' + D.fmtDate(h.weekStart) + '</td><td>' + Math.floor(h.minutes / 60) + ':' + ('0' + h.minutes % 60).slice(-2) + '</td><td>' + D.fmtMoney(h.amount) + '</td><td><a class="link-btn" target="_blank" href="' + U('pages/invoice.php?timesheet=' + h.id + '&contract=0') + '">Invoice</a></td></tr>'; }).join('') + '</tbody></table></div></div>' : '') +
            '<div class="card" style="margin-top:20px;"><h3 style="font-size:16px;margin-bottom:12px;">Milestone payments</h3>' + (d.transactions.length ? '<div class="table-wrap"><table class="dtable"><thead><tr><th>Job</th><th>Milestone</th><th>Amount</th><th>Funded</th><th>Status</th></tr></thead><tbody>' +
            d.transactions.map(function (t) { return '<tr><td>' + esc(t.job) + '</td><td>' + esc(t.milestone) + (t.status === 'released' && t.milestoneId ? ' <a class="link-btn" target="_blank" href="' + U('pages/invoice.php?milestone=' + t.milestoneId) + '">Invoice</a>' : '') + '</td><td>' + D.fmtMoney(t.amount) + '</td><td>' + D.fmtDate(t.date) + '</td><td>' + D.badges.milestone(t.status) + '</td></tr>'; }).join('') + '</tbody></table></div>' :
            D.emptyState('$', 'No payments yet', 'Fund a milestone to see it here.')) + '</div>';
          var wr = document.getElementById('wdRef');
        if (wr) wr.addEventListener('click', function () { D.confirm('Withdraw ' + D.fmtMoney(d.referralBalance) + '?', 'Records a simulated withdrawal of your referral balance.', function () { D.act(wr, function () { return D.api('api/payments/withdraw.php', { method: 'POST', data: {} }); }).then(function (r) { if (r) load(); }); }); });
          return;
        }
        root.innerHTML = '<div class="page-head"><div><h1>Earnings</h1><p class="sub">Your wallet and payout history. Withdrawals are simulated in this installation.</p></div></div>' +
          '<div class="grid grid-4">' + D.statCard('Available balance', D.fmtMoney(d.available), 'Ready to withdraw') + D.statCard('Pending (escrow)', D.fmtMoney(d.pending), 'Held for active milestones') + D.statCard('Total earned', D.fmtMoney(d.totalEarnings), 'Before service fees') + '</div>' +
          '<div style="margin:18px 0;"><button class="btn btn-primary" id="wdBtn" ' + (d.available <= 0 ? 'disabled' : '') + '>Withdraw ' + D.fmtMoney(d.available) + '</button></div>' +
          '<div class="card"><h3 style="font-size:16px;margin-bottom:12px;">Transaction history</h3>' + (d.transactions.length ? '<div class="table-wrap"><table class="dtable"><thead><tr><th>Date</th><th>Description</th><th>Gross</th><th>Fee</th><th>Net</th></tr></thead><tbody>' +
          d.transactions.map(function (t) { var w = t.type === 'withdrawal'; return '<tr><td>' + D.fmtDate(t.date) + '</td><td>' + esc(t.note || '') + (t.type === 'release' && t.milestoneId ? ' <a class="link-btn" target="_blank" href="' + U('pages/invoice.php?milestone=' + t.milestoneId) + '">Statement</a>' : '') + '</td><td>' + (w ? '—' : D.fmtMoney(t.gross)) + '</td><td>' + (w ? '—' : '−' + D.fmtMoney(t.fee)) + '</td><td style="font-weight:700;color:' + (w ? '#C1432D' : 'var(--teal-dark)') + ';">' + (w ? '−' : '+') + D.fmtMoney(t.net) + '</td></tr>'; }).join('') + '</tbody></table></div>' :
          D.emptyState('$', 'No transactions yet', 'You will see payments here once clients release milestones.')) + '</div>';
        var wb = document.getElementById('wdBtn');
        if (wb) wb.addEventListener('click', function () {
          D.confirm('Withdraw ' + D.fmtMoney(d.available) + '?', 'This records a simulated withdrawal of your full available balance.', function () {
            D.act(wb, function () { return D.api('api/payments/withdraw.php', { method: 'POST', data: {} }); }).then(function (r) { if (r) load(); });
          });
        });
      }).catch(function (e) { D.errorState(root, e.message, load); });
    }
    load();
  };

  /* =============================== DISPUTES =============================== */
  D.views.disputes = function (root) {
    root.innerHTML = '<div class="page-head"><div><h1>Disputes</h1><p class="sub">Problems on a contract that need Docket support.</p></div></div><div id="dList"></div>';
    D.api('api/disputes/list.php').then(function (d) {
      document.getElementById('dList').innerHTML = d.disputes.length ? '<div class="table-wrap"><table class="dtable"><thead><tr><th>#</th><th>Job</th><th>Opened</th><th>Status</th><th></th></tr></thead><tbody>' + d.disputes.map(function (x) {
        return '<tr><td>' + x.id + '</td><td>' + esc(x.jobTitle) + '</td><td>' + D.fmtDate(x.createdAt) + '</td><td>' + D.badges.dispute(x.status) + '</td><td><a class="link-btn" href="' + U('pages/dispute-details.php?id=' + x.id) + '">View</a></td></tr>'; }).join('') + '</tbody></table></div>' :
        D.emptyState('!', 'No disputes', 'Good news — you have no open disputes. If something goes wrong on a contract you can open one from the contract page.');
    }, function (e) { document.getElementById('dList').innerHTML = D.emptyState('⚠', 'Error', e.message); });
  };
  D.views['dispute-details'] = function (root) {
    D.loading(root);
    D.api('api/disputes/get.php', { query: { id: D.param('id') } }).then(function (r) {
      var d = r.dispute;
      root.innerHTML = '<div class="breadcrumb"><a href="' + U('pages/disputes.php') + '">Disputes</a> / #' + d.id + '</div><div class="card"><div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;"><h1 style="font-size:20px;">Dispute #' + d.id + ' — ' + esc(d.jobTitle) + '</h1>' + D.badges.dispute(d.status) + '</div>' +
        '<div class="kv-row"><span>Opened by</span><span>' + esc(d.openedBy.name) + '</span></div><div class="kv-row"><span>Opened</span><span>' + D.fmtDate(d.createdAt) + '</span></div>' +
        '<div class="kv-row"><span>Contract</span><span><a class="link-btn" href="' + U('pages/contract-details.php?id=' + d.contract.id) + '">View contract</a></span></div><div class="divider"></div>' +
        '<h4 style="font-size:14px;margin-bottom:6px;">Reason</h4><p style="white-space:pre-wrap;font-size:14px;color:var(--ink-soft);">' + esc(d.reason) + '</p>' +
        (d.resolution ? '<div class="divider"></div><h4 style="font-size:14px;margin-bottom:6px;">Resolution</h4><p style="white-space:pre-wrap;font-size:14px;">' + esc(d.resolution) + '</p>' : '<div class="alert alert-info" style="margin-top:16px;"><span>ⓘ</span><span>Docket support will review this dispute and reach out to both parties.</span></div>') + '</div>';
    }, function (e) { D.errorState(root, e.message); });
  };
  D.views['dispute-new'] = function (root) {
    var cid = D.param('contract');
    root.innerHTML = '<div class="breadcrumb"><a href="' + U('pages/contract-details.php?id=' + cid) + '">Contract</a> / Open a dispute</div><div class="card" style="max-width:640px;"><h1 style="font-size:20px;">Open a dispute</h1>' +
      '<p class="sub" style="color:var(--ink-soft);font-size:13.5px;margin:6px 0 16px;">Try messaging the other party first. If you cannot agree, describe the problem and our team will review it. Payments on the contract are frozen while a dispute is open.</p>' +
      '<form id="dForm"><div class="field"><label>What went wrong? <span class="req">*</span></label><textarea name="reason" maxlength="3000" style="min-height:150px;"></textarea><div class="err-msg"></div></div><button class="btn btn-coral" type="submit">Submit dispute</button></form></div>';
    var fm = document.getElementById('dForm');
    fm.addEventListener('submit', function (e) {
      e.preventDefault(); D.clearErrors(fm);
      D.act(fm.querySelector('[type=submit]'), function () { return D.api('api/disputes/create.php', { method: 'POST', data: { contractId: cid, reason: fm.elements.reason.value } }).catch(function (err) { D.showErrors(fm, err.errors); throw err; }); })
        .then(function (r) { if (r) setTimeout(function () { location.href = r.redirect; }, 400); });
    });
  };
})();
