/* Docket landing page behaviour (nav, role toggle, FAQ, reveal, counters). */
(function(){
'use strict';
  // ---------- Mobile nav ----------
  const hamburgerBtn = document.getElementById('hamburgerBtn');
  const mobileMenu = document.getElementById('mobileMenu');
  hamburgerBtn.addEventListener('click', () => {
    const isOpen = mobileMenu.classList.toggle('open');
    hamburgerBtn.classList.toggle('open', isOpen);
    hamburgerBtn.setAttribute('aria-expanded', isOpen);
  });
  mobileMenu.querySelectorAll('a').forEach(a => a.addEventListener('click', () => {
    mobileMenu.classList.remove('open');
    hamburgerBtn.classList.remove('open');
    hamburgerBtn.setAttribute('aria-expanded', 'false');
  }));

  // ---------- Global Escape key: close modals, dropdowns, mobile menu/sidebar ----------
  document.addEventListener('keydown', (e) => {
    if(e.key !== 'Escape') return;
    var confirmModal = document.getElementById('confirmModal');
    if(confirmModal && confirmModal.classList.contains('open')){
      confirmModal.classList.remove('open');
      return;
    }
    var openDropdowns = document.querySelectorAll('.dropdown.open');
    if(openDropdowns.length){
      openDropdowns.forEach((d) => d.classList.remove('open'));
      return;
    }
    if(mobileMenu.classList.contains('open')){
      mobileMenu.classList.remove('open');
      hamburgerBtn.classList.remove('open');
      hamburgerBtn.setAttribute('aria-expanded', 'false');
      return;
    }
    var sidebar = document.getElementById('appSidebar');
    if(sidebar && sidebar.classList.contains('mobile-open')){
      sidebar.classList.remove('mobile-open');
    }
  });

  // ---------- Role toggle ----------
  const roleButtons = document.querySelectorAll('[data-set-role]');
  function setRole(role){
    document.body.setAttribute('data-active-role', role);
    roleButtons.forEach(btn => btn.classList.toggle('active', btn.getAttribute('data-set-role') === role));
  }
  roleButtons.forEach(btn => btn.addEventListener('click', () => setRole(btn.getAttribute('data-set-role'))));

  // ---------- Smooth scroll buttons ----------
  document.querySelectorAll('[data-scroll]').forEach(btn => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.getAttribute('data-scroll'));
      if(target){ target.scrollIntoView({behavior:'smooth', block:'start'}); }
    });
  });

  // ---------- FAQ accordion ----------
  document.querySelectorAll('.faq-item').forEach(item => {
    const q = item.querySelector('.faq-q');
    const a = item.querySelector('.faq-a');
    q.addEventListener('click', () => {
      const isOpen = item.classList.contains('open');
      document.querySelectorAll('.faq-item.open').forEach(openItem => {
        if(openItem !== item){ openItem.classList.remove('open'); openItem.querySelector('.faq-a').style.maxHeight = null; }
      });
      if(isOpen){ item.classList.remove('open'); a.style.maxHeight = null; }
      else { item.classList.add('open'); a.style.maxHeight = a.scrollHeight + 'px'; }
    });
  });

  // ---------- Header shadow on scroll ----------
  const headerEl = document.querySelector('header');
  window.addEventListener('scroll', () => {
    headerEl.style.boxShadow = window.scrollY > 8 ? '0 6px 18px -12px rgba(20,32,51,0.35)' : 'none';
  });

  // ---------- Scroll reveal ----------
  const revealEls = document.querySelectorAll('.reveal');
  if('IntersectionObserver' in window){
    const revealObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if(entry.isIntersecting){
          entry.target.classList.add('in-view');
          revealObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });
    revealEls.forEach(el => revealObserver.observe(el));
  } else {
    revealEls.forEach(el => el.classList.add('in-view'));
  }

  // ---------- Active nav link on scroll ----------
  const navLinks = document.querySelectorAll('.nav-links a, .mobile-menu a');
  const sectionIds = ['how','categories','freelancers','pricing'];
  const sections = sectionIds.map(id => document.getElementById(id)).filter(Boolean);
  function setActiveLink(id){
    navLinks.forEach(link => link.classList.toggle('active-link', link.getAttribute('href') === '#' + id));
  }
  if('IntersectionObserver' in window && sections.length){
    const navObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => { if(entry.isIntersecting){ setActiveLink(entry.target.id); } });
    }, { threshold: 0, rootMargin: '-45% 0px -45% 0px' });
    sections.forEach(sec => navObserver.observe(sec));
  }

  // ---------- Animated stat counters ----------
  const statEls = document.querySelectorAll('.stat-num');
  function animateCount(el){
    const target = parseFloat(el.getAttribute('data-count'));
    const decimals = parseInt(el.getAttribute('data-decimal') || '0');
    const prefix = el.getAttribute('data-prefix') || '';
    const suffix = el.getAttribute('data-suffix') || '';
    const duration = 1400;
    const start = performance.now();
    function tick(now){
      const progress = Math.min((now - start) / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);
      const value = target * eased;
      el.textContent = prefix + value.toLocaleString(undefined, {minimumFractionDigits:decimals, maximumFractionDigits:decimals}) + suffix;
      if(progress < 1){ requestAnimationFrame(tick); }
    }
    requestAnimationFrame(tick);
  }
  if('IntersectionObserver' in window){
    const statObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if(entry.isIntersecting){ animateCount(entry.target); statObserver.unobserve(entry.target); }
      });
    }, { threshold: 0.4 });
    statEls.forEach(el => statObserver.observe(el));
  } else {
    statEls.forEach(el => animateCount(el));
  }



  // ---------- Logout link ----------
  document.querySelectorAll('[data-logout]').forEach(function(a){
    a.addEventListener('click', function(e){
      e.preventDefault();
      fetch(a.getAttribute('href'), {method:'POST', headers:{'X-CSRF-Token': (window.DOCKET||{}).csrf || ''}, credentials:'same-origin'})
        .then(function(){ location.reload(); });
    });
  });
})();

