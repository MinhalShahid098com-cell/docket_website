import json, urllib.request, urllib.parse, http.cookiejar, uuid, sys, re, io, time
import os
BASE = os.environ.get('DOCKET_TEST_URL', 'http://127.0.0.1:8080')
MAIL_LOG = os.environ.get('DOCKET_MAIL_LOG') or os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'uploads', 'mail.log')
# Needs the `mysql` CLI on PATH (root, no password) to inspect the DB; run on a freshly imported schema+seed.
passed = failed = 0
def check(name, cond, extra=''):
    global passed, failed
    if cond: passed += 1; print(f'  PASS  {name}')
    else: failed += 1; print(f'  FAIL  {name}  {extra}')

class S:
    def __init__(self):
        self.cj = http.cookiejar.CookieJar()
        self.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.cj), NoRedirect())
        self.csrf = ''
        self.get('api/auth/me.php')
    def raw(self, req):
        try:
            r = self.op.open(req); return r.status, r.read()
        except urllib.error.HTTPError as e: return e.code, e.read()
    def get(self, path, **q):
        url = f'{BASE}/{path}' + ('?' + urllib.parse.urlencode(q) if q else '')
        code, body = self.raw(urllib.request.Request(url, headers={'Accept': 'application/json'}))
        try: j = json.loads(body)
        except Exception: return code, {'raw': body[:300]}
        if j.get('data') and isinstance(j['data'], dict) and j['data'].get('csrf'): self.csrf = j['data']['csrf']
        return code, j
    def post(self, path, data=None, files=None, csrf=True, raw_body=None):
        headers = {'Accept': 'application/json'}
        if csrf: headers['X-CSRF-Token'] = self.csrf
        if files is not None:
            b = '----t' + uuid.uuid4().hex; buf = io.BytesIO()
            for k, v in (data or {}).items():
                for item in (v if isinstance(v, list) else [v]):
                    buf.write(f'--{b}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{item}\r\n'.encode())
            for k, (fn, content, ct) in files:
                buf.write(f'--{b}\r\nContent-Disposition: form-data; name="{k}"; filename="{fn}"\r\nContent-Type: {ct}\r\n\r\n'.encode()); buf.write(content); buf.write(b'\r\n')
            buf.write(f'--{b}--\r\n'.encode()); body = buf.getvalue(); headers['Content-Type'] = 'multipart/form-data; boundary=' + b
        else:
            body = raw_body if raw_body is not None else json.dumps(data or {}).encode(); headers['Content-Type'] = 'application/json'
        code, resp = self.raw(urllib.request.Request(f'{BASE}/{path}', data=body, headers=headers, method='POST'))
        try: j = json.loads(resp)
        except Exception: return code, {'raw': resp[:400]}
        if j.get('data') and isinstance(j['data'], dict) and j['data'].get('csrf'): self.csrf = j['data']['csrf']
        return code, j
    def page(self, path):
        return self.raw(urllib.request.Request(f'{BASE}/{path}'))

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None

def login(email, pw='demo1234'):
    s = S(); c, j = s.post('api/auth/login.php', {'email': email, 'password': pw, 'remember': True}); assert j.get('success'), (email, j); return s

print('\n== AUTH ==')
g = S()
code, j = g.post('api/auth/register.php', {'name': 'Zed', 'email': 'bad', 'password': 'x', 'password2': 'y', 'role': 'hacker'})
check('register validation rejects bad input', code == 422 and set(j['data']['errors']) >= {'email', 'password', 'role'}, j)
em = f'newc_{uuid.uuid4().hex[:6]}@example.com'
code, j = g.post('api/auth/register.php', {'name': 'New Client', 'email': em, 'password': 'secret123', 'password2': 'secret123', 'role': 'client', 'terms': True})
check('client registration works', code == 200 and j['success'], j)
check('registration redirects to onboarding', 'onboarding' in j['data'].get('redirect', ''))
code, j = g.post('api/auth/register.php', {'name': 'Dup', 'email': em, 'password': 'secret123', 'password2': 'secret123', 'role': 'client', 'terms': True})
check('duplicate email blocked', code in (400, 422), (code, j))
hash_ = __import__('subprocess').check_output(['mysql', '-uroot', 'docket', '-N', '-e', f"SELECT password_hash FROM users WHERE email='{em}'"]).decode().strip()
check('password stored as bcrypt/argon hash (not plaintext)', hash_.startswith('$2y$') or hash_.startswith('$argon'), hash_[:10])
c, j = g.get('api/auth/me.php'); check('session established after register', j['data']['user'] and j['data']['user']['email'] == em)
c, j = g.post('api/auth/logout.php'); check('logout works', j['success'])
c, j = g.get('api/auth/me.php'); check('session cleared after logout', j['data']['user'] is None)
x = S(); c, j = x.post('api/auth/login.php', {'email': 'client@docket.app', 'password': 'nope'}); check('wrong password rejected (401)', c == 401)
c, j = x.post('api/auth/login.php', {'email': 'client@docket.app', 'password': 'demo1234'}, csrf=False); check('login without CSRF token rejected (419)', c == 419, (c, j))
for i in range(6): x.post('api/auth/login.php', {'email': 'ratelimit@example.com', 'password': 'bad'})
c, j = x.post('api/auth/login.php', {'email': 'ratelimit@example.com', 'password': 'bad'}); check('login rate limiting kicks in (429)', c == 429, (c, j))
x2 = S(); sid_before = [c.value for c in x2.cj if c.name == 'docket_sid']
c, j = x2.post('api/auth/login.php', {'email': 'client@docket.app', 'password': 'demo1234'}); sid_after = [c.value for c in x2.cj if c.name == 'docket_sid']
check('session id regenerated on login (fixation)', sid_before != sid_after and sid_after)

print('\n== ROLE PROTECTION ==')
anon = S()
check('guest redirected from dashboard (302)', anon.page('pages/dashboard.php')[0] == 302)
check('guest API call returns 401', anon.get('api/jobs/list.php')[0] == 401)
fr = login('freelancer@docket.app'); cl = login('client@docket.app'); ad = login('admin@docket.app', 'admin123')
check('freelancer blocked from admin page (302)', fr.page('admin/index.php')[0] == 302)
check('client blocked from admin API (403)', cl.post('api/admin/user.php', {'id': 4, 'action': 'suspend'})[0] == 403)
check('freelancer cannot post a job (403)', fr.post('api/jobs/create.php', {'title': 'hack'})[0] == 403)
check('client cannot apply to a job (403)', cl.post('api/applications/apply.php', {'jobId': 2})[0] == 403)
check('admin can open admin dashboard (200)', ad.page('admin/index.php')[0] == 200)
check('client can open dashboard (200)', cl.page('pages/dashboard.php')[0] == 200)

print('\n== DASHBOARDS (DB-driven) ==')
c, j = cl.get('api/misc/dashboard.php'); st = j['data']['stats']
check('client dashboard stats from MySQL', c == 200 and st['activeContracts'] == 1 and st['completedProjects'] == 0 and st['totalSpent'] == 400.0 and st['inEscrow'] == 700.0 and st['awaitingReview'] == 1, st)
c, j = fr.get('api/misc/dashboard.php'); st = j['data']['stats']
check('freelancer dashboard stats from MySQL', c == 200 and st['activeContracts'] == 1 and st['totalEarnings'] == 400.0 and st['pending'] == 700.0 and st['available'] == 340.0, st)

print('\n== JOBS ==')
c, j = fr.get('api/jobs/list.php'); total = j['data']['total']
check('job listing loads from DB with pagination info', c == 200 and total >= 8 and j['data']['pages'] >= 1, j['data'].get('total'))
c, j = fr.get('api/jobs/list.php', perPage=3, page=2); check('pagination works', len(j['data']['jobs']) == 3 and j['data']['page'] == 2)
c, j = fr.get('api/jobs/list.php', q='Shopify'); check('search works', j['data']['total'] == 1 and 'Shopify' in j['data']['jobs'][0]['title'])
c, j = fr.get('api/jobs/list.php', category=2); check('category filter works', j['data']['total'] >= 2 and all(x['categoryId'] == 2 for x in j['data']['jobs']))
c, j = fr.get('api/jobs/list.php', skill='Figma'); check('skill filter works', j['data']['total'] >= 2)
c, j = fr.get('api/jobs/list.php', budgetType='hourly'); check('job type filter works', all(x['budgetType'] == 'hourly' for x in j['data']['jobs']) and j['data']['total'] >= 1)
c, j = fr.get('api/jobs/list.php', minBudget=1500, maxBudget=3000); check('budget filter works', j['data']['total'] >= 1 and all(x['budget'] >= 1500 for x in j['data']['jobs']))
c, j = fr.get('api/jobs/list.php', sort='budget-high'); b = [x['budget'] for x in j['data']['jobs']]; check('sorting works', b == sorted(b, reverse=True))
c, j = fr.get('api/jobs/list.php', q="'; DROP TABLE users;--"); check('SQL injection in search is harmless', c == 200 and j['data']['total'] == 0)
check('users table intact after injection attempt', int(__import__('subprocess').check_output(['mysql','-uroot','docket','-N','-e','SELECT COUNT(*) FROM users']).decode()) >= 8)
c, j = cl.post('api/jobs/create.php', {'title': 'ab'}); check('job validation server-side', c == 422 and 'title' in j['data']['errors'] and 'categoryId' in j['data']['errors'])
c, j = cl.post('api/jobs/create.php', {'title': '<script>alert(1)</script> Build a landing page', 'description': 'We need a landing page built with PHP and a clean modern design please.', 'categoryId': 1, 'budgetType': 'fixed', 'budgetMin': 500, 'budgetMax': 900, 'durationEstimate': '1 to 2 weeks', 'experienceLevel': 'Intermediate', 'skills': ['PHP', 'MySQL', 'BrandNewSkill']})
check('client creates job', c == 200 and j['success'], j); jid = j['data']['id']
c, j = cl.get('api/jobs/get.php', id=jid); check('job details load', j['data']['job']['title'].startswith('<script>') and 'BrandNewSkill' in j['data']['job']['skills'])
c, j = cl.post('api/jobs/update.php', {'id': jid, 'title': 'Build a landing page v2', 'description': 'Updated description for the landing page job, still long enough.', 'categoryId': 1, 'budgetType': 'fixed', 'budgetMin': 600, 'budgetMax': 1000, 'skills': ['PHP']})
check('client edits job', c == 200, j)
other = login('marcus@brightloop.io'); check("other client can't edit someone else's job", other.post('api/jobs/update.php', {'id': jid, 'title': 'x'*10})[0] == 404)
c, j = cl.post('api/jobs/status.php', {'id': jid, 'action': 'close'}); check('client closes job', c == 200 and j['data']['status'] == 'closed')
c, j = fr.get('api/jobs/list.php', q='landing page v2'); check('closed job hidden from marketplace', j['data']['total'] == 0)
c, j = cl.post('api/jobs/status.php', {'id': jid, 'action': 'reopen'}); check('client reopens job', c == 200 and j['data']['status'] == 'open')
c, j = cl.post('api/jobs/create.php', {'title': 'Draft job only title', 'status': 'draft'}); check('draft saves with title only', c == 200 and j['data']['status'] == 'draft')
did = j['data']['id']; c, j = fr.get('api/jobs/get.php', id=did); check("freelancer can't see draft", c == 404)
c, j = cl.post('api/jobs/delete.php', {'id': did}); check('client deletes draft job', c == 200)
# job attachment upload
c, j = cl.post('api/jobs/update.php', {'id': jid, 'title': 'Build a landing page v2', 'description': 'Updated description for the landing page job, still long enough.', 'categoryId': 1, 'budgetType': 'fixed', 'budgetMin': 600, 'budgetMax': 1000}, files=[('attachments[]', ('brief.pdf', b'%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF', 'application/pdf'))])
c, j = cl.get('api/jobs/get.php', id=jid); atts = j['data']['job']['attachments']; check('job attachment uploaded', len(atts) == 1 and atts[0]['name'] == 'brief.pdf', j['data']['job'].get('attachments'))
if atts:
    code, body = fr.page(atts[0]['url'].lstrip('/')); check('attachment downloadable by freelancer on open job', code == 200 and body.startswith(b'%PDF'))
    code, body = anon.page(atts[0]['url'].lstrip('/')); check('attachment NOT downloadable by guests', code == 401)
c, j = cl.post('api/jobs/update.php', {'id': jid, 'title': 'Build a landing page v2', 'description': 'Updated description for the landing page job, still long enough.', 'categoryId': 1, 'budgetType': 'fixed', 'budgetMin': 600, 'budgetMax': 1000}, files=[('attachments[]', ('evil.php', b'<?php echo 1;', 'application/x-php'))])
check('upload of .php rejected', c in (200,) and 'not allowed' in j['message'].lower() or c == 422, j)
c, j = cl.post('api/jobs/update.php', {'id': jid, 'title': 'Build a landing page v2', 'description': 'Updated description for the landing page job, still long enough.', 'categoryId': 1, 'budgetType': 'fixed', 'budgetMin': 600, 'budgetMax': 1000}, files=[('attachments[]', ('fake.pdf', b'<?php echo 1; ?>', 'application/pdf'))])
check('disguised PHP as .pdf rejected (MIME sniffing)', 'does not match' in j['message'].lower(), j)

print('\n== SAVE / APPLY ==')
c, j = fr.post('api/jobs/save.php', {'id': jid}); check('freelancer saves job', c == 200 and j['data']['saved'] is True)
c, j = fr.get('api/jobs/list.php', saved=1); check('saved jobs list', any(x['id'] == jid for x in j['data']['jobs']))
c, j = fr.post('api/jobs/save.php', {'id': jid}); check('unsave toggles', j['data']['saved'] is False)
c, j = fr.post('api/applications/apply.php', {'jobId': jid, 'coverLetter': 'short', 'price': 0, 'deliveryTime': ''}); check('application validation', c == 422 and {'coverLetter', 'price', 'deliveryTime'} <= set(j['data']['errors']))
good = {'jobId': jid, 'coverLetter': 'I can deliver this landing page quickly with clean semantic markup and a PHP backend.', 'price': 900, 'deliveryTime': '2 weeks', 'milestones': [{'title': 'Design', 'amount': 300}, {'title': 'Build', 'amount': 600}]}
c, j = fr.post('api/applications/apply.php', dict(good, price=800)); check('milestone sum must equal price', c == 422 and 'milestones' in j['data']['errors'])
c, j = fr.post('api/applications/apply.php', good); check('freelancer applies', c == 200 and j['success'], j); aid = j['data']['id']
c, j = fr.post('api/applications/apply.php', good); check('duplicate application blocked (409)', c == 409)
c, j = cl.get('api/applications/list.php', jobId=jid); check('client sees application', len(j['data']['applications']) == 1 and len(j['data']['applications'][0]['milestones']) == 2)
c, j = cl.get('api/notifications/list.php'); check('client notified of new application', any('applied' in n['body'] for n in j['data']['notifications']))
check("other client can't view applications of this job", other.get('api/applications/list.php', jobId=jid)[0] == 404)
c, j = cl.post('api/applications/status.php', {'id': aid, 'status': 'shortlisted'}); check('client shortlists', c == 200)
c, j = fr.get('api/notifications/list.php'); check('freelancer notified of shortlist', any('shortlisted' in n['body'] for n in j['data']['notifications']))
c, j = fr.post('api/applications/withdraw.php', {'id': aid}); check('freelancer withdraws', c == 200)
c, j = fr.post('api/applications/apply.php', good); check('freelancer can re-apply after withdrawing', c == 200, j)
c, j = cl.post('api/applications/status.php', {'id': aid, 'status': 'rejected'}); check('client rejects', c == 200)
c, j = fr.get('api/notifications/list.php'); check('freelancer notified of rejection', any('not selected' in n['body'] for n in j['data']['notifications']))
c, j = cl.post('api/applications/status.php', {'id': aid, 'status': 'pending'}); check('client restores to pending', c == 200)

print('\n== HIRE → CONTRACT → MILESTONES → PAYMENT ==')
c, j = other.post('api/applications/hire.php', {'id': aid}); check("other client can't hire on someone else's job", c == 404)
c, j = cl.post('api/applications/hire.php', {'id': aid, 'deliverables': 'Landing page\nSource code'}); check('client hires freelancer → contract', c == 200 and j['data']['contractId'], j); cid = j['data']['contractId']
c, j = cl.get('api/contracts/get.php', id=cid); k = j['data']['contract']
check('contract has proposal milestones + total', len(k['milestones']) == 2 and k['totalAmount'] == 900.0 and k['status'] == 'active', k)
check('job moved to in_progress', cl.get('api/jobs/get.php', id=jid)[1]['data']['job']['status'] == 'in_progress')
c, j = fr.get('api/notifications/list.php'); check('freelancer notified: hired + contract created', sum(1 for n in j['data']['notifications'] if 'hired you' in n['body'] or 'contract was created' in n['body']) >= 2)
m1, m2 = k['milestones'][0]['id'], k['milestones'][1]['id']
c, j = fr.post('api/milestones/submit.php', {'id': m1, 'note': 'Here is my work'}); check('cannot submit unfunded milestone', c == 409)
check('freelancer cannot fund milestone (403)', fr.post('api/milestones/fund.php', {'id': m1})[0] == 403)
c, j = cl.post('api/milestones/fund.php', {'id': m1}); check('client funds milestone', c == 200 and j['data']['status'] == 'funded')
c, j = fr.post('api/milestones/start.php', {'id': m1}); check('freelancer starts milestone', c == 200)
c, j = fr.post('api/milestones/submit.php', {'id': m1, 'note': 'x'}); check('submit note validation', c == 422)
c, j = fr.post('api/milestones/submit.php', {'id': m1, 'note': 'Design delivered, see attached file.'}, files=[('file', ('design.pdf', b'%PDF-1.4\n%%EOF', 'application/pdf'))]); check('freelancer submits work with file', c == 200 and j['data']['status'] == 'submitted', j)
c, j = cl.get('api/contracts/get.php', id=cid); sub = j['data']['contract']['milestones'][0]; check('submission file linked', sub['submissionFile'] and sub['submissionFile']['name'] == 'design.pdf')
code, body = cl.page(sub['submissionFile']['url'].lstrip('/')); check('client can download deliverable', code == 200 and body.startswith(b'%PDF'))
code, body = other.page(sub['submissionFile']['url'].lstrip('/')); check('unrelated user cannot download deliverable (403)', code == 403)
c, j = cl.get('api/notifications/list.php'); check('client notified: milestone submitted', any('submitted work' in n['body'] for n in j['data']['notifications']))
c, j = cl.post('api/milestones/revision.php', {'id': m1, 'reason': 'Please adjust the header spacing.'}); check('client requests revision', c == 200)
c, j = fr.get('api/notifications/list.php'); check('freelancer notified: revision requested', any('revision' in n['body'].lower() for n in j['data']['notifications']))
c, j = fr.post('api/milestones/submit.php', {'id': m1, 'note': 'Adjusted spacing as requested.'}); check('freelancer resubmits after revision', c == 200)
c, j = cl.post('api/milestones/release.php', {'id': m1}); check('cannot release before approval', c == 409)
c, j = cl.post('api/milestones/approve.php', {'id': m1}); check('client approves milestone', c == 200)
c, j = cl.post('api/milestones/release.php', {'id': m1}); check('client releases payment', c == 200 and j['data']['status'] == 'released', j)
check('sliding fee spans tiers: $400 already billed + $300 → ($100@15% + $200@10% = $35) → $265 net', abs(j['data']['net'] - 265.0) < 0.01, j['data'])
c, j = cl.post('api/milestones/release.php', {'id': m1}); check('double release blocked (409)', c == 409)
c, j = fr.get('api/payments/summary.php'); check('freelancer wallet updated (340 + 265 available)', abs(j['data']['available'] - 605.0) < 0.01, j['data'])
c, j = cl.post('api/milestones/create.php', {'contractId': cid, 'title': 'Extra revision round', 'amount': 100, 'dueDate': '2030-01-01'}); check('client adds new milestone', c == 200); m3 = j['data']['id']
c, j = cl.post('api/milestones/update.php', {'id': m3, 'delete': True}); check('client removes unfunded milestone', c == 200)
c, j = cl.post('api/milestones/fund.php', {'id': m2}); c, j = fr.post('api/milestones/submit.php', {'id': m2, 'note': 'Build complete and deployed.'}); c, j = cl.post('api/milestones/approve.php', {'id': m2}); c, j = cl.post('api/milestones/release.php', {'id': m2})
check('last milestone release completes contract', j['data'].get('contractCompleted') is True, j)
c, j = cl.get('api/contracts/get.php', id=cid); check('contract status completed + review allowed', j['data']['contract']['status'] == 'completed' and j['data']['contract']['canReview'])
c, j = cl.get('api/jobs/get.php', id=jid); check('job moved to completed', j['data']['job']['status'] == 'completed')
c, j = cl.post('api/reviews/create.php', {'contractId': cid, 'ratings': {'communication': 5, 'quality': 4, 'timeliness': 5, 'professionalism': 5}, 'comment': 'Great work!'}); check('client leaves review', c == 200 and abs(j['data']['rating'] - 4.75) < 0.01, j)
c, j = cl.post('api/reviews/create.php', {'contractId': cid, 'ratings': {'communication': 5, 'quality': 4, 'timeliness': 5, 'professionalism': 5}}); check('duplicate review blocked (409)', c == 409)
c, j = fr.post('api/reviews/create.php', {'contractId': cid, 'ratings': {'communication': 4, 'quality': 4, 'timeliness': 4, 'professionalism': 4}}); check('freelancer reviews client too', c == 200)
check('review on someone else\'s contract blocked', other.post('api/reviews/create.php', {'contractId': cid, 'ratings': {'communication': 5, 'quality': 5, 'timeliness': 5, 'professionalism': 5}})[0] == 404)
c, j = fr.get('api/users/profile.php', id=4); check('profile rating computed dynamically', j['data']['profile']['reviewCount'] >= 1 and j['data']['profile']['rating'] > 0)
c, j = fr.post('api/payments/withdraw.php', {'amount': 999999}); check('cannot withdraw more than balance', c == 422)
c, j = fr.post('api/payments/withdraw.php', {}); check('freelancer withdraws balance', c == 200, j)
c, j = fr.post('api/payments/withdraw.php', {}); check('second withdrawal has nothing left (409)', c == 409)

print('\n== CONTRACT LIFECYCLE / DISPUTES ==')
c, j = cl.get('api/contracts/get.php', id=1); check('seed contract visible to party', c == 200)
check("non-party can't read contract (404)", other.get('api/contracts/get.php', id=1)[0] == 404)
c, j = cl.post('api/contracts/status.php', {'id': 1, 'action': 'pause'}); check('client pauses contract', c == 200)
c, j = cl.post('api/milestones/fund.php', {'id': 3}); check('paused contract blocks funding', c == 409)
c, j = cl.post('api/contracts/status.php', {'id': 1, 'action': 'resume'}); check('client resumes contract', c == 200)
c, j = fr.post('api/disputes/create.php', {'contractId': 1, 'reason': 'short'}); check('dispute reason validated', c == 422)
c, j = fr.post('api/disputes/create.php', {'contractId': 1, 'reason': 'The client has not responded to my submission for over a week.'}); check('freelancer opens dispute', c == 200); did = j['data']['id']
c, j = cl.post('api/milestones/approve.php', {'id': 2}); check('disputed contract freezes milestone actions', c == 409)
c, j = ad.post('api/admin/dispute.php', {'id': did, 'action': 'status', 'value': 'under_review'}); check('admin marks dispute under review', c == 200)
c, j = ad.post('api/admin/dispute.php', {'id': did, 'action': 'resolve', 'resolution': 'Contract resumes; client to review within 48h.', 'outcome': 'resume'}); check('admin resolves dispute (resume)', c == 200)
c, j = cl.get('api/contracts/get.php', id=1); check('contract active again after resolution', j['data']['contract']['status'] == 'active')

print('\n== MESSAGING ==')
c, j = cl.get('api/messages/conversations.php', **{'with': 5}); check('client opens conversation with freelancer', c == 200 and j['data']['activeId']); conv = j['data']['activeId']
check('client cannot message another client', cl.get('api/messages/conversations.php', **{'with': 3})[0] == 422)
c, j = cl.post('api/messages/send.php', {'conversationId': conv, 'body': 'Hi Tariq — <b>quick</b> question about your availability.'}); check('send message', c == 200 and j['data']['message']['id'])
c, j = cl.post('api/messages/send.php', {'conversationId': conv, 'body': '   '}); check('empty message rejected', c == 422)
tq = login('tariq@example.com')
c, j = tq.get('api/messages/unread.php'); check('recipient unread count > 0', j['data']['messages'] >= 1 and j['data']['notifications'] >= 1)
c, j = tq.get('api/messages/conversations.php'); check('recipient sees conversation with unread badge', any(x['id'] == conv and x['unread'] == 1 for x in j['data']['conversations']))
c, j = tq.get('api/messages/list.php', conversationId=conv); check('recipient reads message', len(j['data']['messages']) == 1 and j['data']['messages'][0]['mine'] is False)
c, j = tq.get('api/messages/unread.php'); check('unread cleared after reading', j['data']['messages'] == 0)
c, j = cl.get('api/messages/list.php', conversationId=conv); check('sender sees read receipt', j['data']['messages'][0]['read'] is True)
c, j = tq.post('api/messages/send.php', {'conversationId': conv, 'body': 'Reply!'}); c, j = cl.get('api/messages/list.php', conversationId=conv, after=1); check('polling with ?after returns only new messages', all(m['id'] > 1 for m in j['data']['messages']) and len(j['data']['messages']) >= 1)
check("outsider can't read conversation (404)", other.get('api/messages/list.php', conversationId=conv)[0] == 404)
check("outsider can't post into conversation (404)", other.post('api/messages/send.php', {'conversationId': conv, 'body': 'hi'})[0] == 404)

print('\n== NOTIFICATIONS ==')
c, j = tq.get('api/notifications/list.php', unread=1); n0 = j['data']['unread']; nid = j['data']['notifications'][0]['id']
c, j = tq.post('api/notifications/read.php', {'id': nid}); check('mark one notification read', j['data']['unread'] == n0 - 1)
c, j = tq.post('api/notifications/read.php', {'all': True}); check('mark all read → unread = 0', j['data']['unread'] == 0)
cl.post('api/messages/send.php', {'conversationId': conv, 'body': 'one more'}); c, j = tq.get('api/notifications/list.php', unread=1); nn = j['data']['notifications'][0]['id']; before = j['data']['unread']
fr.post('api/notifications/read.php', {'id': nn}); c, j = tq.get('api/notifications/list.php', unread=1); check("another user can't mark my notification read", j['data']['unread'] == before and before >= 1, (before, j['data']['unread']))

print('\n== PROFILE / PORTFOLIO / AVATAR ==')
c, j = fr.post('api/profile/update.php', {'name': 'Rehan Kanwal', 'title': 'Senior Product Designer', 'bio': 'Updated bio text.', 'hourlyRate': 3, 'skills': ['Figma']}); check('hourly rate validated', c == 422)
c, j = fr.post('api/profile/update.php', {'name': 'Rehan Kanwal', 'title': 'Senior Product Designer', 'bio': 'Updated bio text for testing.', 'hourlyRate': 55, 'experienceLevel': 'Expert', 'location': 'Lahore', 'skills': ['Figma', 'UI Design', 'Prototyping', 'Zeplin'], 'languages': ['English'], 'education': [{'school': 'NCA', 'degree': 'BDes', 'year': '2016'}]})
check('freelancer updates profile + skills', c == 200 and 'Zeplin' in j['data']['profile']['skills'] and j['data']['profile']['hourlyRate'] == 55, j)
png = bytes.fromhex('89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c4890000000d4944415478da63fcffff3f0300090301ff4a1d1d760000000049454e44ae426082')
c, j = fr.post('api/profile/avatar.php', {}, files=[('avatar', ('me.png', png, 'image/png'))]); check('avatar upload (real PNG)', c == 200 and j['data']['avatar'], j)
code, body = anon.page(j['data']['avatar'].replace(BASE, '').lstrip('/')); check('avatar publicly viewable', code == 200 and body[:4] == b'\x89PNG')
check('avatar filename is random, not user-supplied', 'me.png' not in j['data']['avatar'])
c, j2 = fr.post('api/profile/avatar.php', {}, files=[('avatar', ('x.png', b'GIF89a not really', 'image/png'))]); check('fake image rejected', c == 422, j2)
c, j2 = fr.post('api/profile/avatar.php', {}, files=[('avatar', ('x.svg', b'<svg onload=alert(1)>', 'image/svg+xml'))]); check('SVG upload rejected (XSS vector)', c == 422)
c, j = fr.post('api/profile/portfolio-save.php', {'title': 'My project', 'description': 'Great project', 'projectUrl': 'example.com/demo'}, files=[('image', ('shot.png', png, 'image/png'))]); check('portfolio item added with image', c == 200 and j['data']['portfolio'][0]['image'], j)
pid = j['data']['portfolio'][0]['id']
c, j = fr.post('api/profile/portfolio-save.php', {'id': pid, 'title': 'My project (edited)', 'projectUrl': 'javascript:alert(1)'}); check('portfolio rejects javascript: URL', c == 422)
c, j = fr.post('api/profile/portfolio-save.php', {'id': pid, 'title': 'My project (edited)'}); check('portfolio item edited', c == 200 and j['data']['portfolio'][0]['title'].endswith('(edited)'))
c, j = cl.post('api/profile/portfolio-delete.php', {'id': pid}); check('client cannot touch portfolio (403)', c == 403)
c, j = fr.post('api/profile/portfolio-delete.php', {'id': pid}); check('portfolio item deleted', c == 200 and not any(x['id'] == pid for x in j['data']['portfolio']))
c, j = cl.get('api/users/freelancers.php', q='design'); check('freelancer directory search', j['data']['total'] >= 1)
c, j = cl.get('api/users/freelancers.php', skill='React'); check('directory skill filter', j['data']['total'] == 1 and j['data']['freelancers'][0]['name'] == 'Tariq Alavi')
c, j = cl.post('api/users/save-freelancer.php', {'id': 6}); check('client saves freelancer', j['data']['saved'] is True)
c, j = cl.get('api/users/saved.php'); check('saved freelancers list', any(f['id'] == 6 for f in j['data']['freelancers']))
c, j = cl.post('api/profile/update.php', {'name': 'Priya Nandakumar', 'company': 'Nandakumar Studio', 'industry': 'Design', 'website': 'nandakumarstudio.example'}); check('client updates company profile', c == 200 and j['data']['profile']['website'].startswith('https://'))
c, j = fr.post('api/users/change-password.php', {'current': 'wrong', 'newpass': 'newpass123'}); check('change password needs current password', c == 422)

print('\n== PASSWORD RESET ==')
c, j = S().post('api/auth/forgot.php', {'email': 'nobody@example.com'}); check('forgot: same response for unknown email', c == 200)
c, j = S().post('api/auth/forgot.php', {'email': em}); log = open(MAIL_LOG).read()
tok = re.findall(r'reset-password\.php\?token=([a-f0-9]{64})', log); check('reset link written to mail log', bool(tok))
y = S(); c, j = y.post('api/auth/reset.php', {'token': tok[-1], 'password': 'brandnew99', 'password2': 'brandnew99'}); check('password reset with token', c == 200, j)
c, j = y.post('api/auth/reset.php', {'token': tok[-1], 'password': 'again12345', 'password2': 'again12345'}); check('reset token is single-use', c == 400)
c, j = y.post('api/auth/login.php', {'email': em, 'password': 'brandnew99'}); check('login with new password', c == 200)
c, j = S().post('api/auth/reset.php', {'token': 'a'*64, 'password': 'whatever99', 'password2': 'whatever99'}); check('bogus reset token rejected', c == 400)

print('\n== ADMIN ==')
c, j = ad.post('api/admin/user.php', {'id': 6, 'action': 'suspend'}); check('admin suspends user', c == 200)
check('suspended user cannot log in', S().post('api/auth/login.php', {'email': 'sasha@example.com', 'password': 'demo1234'})[0] == 403)
c, j = ad.post('api/admin/user.php', {'id': 6, 'action': 'activate'}); check('admin reactivates user', c == 200)
sa = login('sasha@example.com'); ad.post('api/admin/user.php', {'id': 6, 'action': 'suspend'}); check('existing session of suspended user is cut off', sa.get('api/jobs/list.php')[0] == 401); ad.post('api/admin/user.php', {'id': 6, 'action': 'activate'})
check('admin cannot suspend self', ad.post('api/admin/user.php', {'id': 1, 'action': 'suspend'})[0] == 409)
c, j = ad.post('api/admin/user.php', {'id': 6, 'action': 'role', 'role': 'client'}); check('admin changes role', c == 200); ad.post('api/admin/user.php', {'id': 6, 'action': 'role', 'role': 'freelancer'})
c, j = ad.post('api/admin/job.php', {'id': 10, 'action': 'flag'}); check('admin flags job', c == 200 and j['data']['flagged'])
c, j = ad.post('api/admin/job.php', {'id': 10, 'action': 'remove'}); check('admin removes job', c == 200); check('removed job hidden from freelancers', fr.get('api/jobs/get.php', id=10)[0] == 404)
ad.post('api/admin/job.php', {'id': 10, 'action': 'restore'})
c, j = ad.post('api/admin/category.php', {'action': 'save', 'name': 'Test Cat', 'accent': 'var(--coral)'}); check('admin adds category', c == 200); cat = j['data']['id']
c, j = ad.post('api/admin/category.php', {'action': 'save', 'id': cat, 'name': 'Test Cat Renamed'}); check('admin edits category', c == 200)
c, j = ad.post('api/admin/category.php', {'action': 'delete', 'id': 1}); check('cannot delete category that has jobs', c == 409)
c, j = ad.post('api/admin/category.php', {'action': 'delete', 'id': cat}); check('admin deletes empty category', c == 200)
c, j = fr.post('api/misc/report.php', {'targetType': 'job', 'targetId': 9, 'reason': 'Spam or misleading', 'details': 'looks fake'}); check('user reports job', c == 200)
c, j = fr.post('api/misc/report.php', {'targetType': 'job', 'targetId': 9, 'reason': 'Spam'}); check('duplicate open report blocked', c == 409)
rid = int(__import__('subprocess').check_output(['mysql','-uroot','docket','-N','-e',"SELECT MAX(id) FROM reports"]).decode())
c, j = ad.post('api/admin/report.php', {'id': rid, 'action': 'resolve', 'resolution': 'Reviewed', 'takeAction': False}); check('admin resolves report', c == 200)
c, j = ad.post('api/admin/report.php', {'id': rid, 'action': 'reject'}); check('already-handled report cannot be changed', c == 409)
c, j = ad.post('api/admin/settings.php', {'site_name': 'Docket', 'support_email': 'help@docket.app', 'allow_registration': True, 'require_job_approval': True}); check('admin saves settings', c == 200)
c, j = cl.post('api/jobs/create.php', {'title': 'Needs approval first', 'description': 'This job should wait for admin approval before going live.', 'categoryId': 1, 'budgetType': 'fixed', 'budgetMax': 400}); check('with approval on, new job is pending', j['data']['status'] == 'pending'); pj = j['data']['id']
check('pending job hidden from freelancers', fr.get('api/jobs/get.php', id=pj)[0] == 404)
c, j = ad.post('api/admin/job.php', {'id': pj, 'action': 'approve'}); check('admin approves pending job', c == 200 and fr.get('api/jobs/get.php', id=pj)[0] == 200)
ad.post('api/admin/settings.php', {'require_job_approval': False})
logs = int(__import__('subprocess').check_output(['mysql','-uroot','docket','-N','-e',"SELECT COUNT(*) FROM admin_logs"]).decode()); check('admin actions recorded in log', logs >= 10, logs)
for p in ['admin/index.php', 'admin/users.php?q=a&role=client', 'admin/jobs.php?status=open', 'admin/applications.php', 'admin/reports.php?status=all', 'admin/categories.php', 'admin/payments.php', 'admin/disputes.php', 'admin/settings.php', 'admin/logs.php']:
    code, body = ad.page(p); check(f'admin page renders + exposes CSRF to JS: {p}', code == 200 and b'window.DOCKET = {' in body and b'"csrf"' in body and b'Fatal' not in body and b'Warning:' not in body and b'Notice:' not in body, body[:200] if code != 200 else '')

print('\n== PAGES RENDER (no PHP errors) ==')
for role, s, pages in [('client', cl, ['dashboard', 'jobs', 'job-details?id=1', 'post-job', 'my-jobs', 'job-applications?job=1', 'applications', 'freelancers', 'freelancer-profile?id=4', 'profile', 'settings', 'messages', 'notifications', 'contracts', 'contract-details?id=1', 'milestones', 'payments', 'saved', 'disputes', 'help', 'legal?page=terms']),
                       ('freelancer', fr, ['dashboard', 'jobs', 'apply?job=3', 'applications', 'profile', 'payments', 'saved', 'onboarding'])]:
    for p in pages:
        code, body = s.page(f'pages/{p.split("?")[0]}.php' + ('?' + p.split('?')[1] if '?' in p else ''))
        check(f'{role} page: {p}', code == 200 and b'Fatal' not in body and b'Warning:' not in body and b'Notice:' not in body and b'id="viewRoot"' in body, (code, body[:150]))


print('\n== PHASE 1: CHAT ATTACHMENTS ==')
import os
pdf = b'%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF'
png = bytes.fromhex('89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c4890000000d4944415478da63fcffff3f0300090301ff4a1d1d760000000049454e44ae426082')
c, j = cl.post('api/messages/send.php', {'conversationId': conv}, files=[]); check('empty message + no file rejected', c == 422)
c, j = cl.post('api/messages/send.php', {'conversationId': conv, 'body': 'Brief attached.'}, files=[('file', ('brief.pdf', pdf, 'application/pdf'))]); check('send message with PDF attachment', c == 200 and j['data']['message']['attachment']['name'] == 'brief.pdf', j)
att = j['data']['message']['attachment']
c, j = cl.post('api/messages/send.php', {'conversationId': conv, 'body': ''}, files=[('file', ('shot.png', png, 'image/png'))]); check('attachment-only message (image) allowed + flagged as image', c == 200 and j['data']['message']['attachment']['isImage'] and j['data']['message']['body'] == '', j)
img = j['data']['message']['attachment']
c, j = tq.get('api/messages/list.php', conversationId=conv); check('recipient sees attachments in thread', sum(1 for m in j['data']['messages'] if m['attachment']) == 2)
code, body = tq.page(att['url'].lstrip('/')); check('recipient downloads chat file', code == 200 and body.startswith(b'%PDF'))
code, body = tq.page(img['url'].lstrip('/')); check('chat image served inline', code == 200 and body[:4] == b'\x89PNG')
code, _ = other.page(att['url'].lstrip('/')); check('non-member cannot download chat file (403)', code == 403)
code, _ = anon.page(att['url'].lstrip('/')); check('guest cannot download chat file (401)', code == 401)
c, j = cl.post('api/messages/send.php', {'conversationId': conv, 'body': 'x'}, files=[('file', ('evil.php', b'<?php echo 1;', 'application/x-php'))]); check('chat rejects .php upload', c == 422)
c, j = cl.post('api/messages/send.php', {'conversationId': conv, 'body': 'x'}, files=[('file', ('fake.pdf', b'<?php system("id");', 'application/pdf'))]); check('chat rejects PHP disguised as PDF', c == 422 and 'does not match' in j['message'].lower())
c, j = cl.post('api/messages/send.php', {'conversationId': conv, 'body': 'x'}, files=[('file', ('x.svg', b'<svg onload=alert(1)>', 'image/svg+xml'))]); check('chat rejects SVG', c == 422)
c, j = cl.get('api/messages/conversations.php'); check('conversation preview shows attachment', any('Attachment' in (x['lastMessage'] or '') for x in j['data']['conversations']))

print('\n== PHASE 1: DIRECT INVITES ==')
ij = cl.post('api/jobs/create.php', {'title': 'Invite test: build a PHP dashboard', 'description': 'Need an experienced PHP developer to build an internal dashboard for us.', 'categoryId': 1, 'budgetType': 'fixed', 'budgetMin': 800, 'budgetMax': 1200, 'skills': ['PHP']})[1]['data']['id']
c, j = cl.post('api/invites/send.php', {'jobId': ij, 'freelancerId': 5, 'message': 'We love your work — please apply.'}); check('client invites freelancer to own job', c == 200, j)
c, j = cl.post('api/invites/send.php', {'jobId': ij, 'freelancerId': 5}); check('duplicate pending invite blocked', c == 409)
check("client can't invite to someone else's job", other.post('api/invites/send.php', {'jobId': ij, 'freelancerId': 5})[0] == 404)
check('freelancer cannot send invites (403)', fr.post('api/invites/send.php', {'jobId': ij, 'freelancerId': 5})[0] == 403)
check('inviting a client is rejected', cl.post('api/invites/send.php', {'jobId': ij, 'freelancerId': 3})[0] == 404)
c, j = tq.get('api/invites/list.php'); inv = [i for i in j['data']['invites'] if i['jobId'] == ij]; check('freelancer sees invitation + message', len(inv) == 1 and inv[0]['status'] == 'pending' and 'love your work' in inv[0]['message'], j['data'])
c, j = tq.get('api/notifications/list.php'); check('freelancer notified of invitation', any('invited you' in n['body'] for n in j['data']['notifications']))
c, j = tq.get('api/misc/dashboard.php'); check('freelancer dashboard counts pending invites', j['data']['stats']['pendingInvites'] >= 2, j['data']['stats'])
c, j = tq.post('api/applications/apply.php', {'jobId': ij, 'coverLetter': 'Thanks for the invite — I have built many PHP dashboards and would love to help.', 'price': 1000, 'deliveryTime': '3 weeks'}); check('invited freelancer applies', c == 200, j)
c, j = tq.get('api/invites/list.php'); check('invite becomes "applied" after applying', [i for i in j['data']['invites'] if i['jobId'] == ij][0]['status'] == 'applied')
c, j = cl.post('api/invites/send.php', {'jobId': ij, 'freelancerId': 5}); check('cannot invite someone who already applied (409)', c == 409)
c, j = cl.post('api/invites/send.php', {'jobId': ij, 'freelancerId': 7}); iid = j['data']['id']
jr = login('junior@example.com'); c, j = jr.post('api/invites/respond.php', {'id': iid, 'action': 'decline'}); check('freelancer declines invitation', c == 200)
check("another freelancer can't answer my invite", tq.post('api/invites/respond.php', {'id': iid, 'action': 'decline'})[0] == 404)
c, j = cl.post('api/invites/send.php', {'jobId': ij, 'freelancerId': 7}); check('declined invite cannot be re-sent (409)', c == 409)
c, j = cl.get('api/notifications/list.php'); check('client notified of decline', any('declined your invitation' in n['body'] for n in j['data']['notifications']))
c, j = cl.post('api/invites/send.php', {'jobId': ij, 'freelancerId': 6}); iid2 = j['data']['id']
c, j = cl.post('api/invites/respond.php', {'id': iid2, 'action': 'cancel'}); check('client cancels pending invite', c == 200)
c, j = cl.get('api/invites/list.php'); check('client sees sent invitations with statuses', {'applied', 'declined', 'cancelled'} <= {i['status'] for i in j['data']['invites'] if i['jobId'] == ij}, j['data'])
cl.post('api/jobs/status.php', {'id': ij, 'action': 'close'}); c, j = cl.post('api/invites/send.php', {'jobId': ij, 'freelancerId': 8}); check('cannot invite to a closed job (409)', c == 409)

print('\n== PHASE 1: SAVED SEARCHES & JOB ALERTS ==')
c, j = fr.post('api/searches/save.php', {'name': 'x'}); check('saving an empty search is rejected', c == 422)
c, j = fr.post('api/searches/save.php', {'name': 'Rust jobs', 'q': 'rustacean'}); check('freelancer saves a search', c == 200, j); s1 = j['data']['id']
c, j = fr.post('api/searches/save.php', {'name': 'Hourly SEO', 'q': 'seo', 'budgetType': 'hourly', 'alerts': False}); s2 = j['data']['id']
check('client cannot save searches (403)', cl.post('api/searches/save.php', {'name': 'n', 'q': 'x'})[0] == 403)
c, j = fr.get('api/searches/list.php'); check('saved searches listed', len(j['data']['searches']) == 4 and any(s['name'] == 'Rust jobs' and s['alerts'] for s in j['data']['searches']))
nb = len(fr.get('api/notifications/list.php', limit=100)[1]['data']['notifications'])
rj = cl.post('api/jobs/create.php', {'title': 'Rustacean wanted for a CLI tool', 'description': 'Looking for a rustacean to write a small command line tool with great docs.', 'categoryId': 1, 'budgetType': 'fixed', 'budgetMax': 700, 'skills': ['Rust']})[1]['data']['id']
c, j = fr.get('api/notifications/list.php', limit=100); alerts = [n for n in j['data']['notifications'] if n['type'] == 'job_alert']
check('matching job triggers an in-app alert', any('Rustacean' in n['body'] and 'Rust jobs' in n['body'] for n in alerts), alerts[:2])
check('alert email is written to the mail log', 'Rustacean wanted for a CLI tool' in open(MAIL_LOG).read())
cl.post('api/jobs/create.php', {'title': 'Unrelated pottery tutor needed', 'description': 'We need a pottery tutor for a weekend workshop in the studio.', 'categoryId': 3, 'budgetType': 'fixed', 'budgetMax': 300})
c, j = fr.get('api/notifications/list.php', limit=100); check('non-matching job sends no alert', not any('pottery' in n['body'].lower() for n in j['data']['notifications']))
cl.post('api/jobs/status.php', {'id': rj, 'action': 'close'}); cl.post('api/jobs/status.php', {'id': rj, 'action': 'reopen'})
c, j = fr.get('api/notifications/list.php', limit=100); check('reopening the job does not alert twice', sum(1 for n in j['data']['notifications'] if 'Rustacean' in n['body']) == 1)
c, j = fr.post('api/searches/update.php', {'id': s1, 'alerts': False}); check('alerts can be switched off', c == 200)
cl.post('api/jobs/create.php', {'title': 'Another rustacean gig please', 'description': 'A second rustacean job that should not alert because alerts are off.', 'categoryId': 1, 'budgetType': 'fixed', 'budgetMax': 500})
c, j = fr.get('api/notifications/list.php', limit=100); check('no alert while alerts are off', not any('Another rustacean' in n['body'] for n in j['data']['notifications']))
c, j = tq.post('api/searches/update.php', {'id': s1, 'delete': True}); check("can't delete someone else's search (404)", c == 404)
c, j = fr.post('api/searches/update.php', {'id': s1, 'delete': True}); check('owner deletes saved search', c == 200)
for i in range(7): fr.post('api/searches/save.php', {'name': f'filler {i}', 'q': f'filler{i}'})
c, j = fr.post('api/searches/save.php', {'name': 'one too many', 'q': 'zzz'}); check('max 10 saved searches enforced (409)', c == 409)

print('\n== PHASE 1: REVIEW REPLIES ==')
rid = int(__import__('subprocess').check_output(['mysql','-uroot','docket','-N','-e',"SELECT id FROM reviews WHERE reviewee_id = 4 ORDER BY id DESC LIMIT 1"]).decode())
check('reviewer cannot reply to the review they wrote (404)', cl.post('api/reviews/reply.php', {'id': rid, 'reply': 'self reply'})[0] == 404)
check('third party cannot reply (404)', other.post('api/reviews/reply.php', {'id': rid, 'reply': 'hi there'})[0] == 404)
c, j = fr.post('api/reviews/reply.php', {'id': rid, 'reply': ''}); check('reply must not be empty', c == 422)
c, j = fr.post('api/reviews/reply.php', {'id': rid, 'reply': 'Thank you Priya — great working with you!'}); check('reviewee replies to review', c == 200)
c, j = fr.post('api/reviews/reply.php', {'id': rid, 'reply': 'second reply'}); check('only one reply allowed (409)', c == 409)
c, j = cl.get('api/users/profile.php', id=4); check('reply visible on profile', any(r['reply'] and 'Thank you Priya' in r['reply'] for r in j['data']['profile']['reviews']))
c, j = cl.get('api/notifications/list.php'); check('reviewer notified of reply', any('replied to your review' in n['body'] for n in j['data']['notifications']))

print('\n== PHASE 1: LEVELS & BADGES ==')
c, j = cl.get('api/users/profile.php', id=6); p6 = j['data']['profile']; check('1 completed job → Rising Talent', p6['level'] == 'Rising Talent', p6['level'])
c, j = cl.get('api/users/profile.php', id=5); check('no completed jobs → New', j['data']['profile']['level'] == 'New')
c, j = cl.get('api/users/profile.php', id=4); check('profile exposes badges list', isinstance(j['data']['profile']['badges'], list) and j['data']['profile']['level'] in ('Rising Talent', 'Top Rated'))
c, j = cl.get('api/users/freelancers.php'); check('directory cards include level', all('level' in f for f in j['data']['freelancers']))
__import__('subprocess').check_call(['mysql','-uroot','docket','-e',"UPDATE users SET id_verified = 1 WHERE id = 6"]); c, j = cl.get('api/users/profile.php', id=6); check('ID verified shows as a badge', any(b['key'] == 'id' for b in j['data']['profile']['badges']))

print('\n== PHASE 1: CONTRACT CHANGE REQUESTS ==')
c, j = cl.get('api/contracts/get.php', id=1); crs = j['data']['contract']['changeRequests']; check('seeded pending request visible to client (not "mine")', len(crs) == 1 and crs[0]['type'] == 'deadline' and crs[0]['mine'] is False, crs)
c, j = fr.get('api/contracts/get.php', id=1); check('requester sees it as "mine"', j['data']['contract']['changeRequests'][0]['mine'] is True)
rq = crs[0]['id']; newd = crs[0]['newDueDate']
check('requester cannot accept own request (403)', fr.post('api/contracts/change-respond.php', {'id': rq, 'action': 'accept'})[0] == 403)
check('outsider cannot answer (404)', other.post('api/contracts/change-respond.php', {'id': rq, 'action': 'accept'})[0] == 404)
c, j = fr.post('api/contracts/change-request.php', {'milestoneId': 3, 'type': 'deadline', 'newDueDate': '2031-01-01', 'reason': 'Another reason here'}); check('duplicate pending request of same type blocked (409)', c == 409)
c, j = cl.post('api/contracts/change-respond.php', {'id': rq, 'action': 'accept'}); check('client accepts deadline change', c == 200, j)
c, j = cl.get('api/contracts/get.php', id=1); m3 = [m for m in j['data']['contract']['milestones'] if m['id'] == 3][0]; check('milestone due date updated', m3['dueDate'] == newd and not j['data']['contract']['changeRequests'], m3)
c, j = cl.post('api/contracts/change-respond.php', {'id': rq, 'action': 'accept'}); check('request cannot be answered twice (409)', c == 409)
c, j = fr.get('api/notifications/list.php'); check('requester notified of acceptance', any('accepted your change request' in n['body'] for n in j['data']['notifications']))
c, j = fr.post('api/contracts/change-request.php', {'milestoneId': 3, 'type': 'budget', 'newAmount': 0, 'reason': 'Need more money here'}); check('budget must be > 0', c == 422)
c, j = fr.post('api/contracts/change-request.php', {'milestoneId': 3, 'type': 'budget', 'newAmount': 400, 'reason': 'same amount'}); check('same amount rejected', c == 422)
c, j = fr.post('api/contracts/change-request.php', {'milestoneId': 3, 'type': 'deadline', 'newDueDate': '2001-01-01', 'reason': 'back in time'}); check('past date rejected', c == 422)
c, j = fr.post('api/contracts/change-request.php', {'milestoneId': 3, 'type': 'budget', 'newAmount': 500, 'reason': ''}); check('reason required', c == 422)
c, j = fr.post('api/contracts/change-request.php', {'milestoneId': 2, 'type': 'budget', 'newAmount': 800, 'reason': 'More scope was added'}); check('submitted milestone cannot be changed (409)', c == 409)
check('non-party cannot request (404)', other.post('api/contracts/change-request.php', {'milestoneId': 3, 'type': 'budget', 'newAmount': 500, 'reason': 'sneaky change'})[0] == 404)
c, j = fr.post('api/contracts/change-request.php', {'milestoneId': 3, 'type': 'budget', 'newAmount': 500, 'reason': 'Scope grew a bit.'}); check('freelancer requests budget increase', c == 200, j); r2 = j['data']['id']
c, j = cl.post('api/contracts/change-respond.php', {'id': r2, 'action': 'decline'}); check('client declines request', c == 200)
c, j = cl.post('api/contracts/change-request.php', {'milestoneId': 3, 'type': 'budget', 'newAmount': 500, 'reason': 'Happy to pay more for extras.'}); r3 = j['data']['id']
c, j = cl.post('api/contracts/change-respond.php', {'id': r3, 'action': 'cancel'}); check('requester can cancel own request', c == 200)
c, j = cl.post('api/contracts/change-request.php', {'milestoneId': 3, 'type': 'budget', 'newAmount': 500, 'reason': 'Okay, final offer: 500.'}); r4 = j['data']['id']
c, j = fr.post('api/contracts/change-respond.php', {'id': r4, 'action': 'accept'}); check('freelancer accepts budget change', c == 200)
c, j = cl.get('api/contracts/get.php', id=1); check('contract total follows milestone change (1500 → 1600)', j['data']['contract']['totalAmount'] == 1600.0, j['data']['contract']['totalAmount'])
c, j = cl.post('api/milestones/fund.php', {'id': 3}); check('client funds the 500 milestone', c == 200)
c, j = fr.post('api/contracts/change-request.php', {'milestoneId': 3, 'type': 'budget', 'newAmount': 450, 'reason': 'Reduce, scope shrank.'}); r5 = j['data']['id']
c, j = cl.post('api/contracts/change-respond.php', {'id': r5, 'action': 'accept'}); check('budget decrease on funded milestone accepted', c == 200)
refund = __import__('subprocess').check_output(['mysql','-uroot','docket','-N','-e',"SELECT COALESCE(SUM(gross),0) FROM transactions WHERE milestone_id = 3 AND type = 'refund'"]).decode().strip(); check('difference ($50) refunded from escrow ledger', float(refund) == 50.0, refund)
c, j = fr.post('api/contracts/change-request.php', {'milestoneId': 3, 'type': 'budget', 'newAmount': 600, 'reason': 'Increase again please'}); r6 = j['data']['id']
c, j = cl.post('api/contracts/change-respond.php', {'id': r6, 'action': 'accept'}); topup = __import__('subprocess').check_output(['mysql','-uroot','docket','-N','-e',"SELECT COALESCE(SUM(gross),0) FROM transactions WHERE milestone_id = 3 AND type = 'escrow_fund'"]).decode().strip()
check('budget increase tops up escrow (500 + 150)', float(topup) == 650.0, topup)

print('\n== PHASE 1: INVOICES ==')
code, body = cl.page('pages/invoice.php?milestone=1'); check('client invoice renders', code == 200 and b'Invoice' in body and b'DKT-00001-00001' in body and b'Total paid' in body and b'service fee' not in body.lower().replace(b'docket service fee', b'x') or (code == 200 and b'Total paid' in body), (code, body[:120]))
check('client invoice hides the freelancer fee', code == 200 and b'Docket service fee' not in body)
code, body = fr.page('pages/invoice.php?milestone=1'); check('freelancer statement shows fee and net ($60 / $340)', code == 200 and b'Earnings statement' in body and b'Docket service fee' in body and b'$60' in body and b'$340' in body, body[:100])
code, body = fr.page('pages/invoice.php?contract=1'); check('contract-level statement renders', code == 200 and b'DKT-C00001' in body)
check('non-party cannot open invoice (404)', other.page('pages/invoice.php?milestone=1')[0] == 404)
check('guest redirected from invoice (302)', anon.page('pages/invoice.php?milestone=1')[0] == 302)
code, body = tq.page('pages/invoice.php?contract=1'); check("another freelancer can't see it (404)", code == 404)
code, body = cl.page('pages/invoice.php?milestone=3'); check('unpaid milestone has no invoice rows', code == 200 and b'No payments have been released' in body)
check('invoice HTML escapes content', b'<script' not in body)

print('\n== PHASE 1: PUBLIC / SEO PAGES ==')
code, body = anon.page('browse-jobs.php'); check('public job list renders for guests', code == 200 and b'Browse freelance jobs' in body and b'index,follow' in body)
check('public list excludes drafts/closed/completed', b'Product update emails (draft)' not in body and b'Homepage copy rewrite' not in body)
code, body = anon.page('browse-jobs.php?category=2'); check('category filter works publicly', code == 200 and b'Design &amp; Creative jobs' in body)
code, body = anon.page('browse-jobs.php?q=Shopify'); check('public search works', b'Shopify store build' in body and b'Fix performance' not in body)
code, body = anon.page('browse-jobs.php?q=%27%3B+DROP+TABLE+users%3B--'); check('SQL injection harmless on public search', code == 200)
code, body = anon.page('job.php?id=2'); check('public job page renders w/ canonical + JobPosting JSON-LD', code == 200 and b'rel="canonical"' in body and b'"@type":"JobPosting"' in body and b'Log in to apply' in body)
check('public job page does not leak client email', b'brightloop.io' not in body and b'@' not in body.split(b'</header>')[0] or b'marcus@brightloop.io' not in body)
check('closed/completed/draft jobs are 404 publicly', anon.page('job.php?id=8')[0] == 404 and anon.page('job.php?id=11')[0] == 404 and anon.page('job.php?id=99999')[0] == 404)
xj = cl.post('api/jobs/create.php', {'title': 'Escape <b>me</b> & "quotes"', 'description': '<script>alert(1)</script> long enough description text here', 'categoryId': 1, 'budgetType': 'fixed', 'budgetMax': 100})[1]['data']['id']
code, body = anon.page(f'job.php?id={xj}'); check('public page escapes HTML in title/description', b'<script>alert(1)</script>' not in body and b'&lt;script&gt;' in body and b'Escape &lt;b&gt;me&lt;/b&gt;' in body)
code, body = anon.page('browse-jobs.php'); check('public list escapes titles', b'<b>me</b>' not in body)
code, body = fr.page('job.php?id=2'); check('logged-in freelancer sees apply button on public job page', b'Submit a proposal' in body)
code, body = cl.page('job.php?id=2'); check('logged-in client sees "Open in your dashboard"', b'Open in your dashboard' in body)
code, body = anon.page('talent.php'); check('public talent list shows public (abbreviated) names', code == 200 and b'Rehan K.' in body and b'Kanwal' not in body)
code, body = anon.page('talent.php?skill=React'); check('talent skill filter', b'Tariq A.' in body and b'Rehan K.' not in body)
code, body = anon.page('freelancer.php?id=4'); check('public profile has Person JSON-LD, level, portfolio', code == 200 and b'"@type":"Person"' in body and b'Rehan K.' in body and b'Kanwal' not in body and b'Fintech onboarding redesign' in body and b'kanwal' not in body.lower().replace(b'rehan k.', b''))
check('public profile hides email', b'freelancer@docket.app' not in body)
code, body = anon.page('freelancer.php?id=4'); check('public profile shows review reply', b'replied:' in body and b'Thank you Priya' in body)
check('client/admin accounts have no public freelancer page (404)', anon.page('freelancer.php?id=2')[0] == 404 and anon.page('freelancer.php?id=1')[0] == 404)
ne = S(); ne.post('api/auth/register.php', {'name': 'Not Onboarded', 'email': f'no_{uuid.uuid4().hex[:5]}@example.com', 'password': 'secret123', 'password2': 'secret123', 'role': 'freelancer', 'terms': True}); nid = ne.get('api/auth/me.php')[1]['data']['user']['id']
check('un-onboarded freelancer is hidden from public pages', anon.page(f'freelancer.php?id={nid}')[0] == 404)
code, body = anon.page('sitemap.php'); check('sitemap lists open jobs + freelancers, not drafts', code == 200 and b'job.php?id=2' in body and b'freelancer.php?id=4' in body and b'job.php?id=11' not in body and b'freelancer.php?id=1<' not in body and body.startswith(b'<?xml'))
code, body = anon.page('robots.php'); check('robots.txt blocks private areas, points to sitemap', b'Disallow: /pages/' in body and b'Disallow: /admin/' in body and b'Sitemap:' in body)
code, body = cl.page('pages/dashboard.php'); check('app pages remain noindex', b'content="noindex"' in body)
code, body = anon.page(''); check('landing links to public job/talent pages', b'browse-jobs.php' in body and b'talent.php' in body and b'freelancer.php?id=' in body)
code, body = anon.page('pages/invitations.php'); check('new app pages need login (302)', code == 302)
for p in ['pages/invitations.php', 'pages/saved-searches.php']:
    pass
check('client sees invitations page', cl.page('pages/invitations.php')[0] == 200 and fr.page('pages/saved-searches.php')[0] == 200)
check('client blocked from job-alerts page', cl.page('pages/saved-searches.php')[0] == 302)


import subprocess
def sql(q): return subprocess.check_output(['mysql', '-uroot', 'docket', '-N', '-e', q]).decode().strip()
def fee_for(prior, amt):
    tiers = [(0, 500, .15), (500, 10000, .10), (10000, 1e18, .05)]; f = 0.0
    for lo, hi, r in tiers: seg = min(prior + amt, hi) - max(prior, lo); f += max(0, seg) * r
    return round(f + 1e-9, 2)
mc = other   # Marcus (client of the seeded hourly contract #3)
am = login('amara@example.com')

print('\n== PHASE 2: PRESENCE & TYPING ==')
c, j = cl.get('api/messages/conversations.php', **{'with': 5}); pc = j['data']['activeId']
tq.get('api/messages/unread.php')                                  # heartbeat: Tariq is active now
c, j = cl.get('api/messages/list.php', conversationId=pc); pr = j['data']['other']['presence']; check('other user shows as online (recent activity)', pr['visible'] and pr['online'], pr)
c, j = tq.post('api/messages/typing.php', {'conversationId': pc}); check('typing ping accepted', c == 200)
c, j = cl.get('api/messages/list.php', conversationId=pc); check('other person sees "typing"', j['data']['otherTyping'] is True)
c, j = tq.get('api/messages/list.php', conversationId=pc); check('you do not see your own typing', j['data']['otherTyping'] is False)
tq.post('api/messages/send.php', {'conversationId': pc, 'body': 'done typing'}); c, j = cl.get('api/messages/list.php', conversationId=pc); check('typing clears once the message is sent', j['data']['otherTyping'] is False)
check('outsider cannot send typing pings (404)', mc.post('api/messages/typing.php', {'conversationId': pc})[0] == 404)
c, j = tq.post('api/users/prefs.php', {'key': 'presence', 'value': False}); c, j = cl.get('api/messages/list.php', conversationId=pc); pr = j['data']['other']['presence']
check('presence hidden when the user turns it off (no leak)', pr['visible'] is False and pr['online'] is False and pr['lastSeen'] is None, pr)
tq.post('api/users/prefs.php', {'key': 'presence', 'value': True})
sql("UPDATE users SET last_seen_at = UTC_TIMESTAMP() - INTERVAL 3 HOUR WHERE id = 5"); c, j = cl.get('api/users/profile.php', id=5); check('old activity shows as offline with last-seen', j['data']['profile']['presence']['online'] is False and j['data']['profile']['presence']['lastSeen'])

print('\n== PHASE 2: HOURLY TIME TRACKING (seeded contract #3: Marcus + Junior, $25/h, 20 h cap) ==')
c, j = jr.get('api/time/list.php', contractId=3); d = j['data']; check('freelancer loads the current week (seeded entry present)', c == 200 and d['contract']['hourlyRate'] == 25.0 and d['contract']['weeklyLimit'] == 20 and len(d['entries']) >= 1 and d['sheet'] is None, d['contract'])
prev = d['week']['prev']; c, j = jr.get('api/time/list.php', contractId=3, week=prev); check('last week is submitted: 12.5 h = $312.50', j['data']['sheet']['status'] == 'submitted' and j['data']['minutes'] == 750 and j['data']['sheet']['amount'] == 312.5, j['data']['sheet'])
check('last week is locked: cannot add time to a submitted week', jr.post('api/time/add.php', {'contractId': 3, 'date': (__import__('datetime').date.today() - __import__('datetime').timedelta(days=7 + __import__('datetime').date.today().weekday() - 0)).isoformat(), 'minutes': 30, 'description': 'late'})[0] in (409, 422))
check('non-party cannot see the timesheet (404)', cl.get('api/time/list.php', contractId=3)[0] == 404)
check('clients cannot start timers (403)', mc.post('api/time/start.php', {'contractId': 3})[0] == 403)
c, j = jr.post('api/time/start.php', {'contractId': 3, 'description': 'Timer test'}); check('freelancer starts a timer', c == 200, j)
c, j = jr.post('api/time/start.php', {'contractId': 3}); check('only one running timer at a time (409)', c == 409)
c, j = jr.get('api/time/list.php', contractId=3); check('running timer is reported with server time', j['data']['running'] and j['data']['serverNow'] and any(e['running'] for e in j['data']['entries']))
c, j = jr.get('api/time/overview.php'); check('overview shows the running timer', j['data']['running'] and j['data']['running']['contractId'] == 3)
c, j = jr.post('api/time/stop.php', {'description': 'Timer test done'}); check('stop saves at least 1 minute (server clock)', c == 200 and j['data']['minutes'] >= 1, j)
c, j = jr.post('api/time/stop.php', {}); check('stopping with no timer is a 409', c == 409)
c, j = jr.post('api/time/add.php', {'contractId': 3, 'date': '2099-01-01', 'minutes': 30, 'description': 'future'}); check('cannot log future time', c == 422 and 'date' in j['data']['errors'])
c, j = jr.post('api/time/add.php', {'contractId': 3, 'date': d['week']['start'], 'minutes': 0, 'description': 'x'}); check('zero minutes rejected', c == 422)
c, j = jr.post('api/time/add.php', {'contractId': 3, 'date': d['week']['start'], 'minutes': 60, 'description': ''}); check('description required', c == 422)
c, j = jr.post('api/time/add.php', {'contractId': 3, 'date': d['week']['start'], 'minutes': 960, 'description': 'too much'}); check('daily/weekly caps enforced (16 h/day, 20 h/week)', c == 422, j['message'])
c, j = jr.post('api/time/add.php', {'contractId': 3, 'date': d['week']['start'], 'minutes': 1100, 'description': 'too much'}); check('a single entry is capped at 16 h', c == 422 and 'minutes' in j['data']['errors'])
c, j = jr.post('api/time/add.php', {'contractId': 3, 'date': d['week']['start'], 'minutes': 90, 'description': 'Manual: cutting reels'}); check('manual time added', c == 200); eid = j['data']['id']
c, j = cl.post('api/time/delete.php', {'id': eid}); check('client cannot delete entries (403)', c == 403)
c, j = jr.post('api/time/delete.php', {'id': eid}); check('freelancer removes own entry', c == 200)
c, j = jr.post('api/time/add.php', {'contractId': 3, 'date': d['week']['start'], 'minutes': 90, 'description': 'Manual: cutting reels'}); check('add again for submission', c == 200)
check('hourly contracts have no milestones', len(mc.get('api/contracts/get.php', id=3)[1]['data']['contract']['milestones']) == 0 and mc.get('api/contracts/get.php', id=3)[1]['data']['contract']['type'] == 'hourly')
c, j = jr.post('api/time/submit.php', {'contractId': 3, 'weekStart': d['week']['start']}); check('freelancer submits the current week', c == 200 and j['data']['amount'] > 0, j)
amt_cur = j['data']['amount']
c, j = jr.post('api/time/add.php', {'contractId': 3, 'date': d['week']['start'], 'minutes': 30, 'description': 'late addition'}); check('submitted week is locked (409)', c == 409)
c, j = jr.post('api/time/submit.php', {'contractId': 3, 'weekStart': d['week']['start']}); check('cannot submit twice (409)', c == 409)
c, j = mc.get('api/notifications/list.php'); check('client notified of submitted timesheet', any('submitted a timesheet' in n['body'] for n in j['data']['notifications']))
c, j = mc.get('api/misc/dashboard.php'); check('client dashboard counts timesheets to review', j['data']['stats']['timesheetsToReview'] >= 2, j['data']['stats'])
c, j = jr.get('api/misc/dashboard.php'); check('freelancer dashboard shows hours this week', j['data']['stats']['hoursThisWeek'] > 0 and j['data']['stats']['activeContracts'] >= 1, j['data']['stats'])
sheets = mc.get('api/time/list.php', contractId=3)[1]['data']['history']; last_sheet = [x for x in sheets if x['weekStart'] == prev][0]['id']; cur_sheet = [x for x in sheets if x['weekStart'] == d['week']['start']][0]['id']
check('freelancer cannot approve own timesheet (403)', jr.post('api/time/decide.php', {'id': last_sheet, 'action': 'approve'})[0] == 403)
check('other client cannot decide (404)', cl.post('api/time/decide.php', {'id': last_sheet, 'action': 'approve'})[0] == 404)
c, j = mc.post('api/time/decide.php', {'id': cur_sheet, 'action': 'reject', 'note': ''}); check('rejecting needs a reason', c == 422)
c, j = mc.post('api/time/decide.php', {'id': cur_sheet, 'action': 'reject', 'note': 'Please split the reel editing into separate entries.'}); check('client sends a timesheet back', c == 200)
c, j = jr.get('api/notifications/list.php'); check('freelancer notified of rejection', any('sent back' in n['body'] for n in j['data']['notifications']))
c, j = jr.post('api/time/add.php', {'contractId': 3, 'date': d['week']['start'], 'minutes': 15, 'description': 'Fix: separate entry'}); check('rejected week is editable again', c == 200)
c, j = jr.post('api/time/submit.php', {'contractId': 3, 'weekStart': d['week']['start']}); check('freelancer resubmits', c == 200); amt_cur = j['data']['amount']
prior0 = float(sql("SELECT COALESCE(SUM(t.gross),0) FROM transactions t JOIN contracts c ON c.id = t.contract_id WHERE t.type='release' AND c.freelancer_id = 7 AND c.client_id = 3"))
c, j = mc.post('api/time/decide.php', {'id': last_sheet, 'action': 'approve'}); exp_fee = fee_for(prior0, 312.5)
check('client approves last week → paid with sliding fee', c == 200 and abs(j['data']['net'] - (312.5 - exp_fee)) < 0.01, (j, exp_fee))
check('approved sheet cannot be decided again (409)', mc.post('api/time/decide.php', {'id': last_sheet, 'action': 'approve'})[0] == 409)
rel = sql(f"SELECT gross, fee, net FROM transactions WHERE timesheet_id = {last_sheet} AND type = 'release'").split('\t'); check('ledger: release row has gross/fee/net', abs(float(rel[0]) - 312.5) < 0.01 and abs(float(rel[1]) - exp_fee) < 0.01, rel)
check('ledger: client escrow_fund row for the billing', float(sql(f"SELECT COALESCE(SUM(gross),0) FROM transactions WHERE timesheet_id = {last_sheet} AND type = 'escrow_fund' AND user_id = 3")) == 312.5)
c, j = mc.get('api/contracts/get.php', id=3); check('contract totals follow approved billing', j['data']['contract']['hourly']['billed'] == 312.5 and j['data']['contract']['totalAmount'] == 312.5, j['data']['contract']['hourly'])
c, j = jr.get('api/payments/summary.php'); check('freelancer wallet includes hourly net', j['data']['available'] >= 312.5 - exp_fee - 0.01, j['data']['available'])
code, body = mc.page(f'pages/invoice.php?timesheet={last_sheet}&contract=3'); check('client invoice for the timesheet', code == 200 and b'$312.50' in body and b'Docket service fee' not in body and b'Total paid' in body, code)
code, body = jr.page(f'pages/invoice.php?timesheet={last_sheet}&contract=3'); check('freelancer statement shows fee + net', code == 200 and b'Docket service fee' in body and (('$%s' % ('%.2f' % exp_fee)).encode() in body))
c, j = mc.post('api/time/decide.php', {'id': cur_sheet, 'action': 'approve'}); check('client approves the second week', c == 200)
c, j = mc.post('api/contracts/status.php', {'id': 3, 'action': 'complete'}); check('client completes the hourly contract', c == 200 and j['data']['status'] == 'completed', j)
c, j = jr.post('api/time/start.php', {'contractId': 3}); check('no timers on completed contracts (409)', c == 409)
c, j = mc.get('api/contracts/get.php', id=3); check('completed hourly contract can be reviewed', j['data']['contract']['canReview'] is True)

print('\n== PHASE 2: HIRING HOURLY (weekly limit) ==')
hj = cl.post('api/jobs/create.php', {'title': 'Hourly: weekly support for our design team', 'description': 'Ongoing weekly design support, billed hourly with a weekly cap.', 'categoryId': 2, 'budgetType': 'hourly', 'budgetMin': 30, 'budgetMax': 50, 'skills': ['Figma']})[1]['data']['id']
c, j = fr.post('api/applications/apply.php', {'jobId': hj, 'coverLetter': 'I can support your design team weekly with Figma work and quick turnarounds.', 'price': 40, 'deliveryTime': 'Ongoing'}); haid = j['data']['id']
c, j = cl.post('api/applications/hire.php', {'id': haid, 'weeklyLimit': 99}); check('weekly limit must be ≤ 80 h', c == 422)
c, j = cl.post('api/applications/hire.php', {'id': haid, 'weeklyLimit': 10}); check('client hires on hourly with a 10 h weekly limit', c == 200, j); hcid = j['data']['contractId']
c, j = fr.get('api/contracts/get.php', id=hcid); k = j['data']['contract']; check('hourly contract: rate $40, limit 10, no milestones, $0 total', k['type'] == 'hourly' and k['hourlyRate'] == 40.0 and k['weeklyLimit'] == 10 and k['milestones'] == [] and k['totalAmount'] == 0, k)
today = __import__('datetime').date.today().isoformat()
c, j = fr.post('api/time/add.php', {'contractId': hcid, 'date': today, 'minutes': 600, 'description': 'Design system audit'}); check('10 h fits exactly in the limit', c == 200, j)
c, j = fr.post('api/time/add.php', {'contractId': hcid, 'date': today, 'minutes': 1, 'description': 'one more minute'}); check('1 more minute exceeds the weekly limit', c == 422)
c, j = fr.post('api/time/start.php', {'contractId': hcid}); check('timer refused when the weekly limit is used up', c == 409)
c, j = fr.post('api/time/submit.php', {'contractId': hcid, 'weekStart': today}); check('submit $400 week', c == 200 and j['data']['amount'] == 400.0, j)
prior1 = float(sql("SELECT COALESCE(SUM(t.gross),0) FROM transactions t JOIN contracts c ON c.id = t.contract_id WHERE t.type='release' AND c.freelancer_id = 4 AND c.client_id = 2"))
tsid = cl.get('api/time/list.php', contractId=hcid)[1]['data']['sheet']['id']
c, j = cl.post('api/contracts/status.php', {'id': hcid, 'action': 'end'}); check('cannot end an hourly contract with a submitted timesheet (409)', c == 409)
c, j = cl.post('api/time/decide.php', {'id': tsid, 'action': 'approve'}); check('approve second tier: fee follows cumulative billing', c == 200 and abs(j['data']['net'] - (400 - fee_for(prior1, 400))) < 0.01, (j, prior1))
c, j = cl.post('api/contracts/status.php', {'id': hcid, 'action': 'end'}); check('client can end the hourly contract after approval', c == 200)

print('\n== PHASE 2: SKILL TESTS ==')
c, j = fr.get('api/tests/list.php'); tl = {t['title']: t for t in j['data']['tests']}; check('tests listed; Rehan already passed Figma', c == 200 and len(tl) == 4 and tl['Figma & UI design fundamentals']['passed']['score'] == 100, list(tl))
check('clients cannot take tests (403)', cl.post('api/tests/start.php', {'testId': 2})[0] == 403)
check('passed test cannot be retaken (409)', fr.post('api/tests/start.php', {'testId': 1})[0] == 409)
c, j = fr.post('api/tests/start.php', {'testId': 2}); st = j['data']; check('start returns questions WITHOUT answers', c == 200 and len(st['questions']) == 5 and 'correct_index' not in json.dumps(st) and 'correct' not in json.dumps(st), st['test'])
check('timer is counted on the server', 0 < st['secondsLeft'] <= 600)
c, j2 = fr.post('api/tests/start.php', {'testId': 2}); check('resuming returns the same attempt', j2['data']['attemptId'] == st['attemptId'])
corr = {int(r.split('\t')[0]): int(r.split('\t')[1]) for r in sql("SELECT id, correct_index FROM skill_test_questions WHERE test_id = 2").split('\n')}
check("another user cannot submit my attempt (404)", tq.post('api/tests/submit.php', {'attemptId': st['attemptId'], 'answers': {}})[0] == 404)
c, j = fr.post('api/tests/submit.php', {'attemptId': st['attemptId'], 'answers': {str(q['id']): corr[q['id']] for q in st['questions']}}); check('all correct → passed 100%', c == 200 and j['data']['passed'] and j['data']['score'] == 100, j)
check('attempt cannot be submitted twice (409)', fr.post('api/tests/submit.php', {'attemptId': st['attemptId'], 'answers': {}})[0] == 409)
c, j = cl.get('api/users/profile.php', id=4); p4 = j['data']['profile']; check('profile lists verified skills', {t['title'] for t in p4['tests']} == {'Figma & UI design fundamentals', 'JavaScript fundamentals'}, p4['tests'])
check('"Skill-tested" badge appears', any(b['key'] == 'tested' for b in p4['badges']))
code, body = anon.page('freelancer.php?id=4'); check('public profile shows verified skills', b'Verified skills' in body and b'JavaScript fundamentals' in body)
c, j = tq.post('api/tests/start.php', {'testId': 3}); st3 = j['data']
wrong = {str(q['id']): (corr3 + 1) % 4 for q in st3['questions'] for corr3 in [int(sql(f"SELECT correct_index FROM skill_test_questions WHERE id = {q['id']}"))]}
c, j = tq.post('api/tests/submit.php', {'attemptId': st3['attemptId'], 'answers': wrong}); check('wrong answers → failed with score 0', c == 200 and j['data']['passed'] is False and j['data']['score'] == 0 and j['data']['retakeOn'], j)
c, j = tq.post('api/tests/start.php', {'testId': 3}); check('retake blocked during the cool-down (409)', c == 409 and 'retake' in j['message'].lower(), j['message'])
c, j = tq.get('api/tests/list.php'); check('list shows the retake date', [t for t in j['data']['tests'] if t['id'] == 3][0]['retakeAt'])
c, j = tq.post('api/tests/start.php', {'testId': 4}); st4 = j['data']; sql(f"UPDATE skill_test_attempts SET started_at = UTC_TIMESTAMP() - INTERVAL 2 HOUR WHERE id = {st4['attemptId']}")
c, j = tq.post('api/tests/submit.php', {'attemptId': st4['attemptId'], 'answers': {str(q['id']): int(sql(f"SELECT correct_index FROM skill_test_questions WHERE id = {q['id']}")) for q in st4['questions']}}); check('answers after the time limit do not count (expired, score 0)', j['data']['expired'] is True and j['data']['passed'] is False and j['data']['score'] == 0, j)
c, j = am.post('api/tests/start.php', {'testId': 2}); sta = j['data']; c, j = am.post('api/tests/submit.php', {'attemptId': sta['attemptId'], 'answers': {'99999': 1, 'abc': 2, str(sta['questions'][0]['id']): 'zzz'}}); check('unknown / junk answer keys are ignored (score 0, no error)', c == 200 and j['data']['score'] == 0 and not j['data']['passed'], j)
c, j = ad.post('api/admin/test.php', {'action': 'save', 'title': 'Tiny', 'questions': []}); check('admin: a test needs ≥ 3 questions', c == 422)
c, j = ad.post('api/admin/test.php', {'action': 'save', 'title': 'Bad option', 'questions': [{'question': 'q1?', 'options': ['a'], 'correct': 0}] * 3}); check('admin: each question needs 2+ options', c == 422)
qs = [{'question': f'Question {i}?', 'options': ['A', 'B', 'C'], 'correct': i % 3} for i in range(3)]
c, j = ad.post('api/admin/test.php', {'action': 'save', 'title': 'Admin-made test', 'skill': 'Testing', 'passPercent': 60, 'timeLimit': 5, 'cooldownDays': 1, 'questions': qs}); check('admin creates a test', c == 200, j); nt = j['data']['id']
c, j = ad.get('api/admin/test-get.php', id=nt); check('admin loads it for editing', len(j['data']['test']['questions']) == 3 and j['data']['test']['questions'][1]['correct'] == 1)
check('new test is visible to freelancers', any(t['id'] == nt for t in fr.get('api/tests/list.php')[1]['data']['tests']))
ad.post('api/admin/test.php', {'action': 'toggle', 'id': nt}); check('hidden test disappears from the list', not any(t['id'] == nt for t in fr.get('api/tests/list.php')[1]['data']['tests']))
check('hidden test cannot be started (404)', fr.post('api/tests/start.php', {'testId': nt})[0] == 404)
check('non-admin cannot manage tests (403)', fr.post('api/admin/test.php', {'action': 'delete', 'id': nt})[0] == 403)
check('admin deletes the test', ad.post('api/admin/test.php', {'action': 'delete', 'id': nt})[0] == 200)

print('\n== PHASE 2: REFERRALS ==')
c, j = cl.get('api/referrals/summary.php'); ref = j['data']; check('referral code + link + bonus', len(ref['code']) >= 6 and ref['code'] in ref['link'] and ref['bonus'] == 10.0, ref)
check('referral code is public-safe (no email/id leak)', '@' not in ref['link'])
r1 = S(); c, j = r1.post('api/auth/register.php', {'name': 'Rita Referred', 'email': f'rita_{uuid.uuid4().hex[:5]}@example.com', 'password': 'secret123', 'password2': 'secret123', 'role': 'freelancer', 'terms': True, 'ref': ref['code']}); check('sign-up with a referral code works', c == 200, j)
rid1 = r1.get('api/auth/me.php')[1]['data']['user']['id']
c, j = cl.get('api/referrals/summary.php'); check('referral shows as pending', j['data']['stats']['pending'] >= 1 and any(r['status'] == 'pending' for r in j['data']['referrals']))
r2 = S(); c, j = r2.post('api/auth/register.php', {'name': 'Nobody', 'email': f'nb_{uuid.uuid4().hex[:5]}@example.com', 'password': 'secret123', 'password2': 'secret123', 'role': 'client', 'terms': True, 'ref': 'ZZZZZZZZ'}); check('invalid referral code is ignored, sign-up still works', c == 200)
selfref = S(); selfref.post('api/auth/login.php', {'email': em, 'password': 'brandnew99'}); selfcode = selfref.get('api/referrals/summary.php')[1]['data']['code']
r3 = S(); r3.post('api/auth/register.php', {'name': 'Same Net', 'email': f'sn_{uuid.uuid4().hex[:5]}@example.com', 'password': 'secret123', 'password2': 'secret123', 'role': 'client', 'terms': True, 'ref': selfcode})
c, j = selfref.get('api/referrals/summary.php'); check('same-network sign-ups are rejected (anti-fraud)', j['data']['stats']['rejected'] == 1 and 'Same network' in (j['data']['referrals'][0]['reason'] or ''), j['data']['referrals'])
# Rita does a real first payment: apply → hire → fund → submit → approve → release
bj = cl.post('api/jobs/create.php', {'title': 'Referral flow: write product FAQ', 'description': 'Write ten FAQ entries for our product documentation site this week.', 'categoryId': 3, 'budgetType': 'fixed', 'budgetMax': 200})[1]['data']['id']
c, j = r1.post('api/applications/apply.php', {'jobId': bj, 'coverLetter': 'I write clear FAQ content and can deliver ten entries in two days.', 'price': 200, 'deliveryTime': '2 days'}); raid = j['data']['id']
c, j = cl.post('api/applications/hire.php', {'id': raid}); rcid = j['data']['contractId']; rm = cl.get('api/contracts/get.php', id=rcid)[1]['data']['contract']['milestones'][0]['id']
before = float(sql("SELECT COALESCE(SUM(net),0) FROM transactions WHERE user_id = 2 AND type = 'bonus'"))
cl.post('api/milestones/fund.php', {'id': rm}); r1.post('api/milestones/submit.php', {'id': rm, 'note': 'FAQ delivered in the shared doc.'}); cl.post('api/milestones/approve.php', {'id': rm})
check('no bonus before the first payment', float(sql("SELECT COALESCE(SUM(net),0) FROM transactions WHERE user_id = 2 AND type = 'bonus'")) == before)
c, j = cl.post('api/milestones/release.php', {'id': rm}); check('first payment released', c == 200)
check('referrer earned the $10 bonus', float(sql("SELECT COALESCE(SUM(net),0) FROM transactions WHERE user_id = 2 AND type = 'bonus'")) == before + 10.0)
c, j = cl.get('api/referrals/summary.php'); check('referral marked rewarded', j['data']['stats']['rewarded'] >= 1 and j['data']['stats']['available'] >= 10)
c, j = cl.get('api/notifications/list.php'); check('referrer notified', any('referral bonus' in n['body'] for n in j['data']['notifications']))
c, j = cl.get('api/payments/summary.php'); check('client payments page shows referral balance', j['data']['referralBalance'] >= 10)
c, j = cl.post('api/payments/withdraw.php', {}); check('client withdraws the referral balance', c == 200, j)
c, j = cl.post('api/payments/withdraw.php', {}); check('nothing left to withdraw (409)', c == 409)
rel2 = cl.post('api/milestones/release.php', {'id': rm}); check('rewards are paid only once per referred user', float(sql("SELECT COUNT(*) FROM transactions WHERE user_id = 2 AND type = 'bonus' AND note LIKE '%Rita%'")) == 1)
ad.post('api/admin/settings.php', {'referral_bonus': 25}); check('admin can change the bonus amount', cl.get('api/referrals/summary.php')[1]['data']['bonus'] == 25.0)
check('bonus > $500 rejected', ad.post('api/admin/settings.php', {'referral_bonus': 900})[0] == 422); ad.post('api/admin/settings.php', {'referral_bonus': 10})
pend = sql("SELECT id FROM referrals WHERE status = 'pending' LIMIT 1")
if pend: c, j = ad.post('api/admin/referral.php', {'id': int(pend)}); check('admin rejects a pending referral', c == 200)
check('non-admin cannot reject referrals (403)', cl.post('api/admin/referral.php', {'id': 1})[0] == 403)
code, body = anon.page('register.php?ref=' + ref['code']); check('register page greets the invited person', b'invited you to Docket' in body and ref['code'].encode() in body)

print('\n== PHASE 2: AGENCIES & TEAMS ==')
c, j = tq.get('api/agencies/mine.php'); ag = j['data']['agency']; check('Tariq owns the seeded agency with 3 people', ag and ag['name'] == 'Alavi Labs' and ag['myRole'] == 'owner' and len(ag['members']) == 3 and ag['ownerShare'] == 60.0, ag and ag['ownerShare'])
c, j = jr.get('api/agencies/mine.php'); check('Junior sees the agency as a member', j['data']['agency']['myRole'] == 'member' and j['data']['agency']['name'] == 'Alavi Labs')
c, j = am.get('api/agencies/mine.php'); check('Amara sees a pending invitation', len(j['data']['invites']) == 1 and j['data']['agency'] is None)
c, j = fr.post('api/applications/apply.php', {'jobId': bj, 'coverLetter': 'Applying as agency without having one should be refused.', 'price': 100, 'deliveryTime': '1 week', 'asAgency': True}); check('cannot apply "as agency" without an agency', c in (422, 409), (c, j['message']))
c, j = fr.post('api/agencies/save.php', {'name': 'x'}); check('agency name must be 3+ chars', c == 422)
c, j = fr.post('api/agencies/save.php', {'name': 'Alavi Labs'}); check('agency names are unique', c == 422)
c, j = fr.post('api/agencies/save.php', {'name': 'Pixel Forge', 'tagline': 'Design & motion', 'description': 'Small design team.'}); check('Rehan creates an agency', c == 200, j)
c, j = fr.post('api/agencies/invite.php', {'email': 'sasha@example.com', 'share': 70}); check('Rehan invites Sasha at 70%', c == 200, j)
c, j = fr.post('api/agencies/invite.php', {'email': 'junior@example.com', 'share': 30}); check('shares cannot exceed 90% in total', c == 422)
c, j = fr.post('api/agencies/invite.php', {'email': 'nobody@nowhere.test', 'share': 10}); check('invite for unknown email → 404', c == 404)
c, j = fr.post('api/agencies/invite.php', {'email': 'sasha@example.com', 'share': 5}); check('duplicate invite blocked', c == 409)
check('client cannot create agencies (403)', cl.post('api/agencies/save.php', {'name': 'Client Co'})[0] == 403)
sa2 = login('sasha@example.com'); c, j = sa2.post('api/agencies/respond.php', {'agencyId': fr.get('api/agencies/mine.php')[1]['data']['agency']['id'], 'action': 'accept'}); check('Sasha accepts', c == 200, j)
c, j = fr.get('api/agencies/mine.php'); check('owner share = 100 − members', j['data']['agency']['ownerShare'] == 30.0, j['data']['agency']['ownerShare'])
c, j = fr.post('api/agencies/member.php', {'action': 'share', 'userId': 6, 'share': 95}); check('share capped at 90%', c == 422)
c, j = fr.post('api/agencies/member.php', {'action': 'share', 'userId': 6, 'share': 40}); check('owner edits a share', c == 200)
check('members cannot edit shares (403)', sa2.post('api/agencies/member.php', {'action': 'share', 'userId': 6, 'share': 90})[0] == 403)
c, j = sa2.post('api/agencies/member.php', {'action': 'leave'}); check('member leaves the agency', c == 200)
c, j = fr.post('api/agencies/delete.php', {}); check('owner deletes an agency with no contracts', c == 200)
# --- Tariq applies as agency → hire → team works → payout split
aj = mc.post('api/jobs/create.php', {'title': 'Agency job: build a landing site', 'description': 'Looking for a small team to build and launch a landing site with a promo video.', 'categoryId': 1, 'budgetType': 'fixed', 'budgetMax': 400})[1]['data']['id']
c, j = tq.post('api/applications/apply.php', {'jobId': aj, 'coverLetter': 'Our agency covers engineering and the launch video, delivered by one team.', 'price': 400, 'deliveryTime': '3 weeks', 'asAgency': True}); check('Tariq applies as agency', c == 200, j); aaid = j['data']['id']
c, j = mc.get('api/applications/list.php', jobId=aj); pa = j['data']['applications'][0]; check('client sees the agency badge + team size', pa['agency'] and pa['agency']['name'] == 'Alavi Labs' and pa['agency']['members'] == 2, pa['agency'])
c, j = mc.post('api/applications/hire.php', {'id': aaid}); acid = j['data']['contractId']
c, j = mc.get('api/contracts/get.php', id=acid); ac = j['data']['contract']; check('contract belongs to the agency', ac['agency'] and ac['agency']['name'] == 'Alavi Labs', ac['agency']); amid = ac['milestones'][0]['id']
c, j = jr.get('api/notifications/list.php'); check('team member notified of the new contract', any('contract was created' in n['body'] for n in j['data']['notifications']))
check('active member can view the agency contract', jr.get('api/contracts/get.php', id=acid)[0] == 200)
check('invited-but-inactive person cannot (404)', am.get('api/contracts/get.php', id=acid)[0] == 404)
check('unrelated freelancer cannot (404)', fr.get('api/contracts/get.php', id=acid)[0] == 404)
c, j = jr.get('api/contracts/list.php'); check('member sees agency contracts in their list', any(x['id'] == acid for x in j['data']['contracts']))
c, j = jr.get('api/misc/dashboard.php'); check("member's dashboard counts agency contracts", j['data']['stats']['activeContracts'] >= 1, j['data']['stats'])
check('member cannot pause the contract (404)', jr.post('api/contracts/status.php', {'id': acid, 'action': 'pause'})[0] == 404)
mc.post('api/milestones/fund.php', {'id': amid})
c, j = tq.post('api/agencies/delete.php', {}); check('agency with an active contract cannot be deleted (409)', c == 409, j)
check('...and the agency still exists', tq.get('api/agencies/mine.php')[1]['data']['agency'] is not None)
c, j = jr.get('api/notifications/list.php'); check('team notified when the milestone is funded', any('milestone was funded' in n['body'] for n in j['data']['notifications']))
c, j = jr.post('api/milestones/start.php', {'id': amid}); check('team member starts work', c == 200)
c, j = jr.post('api/milestones/submit.php', {'id': amid, 'note': 'Launch video and landing site delivered by the team.'}); check('team member submits the milestone', c == 200, j)
check('time tracking is refused on fixed contracts (409)', jr.post('api/time/add.php', {'contractId': acid, 'date': today, 'minutes': 30, 'description': 'x'})[0] == 409)
mc.post('api/milestones/approve.php', {'id': amid}); c, j = mc.post('api/milestones/release.php', {'id': amid}); check('client releases the agency payment', c == 200, j)
rows = sql(f"SELECT user_id, gross, fee, net FROM transactions WHERE contract_id = {acid} AND type = 'release' ORDER BY user_id").split('\n')
split = {int(r.split('\t')[0]): [float(x) for x in r.split('\t')[1:]] for r in rows}
check('payout split: owner 75% / Junior 25% (Amara not active yet)', set(split) == {5, 7} and abs(split[7][0] - 100) < 0.01 and abs(split[5][0] - 300) < 0.01, split)
sg = sum(v[0] for v in split.values()); sf = sum(v[1] for v in split.values()); sn = sum(v[2] for v in split.values()); check('split keeps totals exact: gross 400, fee 60 (15%), net 340', abs(sg - 400) < 0.005 and abs(sf - 60) < 0.011 and abs(sn - 340) < 0.011, (sg, sf, sn))
c, j = jr.get('api/payments/summary.php'); check("member's wallet receives their share", j['data']['available'] > 0 and any('share' in (t['note'] or '') for t in j['data']['transactions']), j['data']['transactions'][:2])
check('invoices are owner/client only (member gets 404)', jr.page(f'pages/invoice.php?contract={acid}')[0] == 404 and tq.page(f'pages/invoice.php?contract={acid}')[0] == 200)
code, body = mc.page(f'pages/invoice.php?contract={acid}'); check('client invoice shows the full $400, no fees', b'$400' in body and b'service fee' not in body.lower())
c, j = jr.post('api/agencies/member.php', {'action': 'leave'}); check('Junior leaves the agency', c == 200)
check('after leaving, the member loses access (404)', jr.get('api/contracts/get.php', id=acid)[0] == 404)
c, j = tq.get('api/agencies/mine.php'); check('agency page shows billed total + contracts', j['data']['agency']['billed'] >= 400 and any(x['id'] == acid for x in j['data']['agency']['contracts']))
check('Junior can be re-invited', tq.post('api/agencies/invite.php', {'email': 'junior@example.com', 'share': 25})[0] == 200)
code, body = anon.page('agencies.php'); check('public agency directory', code == 200 and b'Alavi Labs' in body and b'index,follow' in body)
code, body = anon.page('agency.php?id=1'); check('public agency page: JSON-LD, team (public names), no emails', code == 200 and b'"@type":"Organization"' in body and b'Tariq A.' in body and b'tariq@example.com' not in body and b'Alavi' in body)
check('missing agency → 404', anon.page('agency.php?id=9999')[0] == 404)
ad.post('api/admin/agency.php', {'id': 1}); check('suspended agency disappears publicly', anon.page('agency.php?id=1')[0] == 404)
sj = mc.post('api/jobs/create.php', {'title': 'Open job for the suspension test', 'description': 'A normal open job used to test that suspended agencies cannot apply.', 'categoryId': 1, 'budgetType': 'fixed', 'budgetMax': 300})[1]['data']['id']
c, j = tq.post('api/applications/apply.php', {'jobId': sj, 'coverLetter': 'A suspended agency must not be able to apply anywhere.', 'price': 300, 'deliveryTime': '1 week', 'asAgency': True}); check('suspended agency cannot apply (422)', c == 422, j['message'])
ad.post('api/admin/agency.php', {'id': 1}); check('admin reactivates the agency', anon.page('agency.php?id=1')[0] == 200)
check('sitemap lists agencies', b'agency.php?id=1' in anon.page('sitemap.php')[1])
for pth in ['admin/tests.php', 'admin/referrals.php', 'admin/agencies.php', 'admin/index.php', 'admin/settings.php']:
    code, body = ad.page(pth); check(f'admin page renders: {pth}', code == 200 and b'Warning:' not in body and b'Fatal' not in body)
for pth in ['pages/timesheets.php', 'pages/contract-details.php?id=3', 'pages/referrals.php', 'pages/payments.php']:
    check(f'client page renders: {pth}', mc.page(pth)[0] == 200)
for pth in ['pages/timesheets.php', 'pages/skill-tests.php', 'pages/skill-test.php?id=1', 'pages/agency.php', 'pages/referrals.php']:
    check(f'freelancer page renders: {pth}', tq.page(pth)[0] == 200)
check('client blocked from skill tests / agency pages', cl.page('pages/skill-tests.php')[0] == 302 and cl.page('pages/agency.php')[0] == 302)

print('\n== CSRF / XSS ==')
check('POST without token rejected', cl.post('api/jobs/save.php', {'id': 1}, csrf=False)[0] == 419)
bad = S(); bad.csrf = 'forged'; bad.post('api/auth/login.php', {'email': 'client@docket.app', 'password': 'demo1234'}); check('forged CSRF token rejected', bad.post('api/auth/login.php', {'email': 'client@docket.app', 'password': 'demo1234'})[0] == 419)
code, body = cl.page('pages/job-details.php?id=%d' % jid)
check('page shell does not echo raw user HTML', b'<script>alert(1)</script>' not in body)
c, j = cl.post('api/messages/send.php', {'conversationId': conv, 'body': '<img src=x onerror=alert(1)>'}); check('message with HTML accepted and stored as text', c == 200)
c, j = cl.get('api/messages/list.php', conversationId=conv); check('API returns HTML-ish text unmodified as data (escaped client-side by Docket.esc)', any('<img' in m['body'] for m in j['data']['messages']))
check('GET to POST-only endpoint rejected (405)', cl.get('api/jobs/delete.php')[0] == 405)
c, body = anon.page('login.php?next=//evil.com'); check('open-redirect: login page renders', c == 200)
c, j = S().post('api/auth/login.php', {'email': 'client@docket.app', 'password': 'demo1234', 'next': '//evil.com/x'}); check('open redirect via ?next ignored', 'evil.com' not in j['data']['redirect'], j['data']['redirect'])

import os
log = (open(os.environ['DOCKET_SERVER_LOG']).read() if os.environ.get('DOCKET_SERVER_LOG') and os.path.exists(os.environ['DOCKET_SERVER_LOG']) else '')
bad = [l for l in log.splitlines() if re.search(r'PHP (Warning|Notice|Deprecated|Fatal|Parse)', l)]
check('no PHP warnings/notices/fatals in server log', not bad, bad[:3])
print(f'\n==== {passed} passed, {failed} failed ====')
sys.exit(1 if failed else 0)
