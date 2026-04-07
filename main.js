// ─── CONFIGURATION ────────────────────────────────
// Replace with your actual Calendly link
const CALENDLY_URL = 'https://calendly.com/peakscalelegal';

// PHP backend endpoint for email notifications
const SUBMIT_URL = 'submit.php';

// ─── TAB SWITCHING ────────────────────────────────
let activeTab = 'bail';
function switchTab(tab) {
  activeTab = tab;
  const isBail = tab === 'bail';
  document.getElementById('bailFields').style.display = isBail ? '' : 'none';
  document.getElementById('lawFields').style.display  = isBail ? 'none' : '';
  document.getElementById('bizLabel').textContent = (isBail ? 'Business / Agency Name ' : 'Firm Name ') + '*';
  document.getElementById('fFirm').placeholder = isBail ? 'Your agency name' : "Your firm's name";
  const on  = 'border:2px solid var(--o);background:var(--o);color:#fff;';
  const off = 'border:2px solid var(--border);background:transparent;color:var(--muted);';
  document.getElementById('tabBail').style.cssText += isBail ? on : off;
  document.getElementById('tabLaw').style.cssText  += isBail ? off : on;
  // Clear validation highlights on tab switch
  document.querySelectorAll('#growthForm input, #growthForm select').forEach(el => {
    el.style.borderColor = '';
  });
}

// ─── OPEN / CLOSE FORM MODAL ──────────────────────
function openForm() {
  // Reset to form view in case Calendly was showing from a previous submit
  document.getElementById('formContent').style.display = '';
  document.getElementById('formCalendly').classList.remove('active');
  document.getElementById('formModal').style.maxWidth = '';

  document.getElementById('formOverlay').classList.add('active');
  document.body.style.overflow = 'hidden';
  document.getElementById('fName').focus();
  trackEvent('cta_clicked');
}

function closeForm() {
  document.getElementById('formOverlay').classList.remove('active');
  document.body.style.overflow = '';

  // Reset form state
  document.getElementById('growthForm').reset();
  updateProgress();
  // Clear any validation highlights
  document.querySelectorAll('#growthForm input, #growthForm select').forEach(el => {
    el.style.borderColor = '';
  });
  // Re-enable submit button
  const btn = document.querySelector('.form-submit');
  btn.disabled = false;
  btn.textContent = 'Check My Market Availability →';
}

function handleOverlayClick(e) {
  if (e.target === document.getElementById('formOverlay')) closeForm();
}

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') closeForm();
});

// ─── FORM PROGRESS INDICATOR ──────────────────────
const coreFields = ['fName', 'fFirm', 'fState', 'fCity', 'fEmail'];

function updateProgress() {
  let filled = 0;
  coreFields.forEach(id => {
    const el = document.getElementById(id);
    if (el && el.value.trim()) filled++;
  });
  const pct = filled / coreFields.length;
  document.getElementById('prog1').className = 'form-progress-step' + (pct > 0 ? ' done' : '');
  document.getElementById('prog2').className = 'form-progress-step' + (pct >= 0.4 ? ' done' : '');
  document.getElementById('prog3').className = 'form-progress-step' + (pct >= 0.8 ? ' done' : '');
}

coreFields.forEach(id => {
  const el = document.getElementById(id);
  if (el) el.addEventListener('input', updateProgress);
  if (el) el.addEventListener('change', updateProgress);
});

// ─── FORM SUBMIT ──────────────────────────────────
document.getElementById('growthForm').addEventListener('submit', function(e) {
  e.preventDefault();
  let valid = true;

  ['fName', 'fFirm', 'fState', 'fCity', 'fEmail'].forEach(id => {
    const el = document.getElementById(id);
    if (!el || !el.value.trim()) {
      if (el) { el.style.borderColor = '#f97316'; valid = false; el.addEventListener('input', () => el.style.borderColor = '', { once: true }); }
    }
  });

  const email = document.getElementById('fEmail').value;
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    document.getElementById('fEmail').style.borderColor = '#f97316';
    valid = false;
  }

  if (!valid) return;

  const formData = {
    type:      activeTab,
    name:      document.getElementById('fName').value,
    business:  document.getElementById('fFirm').value,
    state:     document.getElementById('fState').value,
    city:      document.getElementById('fCity').value,
    email:     document.getElementById('fEmail').value,
    phone:     document.getElementById('fPhone').value,
    // Bail fields
    agents:    document.getElementById('fAgents') ? document.getElementById('fAgents').value : '',
    counties:  document.getElementById('fCounties') ? document.getElementById('fCounties').value : '',
    bondVol:   document.getElementById('fBondVolume') ? document.getElementById('fBondVolume').value : '',
    // Law firm fields
    practice:  document.getElementById('fPractice') ? document.getElementById('fPractice').value : '',
    attorneys: document.getElementById('fAttorneys') ? document.getElementById('fAttorneys').value : '',
    revenue:   document.getElementById('fRevenue') ? document.getElementById('fRevenue').value : '',
    goal:      document.getElementById('fGoal') ? document.getElementById('fGoal').value : '',
    timestamp: new Date().toISOString()
  };

  // Disable submit button while sending
  const submitBtn = e.target.querySelector('.form-submit');
  submitBtn.disabled = true;
  submitBtn.textContent = 'Submitting…';

  // Send to PHP backend for email notification
  fetch(SUBMIT_URL, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(formData)
  })
  .then(response => {
    if (!response.ok) throw new Error('Form submission failed');
    trackEvent('form_submitted');
    showCalendly(formData.name, formData.email, true);
  })
  .catch(() => {
    // Still show Calendly even if email fails — don't lose the lead
    trackEvent('form_submitted');
    showCalendly(formData.name, formData.email, false);
  });
});

// ─── SHOW CALENDLY EMBED ─────────────────────────
function showCalendly(name, email, success) {
  // Hide form, show Calendly container
  document.getElementById('formContent').style.display = 'none';
  document.getElementById('formCalendly').classList.add('active');

  // Show status message
  const statusEl = document.getElementById('formStatus');
  if (success) {
    statusEl.textContent = '✓ Your information was received.';
    statusEl.style.color = '#4ade80';
  } else {
    statusEl.textContent = 'We hit a snag saving your info, but go ahead and book your call — we'll follow up.';
    statusEl.style.color = '#fb923c';
  }
  statusEl.style.display = 'block';

  // Expand modal for calendar
  document.getElementById('formModal').style.maxWidth = '700px';

  // Fill all progress steps
  document.getElementById('prog1').className = 'form-progress-step done';
  document.getElementById('prog2').className = 'form-progress-step done';
  document.getElementById('prog3').className = 'form-progress-step done';

  // Load Calendly inline widget with prefilled info
  Calendly.initInlineWidget({
    url: CALENDLY_URL + '?hide_gdpr_banner=1',
    parentElement: document.getElementById('calendlyEmbed'),
    prefill: {
      name: name,
      email: email
    }
  });
}

// ─── BASIC ANALYTICS HELPER ──────────────────────
function trackEvent(name) {
  try {
    if (typeof gtag !== 'undefined') gtag('event', name, { event_category: 'funnel' });
  } catch(e) {}
  try {
    if (typeof fbq !== 'undefined') fbq('trackCustom', name);
  } catch(e) {}
  try {
    if (typeof lintrk !== 'undefined') lintrk('track', { conversion_id: name });
  } catch(e) {}
  console.log('[PeakScale] Event:', name);
}

// ─── SCROLL FADE-IN ───────────────────────────────
const observer = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.classList.add('visible');
      observer.unobserve(entry.target);
    }
  });
}, { threshold: 0.12 });

document.querySelectorAll('.fade-up').forEach(el => observer.observe(el));
