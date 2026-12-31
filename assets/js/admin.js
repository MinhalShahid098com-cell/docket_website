/* Docket admin panel behaviour: confirm + POST for every [data-admin] button, plus a few modals. */
(function () {
  'use strict';
  var D = window.Docket, esc = D.esc;

  function run(btn) {
    var extra = {}; try { extra = btn.dataset.extra ? JSON.parse(btn.dataset.extra) : {}; } catch (e) {}
    var data = Object.assign({ id: btn.dataset.id, action: btn.dataset.do }, extra);
    D.act(btn, function () { return D.api(btn.dataset.admin, { method: 'POST', data: data }); }).then(function (r) { if (r) setTimeout(function () { location.reload(); }, 450); });
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-admin]');
    if (btn) {
      if (btn.dataset.confirm) D.confirm('Please confirm', btn.dataset.confirm, function () { run(btn); }, !!btn.dataset.danger); else run(btn);
      return;
    }
    var rep = e.target.closest('[data-report]');
    if (rep) {
      var canAct = rep.dataset.type === 'job' || rep.dataset.type === 'user';
      D.modal('<h3>Resolve report</h3><form class="modal-form" id="repForm" style="margin-top:12px;"><div class="field"><label>Resolution note</label><input name="resolution" maxlength="500" placeholder="What did you do?"></div>' +
        (canAct ? '<label class="checkbox-row"><input type="checkbox" name="takeAction"> ' + (rep.dataset.type === 'job' ? 'Also remove the reported job' : 'Also suspend the reported user') + '</label>' : '') +
        '<div class="gmodal-actions"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button class="btn btn-teal" type="submit">Resolve</button></div></form>');
      var f = document.getElementById('repForm');
      f.addEventListener('submit', function (ev) {
        ev.preventDefault();
        D.act(f.querySelector('[type=submit]'), function () { return D.api('api/admin/report.php', { method: 'POST', data: { id: rep.dataset.report, action: 'resolve', resolution: f.resolution.value, takeAction: f.takeAction ? f.takeAction.checked : false } }); }).then(function (r) { if (r) location.reload(); });
      });
      return;
    }
    var dis = e.target.closest('[data-dispute]');
    if (dis) {
      D.modal('<h3>Resolve dispute #' + esc(dis.dataset.dispute) + '</h3><form class="modal-form" id="disForm" style="margin-top:12px;"><div class="field"><label>Outcome</label><select name="outcome"><option value="resume">Resume the contract</option><option value="cancel">Cancel contract &amp; refund unreleased escrow</option></select></div>' +
        '<div class="field"><label>Resolution note (visible to both parties)</label><textarea name="resolution" maxlength="2000"></textarea><div class="err-msg"></div></div>' +
        '<div class="gmodal-actions"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button class="btn btn-teal" type="submit">Resolve dispute</button></div></form>');
      var df = document.getElementById('disForm');
      df.addEventListener('submit', function (ev) {
        ev.preventDefault(); D.clearErrors(df);
        D.act(df.querySelector('[type=submit]'), function () { return D.api('api/admin/dispute.php', { method: 'POST', data: { id: dis.dataset.dispute, action: 'resolve', outcome: df.elements.outcome.value, resolution: df.elements.resolution.value } }).catch(function (err) { D.showErrors(df, err.errors); throw err; }); }).then(function (r) { if (r) location.reload(); });
      });
      return;
    }
    var ce = e.target.closest('[data-cat-edit]');
    if (ce) {
      var id = ce.dataset.catEdit, accents = [['var(--teal)', 'Teal'], ['var(--gold-dark)', 'Gold'], ['var(--coral)', 'Coral'], ['var(--blue)', 'Blue'], ['var(--violet)', 'Violet'], ['var(--teal-dark)', 'Deep teal']];
      D.modal('<h3>' + (id === '0' ? 'Add category' : 'Edit category') + '</h3><form class="modal-form" id="catForm" style="margin-top:12px;"><div class="field"><label>Name</label><input name="name" maxlength="100" value="' + esc(ce.dataset.name || '') + '"><div class="err-msg"></div></div>' +
        '<div class="field"><label>Accent colour</label><select name="accent">' + accents.map(function (a) { return '<option value="' + a[0] + '"' + (ce.dataset.accent === a[0] ? ' selected' : '') + '>' + a[1] + '</option>'; }).join('') + '</select></div>' +
        '<div class="gmodal-actions"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button class="btn btn-primary" type="submit">Save</button></div></form>');
      var cf = document.getElementById('catForm');
      cf.addEventListener('submit', function (ev) {
        ev.preventDefault(); D.clearErrors(cf);
        D.act(cf.querySelector('[type=submit]'), function () { return D.api('api/admin/category.php', { method: 'POST', data: { action: 'save', id: id === '0' ? 0 : id, name: cf.elements.name.value, accent: cf.elements.accent.value, sortOrder: ce.dataset.sort || 0 } }).catch(function (err) { D.showErrors(cf, err.errors); throw err; }); }).then(function (r) { if (r) location.reload(); });
      });
    }
  });
  /* ---- skill test editor ---- */
  function testModal(t) {
    var qs = (t && t.questions && t.questions.length ? t.questions : [{ question: '', options: ['', '', '', ''], correct: 0 }]).map(function (q) { return { question: q.question, options: q.options.slice(), correct: q.correct }; });
    function draw() {
      D.modal('<h3>' + (t ? 'Edit test' : 'Add skill test') + '</h3><form class="modal-form" id="testForm" style="margin-top:12px;max-height:70vh;overflow:auto;padding-right:6px;">' +
        '<div class="field"><label>Title</label><input name="title" maxlength="120" value="' + esc(t ? t.title : '') + '"><div class="err-msg"></div></div>' +
        '<div class="form-grid cols-2"><div class="field"><label>Skill it verifies</label><input name="skill" maxlength="60" value="' + esc(t ? (t.skill || '') : '') + '"></div><div class="field"><label>Description</label><input name="description" maxlength="255" value="' + esc(t ? (t.description || '') : '') + '"></div></div>' +
        '<div class="form-grid cols-3"><div class="field"><label>Pass mark %</label><input name="passPercent" type="number" min="30" max="100" value="' + (t ? t.passPercent : 70) + '"></div><div class="field"><label>Time (minutes)</label><input name="timeLimit" type="number" min="1" max="180" value="' + (t ? t.timeLimit : 15) + '"></div><div class="field"><label>Retake after (days)</label><input name="cooldownDays" type="number" min="0" max="90" value="' + (t ? t.cooldownDays : 7) + '"></div></div>' +
        '<div class="err-msg" id="tqErr" style="display:block;"></div>' +
        qs.map(function (q, i) {
          return '<div class="card" style="margin:10px 0;padding:12px;"><div class="field"><label>Question ' + (i + 1) + '</label><textarea data-q="' + i + '" maxlength="500" style="min-height:60px;">' + esc(q.question) + '</textarea></div>' +
            q.options.map(function (o, j) { return '<div style="display:flex;gap:8px;align-items:center;margin-bottom:6px;"><input type="radio" name="correct' + i + '" value="' + j + '" ' + (q.correct === j ? 'checked' : '') + ' title="Correct answer"><input type="text" data-o="' + i + ':' + j + '" maxlength="200" value="' + esc(o) + '" placeholder="Option ' + (j + 1) + '" style="flex:1;"></div>'; }).join('') +
            (qs.length > 1 ? '<button type="button" class="link-btn" data-rmq="' + i + '">Remove question</button>' : '') + '</div>'; }).join('') +
        '<button type="button" class="btn btn-sm btn-outline" id="addQ">+ Add question</button>' +
        '<div class="gmodal-actions" style="position:sticky;bottom:0;background:var(--paper-card);padding-top:10px;"><button type="button" class="btn btn-ghost" data-action="close-modal">Cancel</button><button class="btn btn-primary" type="submit">Save test</button></div></form>');
      var f = document.getElementById('testForm');
      function sync() {
        f.querySelectorAll('[data-q]').forEach(function (el) { qs[el.dataset.q].question = el.value; });
        f.querySelectorAll('[data-o]').forEach(function (el) { var p = el.dataset.o.split(':'); qs[p[0]].options[p[1]] = el.value; });
        qs.forEach(function (q, i) { var r = f.querySelector('input[name="correct' + i + '"]:checked'); if (r) q.correct = parseInt(r.value, 10); });
      }
      f.querySelector('#addQ').addEventListener('click', function () { sync(); qs.push({ question: '', options: ['', '', '', ''], correct: 0 }); var keep = { title: f.elements.title.value }; draw(); });
      f.querySelectorAll('[data-rmq]').forEach(function (b) { b.addEventListener('click', function () { sync(); qs.splice(parseInt(b.dataset.rmq, 10), 1); draw(); }); });
      f.addEventListener('submit', function (e) {
        e.preventDefault(); sync(); D.clearErrors(f);
        var data = { action: 'save', id: t ? t.id : 0, title: f.elements.title.value, skill: f.elements.skill.value, description: f.elements.description.value, passPercent: f.elements.passPercent.value, timeLimit: f.elements.timeLimit.value, cooldownDays: f.elements.cooldownDays.value, questions: qs };
        D.act(f.querySelector('[type=submit]'), function () { return D.api('api/admin/test.php', { method: 'POST', data: data }).catch(function (err) { D.showErrors(f, err.errors); if (err.errors && err.errors.questions) document.getElementById('tqErr').textContent = err.errors.questions; throw err; }); }).then(function (r) { if (r) location.reload(); });
      });
    }
    draw();
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-test-edit]'); if (!b) return;
    var id = b.dataset.testEdit;
    if (id === '0') { testModal(null); return; }
    D.api('api/admin/test-get.php', { query: { id: id } }).then(function (d) { testModal(d.test); }, function (err) { D.toast(err.message, 'error'); });
  });
  var sf = document.getElementById('settingsForm');
  if (sf) sf.addEventListener('submit', function (e) {
    e.preventDefault(); D.clearErrors(sf);
    var data = { site_name: sf.elements.site_name.value, support_email: sf.elements.support_email.value, maintenance_notice: sf.elements.maintenance_notice.value, referral_bonus: sf.elements.referral_bonus.value, allow_registration: sf.elements.allow_registration.checked, require_job_approval: sf.elements.require_job_approval.checked };
    D.act(sf.querySelector('[type=submit]'), function () { return D.api('api/admin/settings.php', { method: 'POST', data: data }).catch(function (err) { D.showErrors(sf, err.errors); throw err; }); });
  });
})();
