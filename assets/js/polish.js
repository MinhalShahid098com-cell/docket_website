/* Docket polish: parallax, confetti, count-up, stagger, tilt (ported from the original design). */
'use strict';
var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ---------------- Hero parallax (landing only, desktop pointer only) ---------------- */
function initHeroParallax(){
  var hero = document.querySelector('.hero');
  var visual = document.querySelector('.hero-visual');
  if(!hero || !visual || reduceMotion) return;
  if(!window.matchMedia || !window.matchMedia('(hover:hover) and (pointer:fine)').matches) return;
  visual.id = visual.id || 'heroParallax';
  var raf = null;
  hero.addEventListener('mousemove', function(e){
    var rect = hero.getBoundingClientRect();
    var x = ((e.clientX - rect.left) / rect.width - 0.5) * 2;
    var y = ((e.clientY - rect.top) / rect.height - 0.5) * 2;
    if(raf) cancelAnimationFrame(raf);
    raf = requestAnimationFrame(function(){
      visual.style.transform = 'translate(' + (x*8) + 'px,' + (y*8) + 'px) rotate(' + (x*1.2) + 'deg)';
    });
  });
  hero.addEventListener('mouseleave', function(){
    if(raf) cancelAnimationFrame(raf);
    visual.style.transform = 'translate(0,0) rotate(0deg)';
  });
}

/* ---------------- Confetti (sparing, for real milestones) ---------------- */
var CONFETTI_COLORS = ['#E8A93A','#2F6B5E','#E85D3F','#3E6FA6','#7C5CBF'];
function confetti(){
  if(reduceMotion) return;
  var n = 22;
  for(var i=0;i<n;i++){
    var piece = document.createElement('div');
    piece.className = 'confetti-piece';
    var left = 50 + (Math.random()*36 - 18);
    piece.style.left = left + 'vw';
    piece.style.top = (18 + Math.random()*10) + 'vh';
    piece.style.background = CONFETTI_COLORS[i % CONFETTI_COLORS.length];
    piece.style.animationDelay = (Math.random()*0.25) + 's';
    piece.style.transform = 'rotate(' + (Math.random()*360) + 'deg)';
    document.body.appendChild(piece);
    (function(p){ setTimeout(function(){ p.remove(); }, 2000); })(piece);
  }
}
window.Docket = window.Docket || {};
window.Docket.confetti = confetti;

/* ---------------- Count-up numbers ---------------- */
function animateCountEl(el){
  var raw = el.textContent.trim();
  var m = raw.match(/^([^\d]*)([\d,]+(?:\.\d+)?)([^\d]*)$/);
  if(!m) return;
  var prefix = m[1], numStr = m[2].replace(/,/g,''), suffix = m[3];
  var target = parseFloat(numStr);
  if(isNaN(target)){ return; }
  if(reduceMotion){ return; }
  var decimals = numStr.indexOf('.') !== -1 ? numStr.split('.')[1].length : 0;
  var duration = 700, start = performance.now();
  function tick(now){
    var progress = Math.min((now-start)/duration, 1);
    var eased = 1 - Math.pow(1-progress, 3);
    var value = target * eased;
    el.textContent = prefix + value.toLocaleString(undefined,{minimumFractionDigits:decimals,maximumFractionDigits:decimals}) + suffix;
    if(progress < 1) requestAnimationFrame(tick); else el.textContent = prefix + target.toLocaleString(undefined,{minimumFractionDigits:decimals,maximumFractionDigits:decimals}) + suffix;
  }
  requestAnimationFrame(tick);
}

/* ---------------- Progress bar fill-in ---------------- */
function animateProgressBars(root){
  root.querySelectorAll('.progress-fill').forEach(function(el){
    if(el.dataset.pf) return;
    el.dataset.pf = '1';
    var target = el.style.width || '0%';
    if(reduceMotion){ return; }
    el.style.width = '0%';
    requestAnimationFrame(function(){ requestAnimationFrame(function(){ el.style.width = target; }); });
  });
}

/* ---------------- Staggered entrance for freshly rendered cards ---------------- */
var STAGGER_SELECTOR = '.job-card, .talent-card, .stat-card, .milestone, .review-card, .portfolio-item, .conv-item';
function staggerEntrance(root){
  var items = root.querySelectorAll(STAGGER_SELECTOR + ':not([data-pf])');
  var cap = 24;
  for(var i=0;i<items.length && i<cap;i++){
    items[i].dataset.pf = '1';
    items[i].style.setProperty('--d', (i*45) + 'ms');
    items[i].classList.add('polish-enter');
  }
  for(var j=cap;j<items.length;j++){ items[j].dataset.pf = '1'; }
}

/* ---------------- Milestone timeline rail ---------------- */
function enhanceMilestoneRail(root){
  var lists = root.querySelectorAll('.card h3');
  lists.forEach(function(h){
    if(h.textContent.trim() !== 'Milestones') return;
    var card = h.closest('.card');
    if(!card || card.dataset.railed) return;
    card.dataset.railed = '1';
    var milestoneEls = Array.prototype.slice.call(card.querySelectorAll('.milestone'));
    if(!milestoneEls.length) return;
    var wrap = document.createElement('div');
    wrap.className = 'milestone-rail';
    milestoneEls[0].parentNode.insertBefore(wrap, milestoneEls[0]);
    milestoneEls.forEach(function(m){ wrap.appendChild(m); });
    var done = 0;
    milestoneEls.forEach(function(m){
      var statusText = (m.querySelector('.status-pill')||{}).textContent || '';
      if(statusText === 'Released'){ m.classList.add('m-done'); done++; }
      else if(statusText === 'Funded' || statusText === 'Submitted' || statusText === 'Approved'){ m.classList.add('m-active'); }
    });
    var pct = milestoneEls.length ? Math.round((done/milestoneEls.length)*100) : 0;
    requestAnimationFrame(function(){ wrap.style.setProperty('--fill', pct + '%'); });
  });
}

/* ---------------- Topbar scroll shadow (app shell) ---------------- */
function bindTopbarScroll(){
  window.addEventListener('scroll', function(){
    var tb = document.querySelector('.app-topbar');
    if(tb) tb.classList.toggle('scrolled', window.scrollY > 6);
  }, {passive:true});
}
bindTopbarScroll();

/* ---------------- Run all polish passes on any #app DOM change ---------------- */
var appEl = document.getElementById('viewRoot');
if(appEl){
  var observer = new MutationObserver(function(){
    observer.disconnect();
    try{
      staggerEntrance(appEl);
      animateProgressBars(appEl);
      appEl.querySelectorAll('.sc-value:not([data-pf])').forEach(function(el){ el.dataset.pf='1'; if(el.hasAttribute('data-nocount')) return; animateCountEl(el); });
      enhanceMilestoneRail(appEl);
    }catch(err){ /* polish must never break the app */ }
    observer.observe(appEl, {childList:true, subtree:true});
  });
  observer.observe(appEl, {childList:true, subtree:true});
}

window.addEventListener('DOMContentLoaded', initHeroParallax);
if(document.readyState !== 'loading') initHeroParallax();

/* ---------------- Hero cursor spotlight ---------------- */
function initHeroSpotlight(){
  var hero = document.getElementById('heroSection');
  if(!hero || reduceMotion) return;
  if(!window.matchMedia || !window.matchMedia('(hover:hover) and (pointer:fine)').matches) return;
  hero.addEventListener('mousemove', function(e){
    var rect = hero.getBoundingClientRect();
    hero.style.setProperty('--sx', ((e.clientX - rect.left) / rect.width * 100) + '%');
    hero.style.setProperty('--sy', ((e.clientY - rect.top) / rect.height * 100) + '%');
  });
}
window.addEventListener('DOMContentLoaded', initHeroSpotlight);
if(document.readyState !== 'loading') initHeroSpotlight();

/* ---------------- 3D tilt for cards + magnetic pull for primary CTAs ---------------- */
var TILT_SELECTOR = '.job-card, .talent-card, .cat-card, .fl-card, .price-card, .quote-card';
var MAGNETIC_SELECTOR = '.hero-cta .btn, .final-cta .btn';
var fineHover = window.matchMedia && window.matchMedia('(hover:hover) and (pointer:fine)').matches;

document.addEventListener('mousemove', function(e){
  if(reduceMotion || !fineHover) return;
  var tiltEl = e.target.closest(TILT_SELECTOR);
  if(tiltEl){
    var r = tiltEl.getBoundingClientRect();
    var px = (e.clientX - r.left) / r.width - 0.5;
    var py = (e.clientY - r.top) / r.height - 0.5;
    tiltEl.classList.add('tilt-card');
    tiltEl.style.transform = 'perspective(700px) rotateX(' + (py*-5) + 'deg) rotateY(' + (px*6) + 'deg) translateY(-4px)';
  }
  var magEl = e.target.closest(MAGNETIC_SELECTOR);
  if(magEl){
    var mr = magEl.getBoundingClientRect();
    var mx = (e.clientX - mr.left) / mr.width - 0.5;
    var my = (e.clientY - mr.top) / mr.height - 0.5;
    magEl.classList.add('magnetic-btn');
    magEl.style.transform = 'translate(' + (mx*8) + 'px,' + (my*8) + 'px)';
  }
}, {passive:true});

document.addEventListener('mouseleave', function(e){
  if(!e.target || !e.target.closest) return;
  var tiltEl = e.target.closest && e.target.closest(TILT_SELECTOR);
  if(tiltEl) tiltEl.style.transform = '';
}, true);

document.addEventListener('mouseout', function(e){
  var leftTilt = e.target.closest && e.target.closest(TILT_SELECTOR);
  if(leftTilt && (!e.relatedTarget || !leftTilt.contains(e.relatedTarget))) leftTilt.style.transform = '';
  var leftMag = e.target.closest && e.target.closest(MAGNETIC_SELECTOR);
  if(leftMag && (!e.relatedTarget || !leftMag.contains(e.relatedTarget))) leftMag.style.transform = '';
}, {passive:true});
