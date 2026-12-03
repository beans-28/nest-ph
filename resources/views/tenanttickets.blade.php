<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
    {{-- Page-switch fade opt-in: must be inline and first in <head> or Chrome decides before it sees it (see typography.css). --}}
    <style>@view-transition{navigation:auto}</style><link rel="stylesheet" href="/css/motion.css">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Tickets · {{ $brandDormName }}</title>
<link rel="icon" href="{{ $brandFaviconUrl }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/typography.css') }}">
    <script src="{{ asset('js/smooth-nav.js') }}" defer></script>
    <script src="{{ asset('js/a11y-dialogs.js') }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/tenant.css') }}">
<style>
  /* Shared color variables, page reset, sidebar, topbar, and focus styles
     now live in public/css/tenant.css (linked above). This page adds
     several extra variable pairs (green-mid, blue/purple/orange/red) that
     tenant.css doesn't define, plus its own ticket-list/modal styling. */
  :root{
    --blue:#33629e; --blue-bg:#e3ecf7;
    --purple:#7a4fc9; --purple-bg:#e9defa;
    --orange:#a4761a; --orange-bg:#fbe9c8;
    --red:#c0463d; --red-bg:#f7d9d7;
  }

  .content{ padding:26px 34px 48px 34px; flex:1; max-width:1180px; }
  .page-head{ display:flex; align-items:flex-start; gap:12px; margin-bottom:8px; }
  .back-arrow{ width:30px; height:30px; display:flex; align-items:center; justify-content:center; cursor:pointer; color:var(--text-mid); flex-shrink:0; margin-top:2px; }
  .page-head-text{ flex:1; }
  .page-head-text p{ font-size:12.5px; color:var(--text-mid); margin:2px 0 0 0; }
  .new-ticket-btn{ background:var(--green-btn); color:#fff; border:none; border-radius:8px; padding:12px 20px; font-size:14px; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:8px; flex-shrink:0; }
  .new-ticket-btn:hover{ background:var(--green-btn-hover); }
  .new-ticket-btn svg{ width:16px; height:16px; }

  .restricted-banner{ display:none; background:var(--red-bg); border:1px solid #f2cfcc; color:var(--red); border-radius:10px; padding:12px 16px; font-size:12.5px; margin:18px 0; }
  .restricted-banner.visible{ display:block; }
  .restricted-banner a{ color:var(--red); font-weight:700; }

  .ticket-list{ display:flex; flex-direction:column; gap:18px; margin-top:22px; }
  .empty{ text-align:center; color:var(--text-light); font-style:italic; padding:50px 20px; background:var(--card-bg); border:1px solid var(--border); border-radius:14px; margin-top:22px; }

  .ticket-card{ background:var(--card-bg); border:1px solid var(--border); border-radius:14px; padding:20px 22px; }
  .tc-head{ display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:4px; }
  .tc-title{ font-size:15px; font-weight:700; color:var(--green-accent); margin:0; }
  .tc-sub{ font-size:11.5px; color:var(--text-light); margin-top:4px; }
  .tc-cat{ font-size:11px; color:var(--text-mid); background:var(--sage-50); border-radius:6px; padding:3px 8px; display:inline-block; margin-top:6px; }

  .badge{ font-size:11px; font-weight:700; padding:4px 12px; border-radius:20px; white-space:nowrap; flex-shrink:0; }
  .badge.open{ background:var(--tk-pending-bg); color:var(--tk-pending); }
  .badge.in_progress{ background:var(--orange-bg); color:var(--orange); }
  .badge.resolved{ background:var(--sage-100); color:var(--sage-700); }
  .badge.closed{ background:var(--tk-closed-bg); color:var(--tk-closed); }
  .tc-delay{ font-size:12.5px; color:var(--tk-soon); background:var(--tk-soon-bg); border-radius:8px; padding:8px 12px; margin-top:10px; }

  .tc-gallery{ display:flex; gap:8px; flex-wrap:wrap; margin:14px 0; }
  .tc-gallery img{ width:76px; height:76px; object-fit:cover; border-radius:8px; border:1px solid var(--border); cursor:pointer; }

  .thread{ display:flex; flex-direction:column; gap:10px; margin-top:16px; }
  .msg{ display:flex; gap:10px; align-items:flex-start; }
  .msg-avatar{ width:32px; height:32px; border-radius:50%; background:var(--green-dark); color:#fff; font-size:11.5px; font-weight:700; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
  .msg-body{ flex:1; border-radius:10px; padding:10px 14px; background:var(--sage-50); }
  .msg.admin .msg-body{ background:var(--blue-bg); }
  .msg-name{ font-size:12.5px; font-weight:700; color:var(--text-dark); }
  .msg.admin .msg-name{ color:var(--green-accent); }
  .msg-time{ font-size:10.5px; color:var(--text-light); font-weight:400; margin-left:6px; }
  .msg-text{ font-size:13px; color:var(--text-dark); margin-top:3px; line-height:1.5; }

  .reply-row{ display:flex; gap:10px; margin-top:14px; }
  .reply-row input{ flex:1; border:1px solid var(--border); border-radius:8px; padding:10px 14px; font-size:13px; font-family:var(--font-body); }
  .reply-row button{ background:var(--green-btn); color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:13px; font-weight:700; cursor:pointer; }
  .reply-row button:hover{ background:var(--green-btn-hover); }
  .reply-row button:disabled{ opacity:.6; cursor:not-allowed; }

  /* ===== Safety pop-up (emergency concern types) ===== */
  .safety-overlay{ display:none; position:fixed; inset:0; background:rgba(40,10,10,.55); z-index:400; align-items:center; justify-content:center; padding:20px; }
  .safety-overlay.open{ display:flex; }
  .safety-box{ background:#fff; border-radius:16px; width:100%; max-width:420px; max-height:90vh; overflow-y:auto; box-shadow:0 24px 60px rgba(0,0,0,.3); animation:safetyIn .3s cubic-bezier(.16,1,.3,1); }
  @keyframes safetyIn{ from{ opacity:0; transform:translateY(10px) scale(.98); } to{ opacity:1; transform:none; } }
  @media (prefers-reduced-motion:reduce){ .safety-box{ animation:none; } }
  .safety-head{ background:#b42318; color:#fff; padding:18px 22px 16px; border-radius:16px 16px 0 0; }
  .safety-head .tag{ font-size:11px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; opacity:.85; }
  .safety-head h2{ margin:4px 0 0; font-size:19px; line-height:1.25; color:#fff; }
  .safety-steps{ list-style:none; counter-reset:step; margin:0; padding:18px 22px 6px; }
  .safety-steps li{ counter-increment:step; position:relative; padding-left:34px; margin-bottom:12px; font-size:14px; line-height:1.45; color:#26302a; }
  .safety-steps li::before{ content:counter(step); position:absolute; left:0; top:-1px; width:24px; height:24px; border-radius:50%; background:#fde8e6; color:#b42318; font-size:12.5px; font-weight:700; display:flex; align-items:center; justify-content:center; }
  .safety-actions{ display:flex; flex-direction:column; gap:8px; padding:8px 22px 22px; }
  .safety-actions a, .safety-actions button{ min-height:46px; border-radius:10px; font-size:14.5px; font-weight:700; display:flex; align-items:center; justify-content:center; gap:8px; text-decoration:none; cursor:pointer; font-family:inherit; }
  .safety-actions a{ background:#b42318; color:#fff; border:none; }
  .safety-actions a svg{ width:18px; height:18px; }
  .safety-actions button{ background:#fff; color:#26302a; border:1px solid var(--border); }
  .safety-actions :focus-visible{ outline:2px solid #26302a; outline-offset:2px; }
  .success-state.emergency h2{ color:#b42318; }
  .success-safety{ text-align:left; background:#fff6f5; border:1px solid #f6d3cf; border-radius:10px; padding:12px 14px; margin:0 0 16px; font-size:13px; color:#26302a; }
  .success-safety strong{ display:block; margin-bottom:6px; color:#b42318; }
  .success-safety ul{ margin:0; padding-left:18px; line-height:1.5; }
  .success-safety a{ color:#b42318; font-weight:700; }

  /* ===== New Ticket modal ===== */
  .modal-overlay{ display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:60; align-items:center; justify-content:center; padding:20px; }
  .modal-overlay.open{ display:flex; }
  .modal-box{ background:#fff; border-radius:16px; width:100%; max-width:480px; max-height:90vh; overflow-y:auto; padding:26px 28px; }
  .modal-box h2{ font-size:19px; font-weight:700; color:var(--green-accent); margin:0 0 20px 0; }
  .fld{ margin-bottom:16px; }
  .report-privacy{ margin:-6px 0 16px; font-size:12.5px; color:var(--text-mid); }
  .tc-urgent{ font-size:11.5px; font-weight:700; color:var(--green-accent); background:var(--sage-50); border:1px solid currentColor; border-radius:6px; padding:2px 8px; display:inline-block; margin-top:6px; }
  .tc-report{ font-size:12px; color:var(--text-mid); margin-top:6px; }
  .fld label{ display:block; font-size:13px; font-weight:600; color:var(--text-dark); margin-bottom:7px; }
  .fld input, .fld select, .fld textarea{ width:100%; border:1px solid var(--border); border-radius:9px; padding:11px 14px; font-size:13.5px; font-family:var(--font-body); color:var(--text-dark); }
  .fld input[readonly]{ background:var(--sage-50); color:var(--text-mid); }
  .fld textarea{ min-height:90px; resize:vertical; }

  /* Photo grid: small square tiles, native picker feel instead of one
     big centered dropzone. Up to MAX_ATTACHMENTS, plus an "add" tile. */
  .photo-grid{ display:grid; grid-template-columns:repeat(auto-fill, minmax(76px, 1fr)); gap:10px; }
  .photo-tile{ position:relative; aspect-ratio:1; border-radius:10px; overflow:hidden; border:1px solid var(--border); background:var(--sage-50); }
  .photo-tile img{ width:100%; height:100%; object-fit:cover; display:block; }
  .photo-tile .remove-tile{ position:absolute; top:4px; right:4px; width:20px; height:20px; border-radius:50%; background:rgba(0,0,0,.65); color:#fff; border:none; font-size:13px; line-height:1; cursor:pointer; display:flex; align-items:center; justify-content:center; padding:0; }
  .photo-tile .remove-tile:hover{ background:var(--red); }
  .add-tile{ aspect-ratio:1; border:1.5px dashed var(--border); border-radius:10px; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:3px; cursor:pointer; color:var(--text-light); background:none; }
  .add-tile:hover{ border-color:var(--green-mid); color:var(--green-accent); }
  .add-tile svg{ width:18px; height:18px; }
  .add-tile span{ font-size:10.5px; font-weight:600; }
  .photo-hint{ font-size:11px; color:var(--text-light); margin-top:8px; }

  /* ML suggestion: the concern type filled in from what the tenant typed. */
  .ml-hint{ display:flex; align-items:flex-start; gap:6px; font-size:12px; color:var(--text-mid); margin:7px 0 0; line-height:1.45; }
  .ml-hint:empty{ margin:0; }
  .ml-hint svg{ width:14px; height:14px; flex-shrink:0; margin-top:1px; color:var(--green-accent); }
  .ml-hint strong{ color:var(--green-accent); }
  /* Border only (no fill), so it never reads like the readonly Room field. */
  .fld select{ transition:border-color .3s ease; }
  .fld select.ml-filled{ border-color:var(--green-accent); }
  @media (prefers-reduced-motion:reduce){ .fld select{ transition:none; } }
  /* Safety steps shown inline when the suggestion is an emergency type, so
     typing isn't interrupted by the pop-up. */
  .ml-safety{ margin-top:10px; background:#fdf1f0; border:1px solid #f2cfcc; border-radius:9px; padding:10px 13px; }
  .ml-safety strong{ display:block; font-size:12.5px; color:#b42318; margin-bottom:4px; }
  .ml-safety ol{ margin:0; padding-left:18px; font-size:12.5px; line-height:1.5; color:#26302a; }

  .modal-error{ display:none; background:var(--red-bg); border:1px solid #f2cfcc; color:var(--red); border-radius:8px; padding:10px 13px; font-size:12.5px; margin-bottom:14px; }
  .modal-error.visible{ display:block; }
  .modal-actions{ display:flex; gap:10px; margin-top:20px; }
  .modal-actions button{ flex:1; border-radius:9px; padding:12px; font-size:14px; font-weight:700; cursor:pointer; border:1px solid var(--border); }
  .modal-actions .btn-cancel{ background:#fff; color:var(--text-mid); }
  .modal-actions .btn-submit{ background:var(--green-btn); color:#fff; border-color:var(--green-btn); }
  .modal-actions .btn-submit:hover{ background:var(--green-btn-hover); }
  .modal-actions .btn-submit:disabled{ opacity:.6; cursor:not-allowed; }

  .success-state{ display:none; text-align:center; padding:10px 0; }
  .success-state.active{ display:block; }
  .success-badge{ width:64px; height:64px; margin-bottom:14px; }
  .success-state h2{ margin-bottom:8px; }
  .success-state p{ font-size:13px; color:var(--text-mid); line-height:1.6; margin:0 0 20px 0; }
  .success-state button{ background:var(--green-btn); color:#fff; border:none; border-radius:9px; padding:12px 26px; font-size:14px; font-weight:700; cursor:pointer; }
  .success-state button:hover{ background:var(--green-btn-hover); }

  .toast{ position:fixed; bottom:24px; left:50%; transform:translateX(-50%) translateY(20px); background:var(--text-dark); color:#fff; padding:12px 22px; border-radius:10px; font-size:13px; opacity:0; pointer-events:none; transition:opacity .2s cubic-bezier(.32,.72,0,1), transform .2s cubic-bezier(.32,.72,0,1); z-index:80; }
  .toast.visible{ opacity:1; transform:translateX(-50%) translateY(0); }
  .toast.error{ background:var(--red); }

  /* Lightbox for viewing a ticket-card photo full size */
  .lightbox{ display:none; position:fixed; inset:0; background:rgba(0,0,0,.8); z-index:90; align-items:center; justify-content:center; padding:30px; }
  .lightbox.open{ display:flex; }
  .lightbox img{ max-width:100%; max-height:100%; border-radius:8px; }

  @media (max-width: 700px){
    .content{ padding:20px 18px 40px 18px; }
    .page-head{ flex-wrap:wrap; }
    .new-ticket-btn{ width:100%; justify-content:center; order:3; }
    .tc-head{ flex-wrap:wrap; }
  }
</style>
@include('partials.role-tag-style')
@include('partials.ticket-style')
    <script src="{{ asset('js/heic-convert.js') }}" defer></script>
</head>
<body>
<div class="app">

  @include('partials.tenant-sidebar')

  <div class="main">
    <div class="topbar">
      <div class="hamburger-icon" id="hamburgerBtn" tabindex="0" aria-label="Toggle sidebar"><svg width="20" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg></div>
      <div class="topbar-right">
        <span class="topbar-username">{{ $tenant->full_name ?? '' }}</span>
        @include('partials.tenant-avatar')
      </div>
    </div>

    <div class="content">
      <div class="page-head">
        <div class="back-arrow" data-href="{{ route('dashboard') }}" tabindex="0"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M19 12H5M12 19l-7-7 7-7"/></svg></div>
        <div class="page-head-text">
          <h1>Tickets</h1>
          <p>Submit and manage concerns. We are here to help!</p>
        </div>
        <button class="new-ticket-btn" id="openNewTicketBtn"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>New Ticket</button>
      </div>

      <div class="restricted-banner {{ $portalRestricted ? 'visible' : '' }}">
        Ticket submission is unavailable while your account has an outstanding balance. <a href="{{ route('tenant.billing') }}">Settle your balance</a> to continue.
      </div>

      <div class="ticket-list" id="ticketList"></div>
    </div>
  </div>
</div>

<div class="modal-overlay" id="newTicketModal">
  <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="newTicketModalTitle">
    <div id="formState">
      <h2 id="newTicketModalTitle">Add New Ticket</h2>
      <div class="modal-error" id="formError"></div>

      <div class="fld">
        <label for="roomDisplay" id="roomLabel">Room</label>
        <input type="text" id="roomDisplay" value="{{ $roomNo ?? '—' }}" readonly>
      </div>

      <div class="fld">
        <label for="subjectInput">Subject</label>
        <input type="text" id="subjectInput" placeholder="Enter concern....">
      </div>

      <div class="fld">
        <label for="detailsInput">Details</label>
        <textarea id="detailsInput" placeholder="Enter details....."></textarea>
      </div>

      {{-- Below the text fields on purpose: the ML suggestion fills this in
           from what the tenant wrote, right where they are looking. --}}
      <div class="fld">
        <label for="concernType">Concern Type</label>
        <select id="concernType" aria-describedby="mlHint">
          <option value="">Select concern type...</option>
          @foreach($categories as $key => $label)
            <option value="{{ $key }}">{{ $label }}</option>
          @endforeach
        </select>
        <p class="ml-hint" id="mlHint" role="status"></p>
        <div class="ml-safety" id="mlSafety" hidden>
          <strong id="mlSafetyTitle"></strong>
          <ol id="mlSafetySteps"></ol>
        </div>
      </div>

      <div id="reportFields" hidden>
        <div class="fld">
          <label for="reportedTenantSelect">Tenant you are reporting</label>
          <select id="reportedTenantSelect">
            <option value="">Select tenant...</option>
            @foreach($reportableTenants as $t)
              <option value="{{ $t['id'] }}">{{ $t['name'] }}</option>
            @endforeach
          </select>
        </div>
        <div class="fld">
          <label for="reportReasonSelect">Reason</label>
          <select id="reportReasonSelect">
            <option value="">Select reason...</option>
            @foreach($reportReasons as $key => $label)
              <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <p class="report-privacy">Only staff will see this report. The tenant won't be told who filed it.</p>
      </div>

      <div class="fld">
        <label>Photos (optional)</label>
        <div class="photo-grid" id="photoGrid"></div>
        <div class="photo-hint" id="photoHint">Up to {{ $maxAttachments }} photos, 5MB max each.</div>
        <input type="file" id="photoInput" aria-label="Attach photos" accept=".jpg,.jpeg,.png,.webp" multiple style="display:none;">
      </div>

      <div class="modal-actions">
        <button class="btn-cancel" id="cancelTicketBtn">Cancel</button>
        <button class="btn-submit" id="submitTicketBtn">Submit</button>
      </div>
    </div>

    <div class="success-state" id="successState">
      <svg class="success-badge" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M32 2 L37.5 7.5 L45 5 L47.5 12.5 L55 15 L52.5 22.5 L58 28 L52.5 33.5 L55 41 L47.5 43.5 L45 51 L37.5 48.5 L32 54 L26.5 48.5 L19 51 L16.5 43.5 L9 41 L11.5 33.5 L6 28 L11.5 22.5 L9 15 L16.5 12.5 L19 5 L26.5 7.5 Z" fill="#5ea86a"/>
        <path d="M21 32 L28 39 L43 24" stroke="#fff" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
      </svg>
      <h2 id="successHeading">Ticket Submitted!</h2>
      <p id="successMessage">An administrator will review your ticket shortly.</p>
      <div class="success-safety" id="successSafety" hidden></div>
      <button id="successDoneBtn">Done</button>
    </div>
  </div>
</div>

<div class="safety-overlay" id="safetyModal">
  <div class="safety-box" role="alertdialog" aria-modal="true" aria-labelledby="safetyTitle" aria-describedby="safetySteps">
    <div class="safety-head">
      <div class="tag">Before you report</div>
      <h2 id="safetyTitle"></h2>
    </div>
    <ol class="safety-steps" id="safetySteps"></ol>
    <div class="safety-actions">
      <a href="tel:911"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>Call 911</a>
      <button type="button" id="safetyContinueBtn">I'm safe, continue my report</button>
    </div>
  </div>
</div>

<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Ticket attachment preview"><img id="lightboxImg" alt="Ticket attachment, full size"></div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script type="application/json" id="tickets-data">{!! json_encode($tickets) !!}</script>

<script>
(function(){
  const csrf = document.querySelector('meta[name="csrf-token"]').content;
  let tickets = JSON.parse(document.getElementById('tickets-data').textContent);
  const portalRestricted = {{ $portalRestricted ? 'true' : 'false' }};
  const MAX_ATTACHMENTS = {{ (int) $maxAttachments }};

  const $ = id => document.getElementById(id);

  document.querySelectorAll('[data-href]').forEach(el => {
    el.addEventListener('click', () => { window.location.href = el.dataset.href; });
    el.addEventListener('keydown', (e) => { if(e.key === 'Enter' || e.key === ' '){ e.preventDefault(); window.location.href = el.dataset.href; } });
  });

  const logoutBtn = $('logoutBtn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', async () => {
      const logoutRes = await fetch('/logout', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
      window.location.href = (await logoutRes.json().catch(() => ({}))).redirect || '/';
    });
  }

  const SIDEBAR_COLLAPSE_KEY = 'nestph_sidebar_collapsed';
  const hamburgerBtn = $('hamburgerBtn');
  const sidebar = $('sidebar');
  if (hamburgerBtn && sidebar) {
    if (localStorage.getItem(SIDEBAR_COLLAPSE_KEY) === '1') sidebar.classList.add('collapsed');
    hamburgerBtn.addEventListener('click', () => {
      const collapsed = sidebar.classList.toggle('collapsed');
      localStorage.setItem(SIDEBAR_COLLAPSE_KEY, collapsed ? '1' : '0');
    });
  }

  function toast(msg, isError){
    const el = $('toast');
    el.textContent = msg;
    el.classList.toggle('error', !!isError);
    el.classList.add('visible');
    setTimeout(() => el.classList.remove('visible'), 3000);
  }

  // Owner / Admin tag next to staff names (styles: partials/role-tag-style).
  const roleTag = t => t ? `<span class="role-tag role-tag-${t}">${t === 'owner' ? 'Owner' : 'Admin'}</span>` : '';

  function esc(s){
    const d = document.createElement('div');
    d.textContent = s ?? '';
    return d.innerHTML;
  }

  async function api(url, options = {}){
    const headers = Object.assign({ 'X-CSRF-TOKEN': csrf, 'Accept':'application/json' }, options.headers || {});
    const res = await fetch(url, Object.assign({}, options, { headers }));
    const body = await res.json().catch(() => ({}));
    if(!res.ok){
      throw new Error(body.message || (body.errors ? Object.values(body.errors)[0][0] : `Request failed (${res.status})`));
    }
    return body;
  }

  function initials(name){
    return (name || '?').trim().split(/\s+/).map(w => w[0]).slice(0,2).join('').toUpperCase();
  }

  $('lightbox').addEventListener('click', () => $('lightbox').classList.remove('open'));

  function renderList(){
    if(tickets.length === 0){
      $('ticketList').innerHTML = '<div class="empty">You have not submitted any tickets yet.</div>';
      return;
    }

    $('ticketList').innerHTML = tickets.map(t => `
      <div class="ticket-card" data-ticket="${t.id}">
        <div class="tc-head">
          <div>
            <h3 class="tc-title">#${String(t.id).padStart(3,'0')}: ${esc(t.title)}</h3>
            <div class="tc-sub">Submitted: ${esc(t.submitted_at)}</div>
            <span class="tc-cat">${esc(t.category_label)}</span>${['critical', 'high'].includes(t.priority) ? ` <span class="tc-urgent">Prioritized by our team</span>` : ''}
            ${t.revised_due_at ? `<div class="tc-delay"><strong>Delayed.</strong> Expected resolution: ${esc(t.revised_due_at)}${t.delay_reason ? '<br>Reason: ' + esc(t.delay_reason) : ''}</div>` : ''}
            ${t.reported_tenant_name ? `<div class="tc-report">Reported: <strong>${esc(t.reported_tenant_name)}</strong>${t.report_reason_label ? ' · ' + esc(t.report_reason_label) : ''}</div>` : ''}
          </div>
          <span class="badge ${t.status}">${esc(t.status_label)}</span>
        </div>
        ${t.attachment_urls && t.attachment_urls.length ? `
          <div class="tc-gallery">
            ${t.attachment_urls.map(u => `<img src="${u}" alt="Attachment" data-lightbox="${u}">`).join('')}
          </div>
        ` : ''}
        <div class="thread">
          ${t.messages.map(m => `
            <div class="msg ${m.is_admin ? 'admin' : ''}">
              <div class="msg-avatar">${initials(m.author)}</div>
              <div class="msg-body">
                <span class="msg-name">${esc(m.author)}${roleTag(m.author_tag)}<span class="msg-time">${esc(m.created_at)}</span></span>
                <div class="msg-text">${esc(m.message)}</div>
              </div>
            </div>
          `).join('')}
        </div>
        <div class="reply-row">
          <input type="text" placeholder="Add a reply..." aria-label="Reply to this ticket" data-reply-input="${t.id}">
          <button data-reply-submit="${t.id}">Submit</button>
        </div>
      </div>
    `).join('');

    document.querySelectorAll('[data-lightbox]').forEach(img => {
      img.addEventListener('click', () => {
        $('lightboxImg').src = img.dataset.lightbox;
        $('lightbox').classList.add('open');
      });
    });

    document.querySelectorAll('[data-reply-submit]').forEach(btn => {
      btn.addEventListener('click', async () => {
        const id = btn.dataset.replySubmit;
        const input = document.querySelector(`[data-reply-input="${id}"]`);
        const message = input.value.trim();
        if(!message) return;

        btn.disabled = true;
        try {
          const res = await api(`/my/tickets/${id}/reply`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message }),
          });
          const idx = tickets.findIndex(t => t.id === Number(id));
          if(idx !== -1) tickets[idx] = res.ticket;
          renderList();
          toast('Reply sent.');
        } catch(e){ toast(e.message, true); }
        btn.disabled = false;
      });
    });
  }

  // ===== New Ticket modal: photo grid =====
  let selectedFiles = [];

  function renderPhotoGrid(){
    const grid = $('photoGrid');
    const tiles = selectedFiles.map((entry, i) => `
      <div class="photo-tile" data-index="${i}">
        <img src="${entry.preview}" alt="">
        <button type="button" class="remove-tile" data-remove-photo="${i}">&times;</button>
      </div>
    `).join('');

    const addTile = selectedFiles.length < MAX_ATTACHMENTS ? `
      <button type="button" class="add-tile" id="addPhotoTile">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 5v14M5 12h14"/></svg>
        <span>Add photo</span>
      </button>
    ` : '';

    grid.innerHTML = tiles + addTile;

    const addBtn = $('addPhotoTile');
    if(addBtn) addBtn.addEventListener('click', () => $('photoInput').click());

    document.querySelectorAll('[data-remove-photo]').forEach(btn => {
      btn.addEventListener('click', () => {
        selectedFiles.splice(Number(btn.dataset.removePhoto), 1);
        renderPhotoGrid();
      });
    });

    $('photoHint').textContent = selectedFiles.length >= MAX_ATTACHMENTS
      ? `Maximum of ${MAX_ATTACHMENTS} photos reached.`
      : `Up to ${MAX_ATTACHMENTS} photos, 5MB max each.`;
  }

  $('photoInput').addEventListener('change', () => {
    const incoming = Array.from($('photoInput').files);
    const room = MAX_ATTACHMENTS - selectedFiles.length;

    if(incoming.length > room){
      toast(`Only ${room} more photo(s) can be added (max ${MAX_ATTACHMENTS}).`, true);
    }

    incoming.slice(0, room).forEach(file => {
      const reader = new FileReader();
      reader.onload = (e) => {
        selectedFiles.push({ file, preview: e.target.result });
        renderPhotoGrid();
      };
      reader.readAsDataURL(file);
    });

    $('photoInput').value = '';
  });

  function resetForm(){
    $('concernType').value = '';
    $('subjectInput').value = '';
    $('detailsInput').value = '';
    $('photoInput').value = '';
    selectedFiles = [];
    renderPhotoGrid();
    $('reportedTenantSelect').value = '';
    $('reportReasonSelect').value = '';
    updateReportFields();
    resetSuggestion();
    $('formError').classList.remove('visible');
    $('formState').style.display = 'block';
    $('successState').classList.remove('active');
    shownSafety.clear();
  }

  // Show the "who / why" fields only for Report a Tenant.
  function updateReportFields(){
    const category = $('concernType').value;
    const isReport = category === 'tenant_report';
    $('reportFields').hidden = !isReport;
    $('roomLabel').textContent = isReport ? 'Your room' : 'Room';
  }
  $('concernType').addEventListener('change', updateReportFields);

  // ML suggestion: as the tenant types the subject/details, a Naive Bayes
  // model on the server guesses the concern type and fills in the dropdown.
  // Once the tenant picks a type by hand, we never override it (picking
  // "Select concern type..." again hands control back to the suggestion).
  // Weak guesses are dropped on the server, so no suggestion = "not sure".
  let pickedByHand = false;
  let suggestTimer = null;
  let suggestSeq = 0;
  let lastSuggestText = '';
  let suggestedCategory = '';
  // Outline tag icon, same stroke style as the page's other icons.
  const TAG_ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>';

  // Clears the suggestion (and the type it filled in, unless the tenant chose it).
  function clearSuggestion(){
    if(!pickedByHand && suggestedCategory && $('concernType').value === suggestedCategory){
      $('concernType').value = '';
      updateReportFields();
    }
    suggestedCategory = '';
    $('mlHint').textContent = '';
    $('mlSafety').hidden = true;
    $('concernType').classList.remove('ml-filled');
  }

  function resetSuggestion(){
    suggestSeq++;
    clearTimeout(suggestTimer);
    clearSuggestion();
    pickedByHand = false;
    lastSuggestText = '';
  }

  function queueSuggestion(){
    if(pickedByHand) return;
    clearTimeout(suggestTimer);
    suggestTimer = setTimeout(fetchSuggestion, 450);
  }

  function showInlineSafety(category){
    const g = SAFETY[category];
    $('mlSafety').hidden = !g;
    if(!g) return;
    shownSafety.add(category); // seen here, so don't pop the modal for it again
    $('mlSafetyTitle').textContent = g.title;
    $('mlSafetySteps').innerHTML = g.steps.map(t => `<li>${esc(t)}</li>`).join('');
  }

  async function fetchSuggestion(){
    if(pickedByHand) return;
    const title = $('subjectInput').value.trim();
    const description = $('detailsInput').value.trim();
    const text = `${title} ${description}`.trim();
    if(text.length < 8){ // text cleared or too short: drop the old guess
      suggestSeq++;
      lastSuggestText = '';
      clearSuggestion();
      return;
    }
    if(text === lastSuggestText) return;
    lastSuggestText = text;
    const seq = ++suggestSeq;
    let res;
    try {
      res = await api('/my/tickets/suggest-category', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ title, description }),
      });
    } catch(e){ return; /* suggestion is optional; the tenant can still pick by hand */ }
    if(seq !== suggestSeq || pickedByHand) return; // stale, or tenant chose already
    if(!res.category || res.category === 'tenant_report'){ clearSuggestion(); return; }
    if(res.category === suggestedCategory) return; // same guess: don't re-announce
    suggestedCategory = res.category;
    $('concernType').value = res.category;
    $('concernType').classList.add('ml-filled');
    updateReportFields();
    $('mlHint').innerHTML = `${TAG_ICON}<span>Suggested from what you wrote: <strong>${esc(res.label)}</strong>. Not right? Pick another type.</span>`;
    showInlineSafety(res.category);
  }

  $('subjectInput').addEventListener('input', queueSuggestion);
  $('detailsInput').addEventListener('input', queueSuggestion);
  $('concernType').addEventListener('change', () => {
    clearTimeout(suggestTimer);
    suggestSeq++;
    $('mlHint').textContent = '';
    $('mlSafety').hidden = true;
    $('concernType').classList.remove('ml-filled');
    suggestedCategory = '';
    // Back to "Select concern type...": let the suggestion take over again.
    pickedByHand = $('concernType').value !== '';
    lastSuggestText = '';
    if(!pickedByHand) queueSuggestion();
  });

  // Emergency concern types: show what to do right now before the form.
  const SAFETY = @json($safetyGuidance);
  const shownSafety = new Set();
  function showSafety(category){
    const g = SAFETY[category];
    if(!g) return;
    $('safetyTitle').textContent = g.title;
    $('safetySteps').innerHTML = g.steps.map(t => `<li>${esc(t)}</li>`).join('');
    $('safetyModal').classList.add('open');
    $('safetyContinueBtn').focus();
  }
  $('concernType').addEventListener('change', e => {
    const c = e.target.value;
    if(SAFETY[c] && !shownSafety.has(c)){ shownSafety.add(c); showSafety(c); }
  });
  $('safetyContinueBtn').addEventListener('click', () => {
    $('safetyModal').classList.remove('open');
    $('subjectInput').focus();
  });

  $('openNewTicketBtn').addEventListener('click', () => {
    if(portalRestricted){
      toast('Settle your outstanding balance to submit a new ticket.', true);
      return;
    }
    resetForm();
    $('newTicketModal').classList.add('open');
  });

  $('cancelTicketBtn').addEventListener('click', () => $('newTicketModal').classList.remove('open'));
  $('newTicketModal').addEventListener('click', (e) => { if(e.target.id === 'newTicketModal') $('newTicketModal').classList.remove('open'); });

  $('submitTicketBtn').addEventListener('click', async function(){
    const category = $('concernType').value;
    const title = $('subjectInput').value.trim();
    const description = $('detailsInput').value.trim();

    function showFormError(msg){
      const el = $('formError');
      el.textContent = msg;
      el.classList.add('visible');
    }

    if(!category){ return showFormError('Please select a concern type.'); }
    if(category === 'tenant_report'){
      if(!$('reportedTenantSelect').value){ return showFormError('Please select the tenant you are reporting.'); }
      if(!$('reportReasonSelect').value){ return showFormError('Please select a reason for the report.'); }
    }
    if(!title){ return showFormError('Please enter a subject.'); }
    if(!description){ return showFormError('Please enter details about your concern.'); }

    $('formError').classList.remove('visible');
    this.disabled = true;

    const fd = new FormData();
    fd.append('category', category);
    fd.append('title', title);
    fd.append('description', description);
    if(category === 'tenant_report'){
      fd.append('reported_tenant_id', $('reportedTenantSelect').value);
      fd.append('report_reason', $('reportReasonSelect').value);
    }
    selectedFiles.forEach(entry => fd.append('attachment[]', entry.file));

    try {
      const res = await api('/my/tickets', { method: 'POST', body: fd });
      tickets.unshift(res.ticket);
      renderList();

      $('successMessage').textContent = res.message;
      const g = SAFETY[category];
      $('successState').classList.toggle('emergency', !!res.emergency);
      $('successHeading').textContent = res.emergency ? 'Emergency Reported' : 'Ticket Submitted!';
      $('successSafety').hidden = !res.emergency;
      $('successSafety').innerHTML = res.emergency
        ? `<strong>${esc(g ? g.title : 'Stay safe while you wait.')}</strong><ul>${(g ? g.steps : ['Move away from any danger.', 'Keep your phone with you.']).map(t => `<li>${esc(t)}</li>`).join('')}</ul><p style="margin:8px 0 0;">In danger? <a href="tel:911">Call 911</a>.</p>`
        : '';
      $('formState').style.display = 'none';
      $('successState').classList.add('active');
    } catch(e){ showFormError(e.message); }
    this.disabled = false;
  });

  $('successDoneBtn').addEventListener('click', () => $('newTicketModal').classList.remove('open'));

  document.addEventListener('keydown', (e) => {
    if(e.key !== 'Escape') return;
    if($('safetyModal').classList.contains('open')) $('safetyModal').classList.remove('open');
    else if($('lightbox').classList.contains('open')) $('lightbox').classList.remove('open');
    else if($('newTicketModal').classList.contains('open')) $('newTicketModal').classList.remove('open');
  });

  renderList();
})();
</script>
</body>
</html>