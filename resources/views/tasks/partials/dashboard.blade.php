{{-- Task overview above the task list. Counts come from tasks.dashboard (same visibility and
     Filters panel as the list). Clicking any number filters the list below.
     Exposes window.TaskDash.state ({bucket, department_id, priority_id}) for the DataTable ajax.
     Built from divs (not <table>) so the theme's DataTable styling does not apply. --}}
<style>
   .tdx { --tdx-border: var(--fk-list-border, rgba(120,160,255,.14)); --tdx-panel: var(--fk-list-panel, rgba(8,20,50,.58));
          --tdx-head: var(--fk-list-heading, #fff); --tdx-cell: var(--fk-list-cell, #cbd9ff); --tdx-muted: var(--fk-list-muted, #7d8fbf);
          --tdx-soft: var(--fk-list-soft, #a9bce6); --tdx-hover: rgba(127,140,170,.08); margin-bottom: 20px; }
   .tdx *, .tdx *::before, .tdx *::after { box-sizing: border-box; }

   /* header */
   .tdx-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
   .tdx-title { font-size: 16px; font-weight: 600; color: var(--tdx-head); margin: 0; line-height: 1.2; }
   .tdx-sub { font-size: 12px; color: var(--tdx-muted); margin-top: 3px; }
   .tdx-btn { font-size: 12px; font-weight: 500; color: var(--tdx-soft); background: transparent; border: 1px solid var(--tdx-border); border-radius: 8px; padding: 6px 12px; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; }
   .tdx-btn:hover { color: var(--tdx-head); border-color: var(--fk-list-border-strong, rgba(90,130,220,.28)); }
   .tdx-btn .material-icons { font-size: 16px; }

   /* KPI cards */
   .tdx-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; margin-bottom: 12px; }
   .tdx-kpi { position: relative; padding: 14px 16px 13px; border-radius: 12px; border: 1px solid var(--tdx-border); background: var(--tdx-panel); cursor: pointer; transition: border-color .15s, background .15s; user-select: none; min-width: 0; }
   .tdx-kpi:hover { background: var(--tdx-hover); }
   .tdx-kpi.is-active { border-color: var(--c); box-shadow: inset 0 0 0 1px var(--c); }
   .tdx-kpi-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
   .tdx-kpi-label { font-size: 12px; font-weight: 500; color: var(--tdx-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
   .tdx-kpi-icon { width: 30px; height: 30px; border-radius: 8px; display: grid; place-items: center; flex: none; background: color-mix(in srgb, var(--c) 16%, transparent); color: var(--c); }
   .tdx-kpi-icon .material-icons { font-size: 17px; }
   .tdx-kpi-value { font-size: 26px; font-weight: 700; color: var(--tdx-head); line-height: 1; margin-top: 8px; font-variant-numeric: tabular-nums; }
   .tdx-kpi-note { font-size: 12px; color: var(--tdx-muted); margin-top: 6px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
   .tdx-kpi-note b { color: var(--c); font-weight: 600; }

   /* panels */
   .tdx-row { display: grid; gap: 12px; margin-bottom: 12px; }
   .tdx-row.is-2-1 { grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); }
   .tdx-row.is-3-2 { grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); margin-bottom: 0; }
   .tdx-panel { border-radius: 12px; border: 1px solid var(--tdx-border); background: var(--tdx-panel); min-width: 0; display: flex; flex-direction: column; }
   .tdx-panel-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 13px 16px 11px; }
   .tdx-panel-title { font-size: 13px; font-weight: 600; color: var(--tdx-head); }
   .tdx-panel-meta { font-size: 12px; color: var(--tdx-muted); }
   .tdx-panel-body { padding: 0 16px 14px; }

   /* status breakdown */
   .tdx-stack { display: flex; height: 10px; border-radius: 6px; overflow: hidden; background: var(--tdx-hover); gap: 2px; margin: 2px 0 14px; }
   .tdx-stack > span { cursor: pointer; background: var(--c); min-width: 3px; transition: opacity .15s; }
   .tdx-stack > span:hover { opacity: .8; }
   .tdx-legend { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 4px 12px; }
   .tdx-legend-item { display: flex; align-items: center; gap: 8px; padding: 6px 8px; border-radius: 8px; cursor: pointer; font-size: 12.5px; color: var(--tdx-cell); min-width: 0; }
   .tdx-legend-item:hover { background: var(--tdx-hover); }
   .tdx-legend-item.is-active { background: color-mix(in srgb, var(--c) 14%, transparent); }
   .tdx-legend-item .tdx-name { flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
   .tdx-legend-item b { color: var(--tdx-head); font-weight: 600; font-variant-numeric: tabular-nums; }
   .tdx-legend-item small { color: var(--tdx-muted); font-size: 11px; width: 34px; text-align: right; }
   .tdx-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--c); flex: none; }

   /* priority bars */
   .tdx-bars { display: flex; flex-direction: column; gap: 4px; }
   .tdx-bar-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 4px 10px; padding: 6px 8px; border-radius: 8px; cursor: pointer; }
   .tdx-bar-row:hover { background: var(--tdx-hover); }
   .tdx-bar-row.is-active { background: color-mix(in srgb, #60a5fa 14%, transparent); }
   .tdx-bar-name { font-size: 12.5px; color: var(--tdx-cell); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
   .tdx-bar-val { font-size: 12.5px; color: var(--tdx-head); font-weight: 600; font-variant-numeric: tabular-nums; text-align: right; }
   .tdx-bar-val .tdx-od { margin-left: 6px; }
   .tdx-track { grid-column: 1 / -1; height: 6px; border-radius: 4px; background: var(--tdx-hover); overflow: hidden; display: flex; }
   .tdx-track > span { height: 100%; }

   /* grid lists (department / team) */
   .tdx-list { max-height: 320px; overflow-y: auto; overflow-x: hidden; }
   .tdx-grid { display: grid; align-items: center; column-gap: 8px; }
   .tdx-list-head { padding: 0 16px 8px; border-bottom: 1px solid var(--tdx-border); font-size: 11px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: var(--tdx-muted); }
   .tdx-list-row { padding: 9px 16px; border-bottom: 1px solid var(--tdx-border); font-size: 13px; color: var(--tdx-cell); }
   .tdx-list-row:last-child { border-bottom: 0; }
   .tdx-list-row:hover { background: var(--tdx-hover); }
   .tdx-list-row.is-active { background: color-mix(in srgb, #60a5fa 12%, transparent); }
   .tdx-num { text-align: right; font-variant-numeric: tabular-nums; }
   .tdx-dept { grid-template-columns: minmax(0, 1.7fr) repeat(5, minmax(44px, .55fr)) minmax(96px, 1.1fr); }
   .tdx-team { grid-template-columns: minmax(0, 2fr) repeat(4, minmax(44px, .6fr)); }
   .tdx-name-cell { display: flex; align-items: center; gap: 10px; min-width: 0; }
   .tdx-name-cell span.tdx-label { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
   .tdx-avatar { width: 26px; height: 26px; border-radius: 50%; display: grid; place-items: center; flex: none; font-size: 10.5px; font-weight: 700; color: #fff; background: var(--c); }
   .tdx-link { cursor: pointer; border-radius: 5px; padding: 2px 5px; margin: -2px -5px; }
   .tdx-link:hover { background: var(--tdx-hover); color: var(--tdx-head); text-decoration: underline; }
   .tdx-zero { color: var(--tdx-muted); opacity: .5; }
   .tdx-od { display: inline-block; min-width: 22px; padding: 1px 7px; border-radius: 999px; font-size: 11.5px; font-weight: 600; text-align: center; color: #ef4444; background: rgba(239, 68, 68, .14); }
   .tdx-progress { display: flex; align-items: center; justify-content: flex-end; gap: 8px; }
   .tdx-progress .tdx-track { width: 56px; height: 5px; grid-column: auto; }
   .tdx-progress small { font-size: 12px; color: var(--tdx-soft); width: 34px; text-align: right; font-variant-numeric: tabular-nums; }
   .tdx-empty { padding: 28px 16px; text-align: center; color: var(--tdx-muted); font-size: 13px; }

   /* active filters */
   .tdx-filters { display: none; flex-wrap: wrap; align-items: center; gap: 8px; margin: 0 0 12px; font-size: 12px; color: var(--fk-list-muted, #7d8fbf); }
   .tdx-filters.is-shown { display: flex; }
   .tdx-tag { display: inline-flex; align-items: center; gap: 4px; padding: 3px 4px 3px 10px; border-radius: 999px; border: 1px solid var(--fk-list-count-border, rgba(34,211,238,.38)); background: var(--fk-list-count-bg, rgba(34,211,238,.09)); color: var(--fk-list-heading, #fff); }
   .tdx-tag i { cursor: pointer; font-size: 15px; opacity: .7; border-radius: 50%; }
   .tdx-tag i:hover { opacity: 1; background: rgba(127,140,170,.2); }
   .tdx-clear { cursor: pointer; color: var(--fk-list-accent, #22d3ee); margin-left: 4px; }
   .tdx-clear:hover { text-decoration: underline; }

   .tdx-skel { height: 96px; border-radius: 12px; background: linear-gradient(90deg, var(--tdx-hover), rgba(127,140,170,.16), var(--tdx-hover)); background-size: 200% 100%; animation: tdx-shine 1.2s infinite; }
   @keyframes tdx-shine { to { background-position: -200% 0; } }

   @media (max-width: 1399px) { .tdx-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } .tdx-legend { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
   @media (max-width: 991px) { .tdx-row.is-2-1, .tdx-row.is-3-2 { grid-template-columns: 1fr; } }
   @media (max-width: 575px) { .tdx-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .tdx-dept { grid-template-columns: minmax(0, 1.5fr) repeat(5, minmax(36px, .5fr)); } .tdx-dept > :last-child { display: none; } }
</style>

<div class="tdx" id="taskDashboard">
   <div class="tdx-head">
      <div>
         <h5 class="tdx-title">Task Overview</h5>
         <div class="tdx-sub">Click any number to filter the task list below</div>
      </div>
      <button type="button" class="tdx-btn" id="tdToggle"><span class="material-icons">expand_less</span><span>Hide</span></button>
   </div>

   <div id="tdBody">
      <div class="tdx-kpis" id="tdKpis">
         @for($i = 0; $i < 6; $i++)<div class="tdx-skel"></div>@endfor
      </div>

      <div class="tdx-row is-2-1">
         <div class="tdx-panel">
            <div class="tdx-panel-head"><span class="tdx-panel-title">Status breakdown</span><span class="tdx-panel-meta" id="tdStatusMeta"></span></div>
            <div class="tdx-panel-body" id="tdStatuses"></div>
         </div>
         <div class="tdx-panel">
            <div class="tdx-panel-head"><span class="tdx-panel-title">Open tasks by priority</span><span class="tdx-panel-meta">red = overdue</span></div>
            <div class="tdx-panel-body" id="tdPriorities"></div>
         </div>
      </div>

      <div class="tdx-row is-3-2">
         <div class="tdx-panel">
            <div class="tdx-panel-head"><span class="tdx-panel-title">Department-wise</span><span class="tdx-panel-meta" id="tdDeptMeta"></span></div>
            <div class="tdx-grid tdx-dept tdx-list-head">
               <span>Department</span><span class="tdx-num">Total</span><span class="tdx-num">Open</span><span class="tdx-num">Overdue</span><span class="tdx-num">Approval</span><span class="tdx-num">Done</span><span class="tdx-num">Completion</span>
            </div>
            <div class="tdx-list" id="tdDepartments"></div>
         </div>
         <div class="tdx-panel">
            <div class="tdx-panel-head"><span class="tdx-panel-title">Team workload</span><span class="tdx-panel-meta">top 10 by open tasks</span></div>
            <div class="tdx-grid tdx-team tdx-list-head">
               <span>Assigned to</span><span class="tdx-num">Open</span><span class="tdx-num">Overdue</span><span class="tdx-num">Approval</span><span class="tdx-num">Done</span>
            </div>
            <div class="tdx-list" id="tdUsers"></div>
         </div>
      </div>
   </div>
</div>

<div class="tdx-filters" id="tdActiveFilters"></div>

<script>
(function () {
   var COLORS = {
      'Total': '#3b82f6', 'Open': '#0ea5e9', 'Overdue': '#ef4444', 'Due Today': '#f59e0b',
      'New': '#64748b', 'Assigned': '#3b82f6', 'In Progress': '#06b6d4', 'On Hold': '#f59e0b',
      'Pending Approval': '#8b5cf6', 'Completed': '#10b981', 'Cancelled': '#94a3b8'
   };
   var AVATAR = ['#3b82f6', '#8b5cf6', '#06b6d4', '#10b981', '#f59e0b', '#ec4899', '#6366f1', '#14b8a6'];
   var BUCKET_LABELS = { open: 'Open', overdue: 'Overdue', today: 'Due Today' };

   // Filters the dashboard adds on top of the Filters panel. Status lives in the panel's #status.
   var state = { bucket: '', department_id: '', priority_id: '' };
   var names = { department: {}, priority: {} };
   window.TaskDash = { state: state };

   function esc(s) {
      return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
   }
   function num(n) { return Number(n || 0).toLocaleString('en-IN'); }
   function attr(obj) { return esc(JSON.stringify(obj)); }
   function pct(part, whole) { return whole > 0 ? Math.round(part * 100 / whole) : 0; }
   function titleCase(s) { return String(s || '').replace(/\S+/g, function (w) { return w.charAt(0).toUpperCase() + w.slice(1).toLowerCase(); }); }
   function initials(s) { var p = String(s || '').trim().split(/\s+/); return ((p[0] || '').charAt(0) + (p.length > 1 ? p[p.length - 1].charAt(0) : '')).toUpperCase(); }
   function avatarColor(id) { return AVATAR[Math.abs(parseInt(id, 10) || 0) % AVATAR.length]; }

   function currentStatus() { return $('#status').val() || ''; }
   function setStatus(v) {
      $('#status').val(v || '');
      if ($.fn.selectpicker && $('#status').data('selectpicker')) $('#status').selectpicker('refresh');
   }
   function scrollToList() {
      var $f = $('#tdActiveFilters');
      if ($f.is(':visible')) $('html, body').animate({ scrollTop: $f.offset().top - 90 }, 250);
   }

   function applyFilters(next) {
      // next: {status?, bucket?, department_id?, priority_id?}; status and bucket exclude each other.
      if ('status' in next) { setStatus(next.status); if (next.status) state.bucket = ''; }
      if ('bucket' in next) { state.bucket = next.bucket || ''; if (next.bucket) setStatus(''); }
      if ('department_id' in next) state.department_id = next.department_id || '';
      if ('priority_id' in next) state.priority_id = next.priority_id || '';
      refreshActive();
      if (window.oTable) oTable.draw();
      scrollToList();
   }

   // ---------- rendering ----------
   function kpi(label, icon, value, note, filter) {
      return '<div class="tdx-kpi" style="--c:' + COLORS[label] + '" data-filter="' + attr(filter) + '">' +
         '<div class="tdx-kpi-top"><span class="tdx-kpi-label">' + label + '</span>' +
         '<span class="tdx-kpi-icon"><span class="material-icons">' + icon + '</span></span></div>' +
         '<div class="tdx-kpi-value">' + num(value) + '</div>' +
         '<div class="tdx-kpi-note">' + note + '</div></div>';
   }

   function numCell(value, filter, overdue) {
      if (!value) return '<span class="tdx-num tdx-zero">–</span>';
      var inner = overdue ? '<span class="tdx-od">' + num(value) + '</span>' : num(value);
      return '<span class="tdx-num"><span class="tdx-link" data-filter="' + attr(filter) + '">' + inner + '</span></span>';
   }

   function render(data) {
      var t = data.totals;
      var closedBase = t.total - t.cancelled;

      $('#tdKpis').html(
         kpi('Total', 'assignment', t.total, 'All tasks you can see', { status: '', bucket: '' }) +
         kpi('Open', 'pending_actions', t.open, '<b>' + num(t.in_progress) + '</b> in progress · ' + num(t.on_hold) + ' on hold', { bucket: 'open' }) +
         kpi('Overdue', 'error_outline', t.overdue, t.open ? '<b>' + pct(t.overdue, t.open) + '%</b> of open tasks' : 'Nothing open', { bucket: 'overdue' }) +
         kpi('Due Today', 'event', t.today, 'Open, due today', { bucket: 'today' }) +
         kpi('Pending Approval', 'fact_check', t.pending_approval, 'Waiting for sign-off', { status: 'Pending Approval' }) +
         kpi('Completed', 'task_alt', t.completed, '<b>' + pct(t.completed, closedBase) + '%</b> completion rate', { status: 'Completed' })
      );

      // Status breakdown: one stacked bar + legend
      $('#tdStatusMeta').text(num(t.total) + ' tasks');
      var stack = data.statuses.filter(function (s) { return s.count > 0; }).map(function (s) {
         return '<span style="--c:' + COLORS[s.name] + ';flex:' + s.count + '" title="' + esc(s.name + ': ' + s.count) + '" data-filter="' + attr({ status: s.name }) + '"></span>';
      }).join('');
      var legend = data.statuses.map(function (s) {
         return '<div class="tdx-legend-item" style="--c:' + COLORS[s.name] + '" data-filter="' + attr({ status: s.name }) + '" data-status="' + esc(s.name) + '">' +
            '<span class="tdx-dot"></span><span class="tdx-name">' + esc(s.name) + '</span><b>' + num(s.count) + '</b><small>' + pct(s.count, t.total) + '%</small></div>';
      }).join('');
      $('#tdStatuses').html('<div class="tdx-stack">' + stack + '</div><div class="tdx-legend">' + legend + '</div>');

      // Open by priority
      names.priority = {};
      var maxOpen = Math.max.apply(null, data.priorities.map(function (p) { return p.open; }).concat([1]));
      var prioRows = data.priorities.filter(function (p) { return p.open > 0; }).map(function (p) {
         names.priority[p.id] = p.name;
         var onTime = p.open - p.overdue;
         return '<div class="tdx-bar-row" data-filter="' + attr({ priority_id: String(p.id), bucket: 'open' }) + '" data-priority="' + esc(p.id) + '">' +
            '<span class="tdx-bar-name">' + esc(p.name) + '</span>' +
            '<span class="tdx-bar-val">' + num(p.open) + (p.overdue ? '<span class="tdx-od">' + num(p.overdue) + '</span>' : '') + '</span>' +
            '<span class="tdx-track"><span style="width:' + pct(onTime, maxOpen) + '%;background:#3b82f6"></span><span style="width:' + pct(p.overdue, maxOpen) + '%;background:#ef4444"></span></span></div>';
      }).join('');
      data.priorities.forEach(function (p) { names.priority[p.id] = p.name; });
      $('#tdPriorities').html(prioRows ? '<div class="tdx-bars">' + prioRows + '</div>' : '<div class="tdx-empty">No open tasks</div>');

      // Department-wise
      names.department = {};
      $('#tdDeptMeta').text(data.departments.length + ' department' + (data.departments.length === 1 ? '' : 's'));
      var deptRows = data.departments.map(function (d) {
         names.department[d.id] = d.name;
         var id = String(d.id), done = pct(d.completed, d.total - d.cancelled);
         return '<div class="tdx-grid tdx-dept tdx-list-row" data-dept="' + esc(id) + '">' +
            '<span class="tdx-name-cell"><span class="tdx-link tdx-label" data-filter="' + attr({ department_id: id, status: '', bucket: '' }) + '">' + esc(d.name) + '</span></span>' +
            numCell(d.total, { department_id: id, status: '', bucket: '' }) +
            numCell(d.open, { department_id: id, bucket: 'open' }) +
            numCell(d.overdue, { department_id: id, bucket: 'overdue' }, true) +
            numCell(d.pending_approval, { department_id: id, status: 'Pending Approval' }) +
            numCell(d.completed, { department_id: id, status: 'Completed' }) +
            '<span class="tdx-progress"><span class="tdx-track"><span style="width:' + done + '%;background:#10b981"></span></span><small>' + done + '%</small></span></div>';
      }).join('');
      $('#tdDepartments').html(deptRows || '<div class="tdx-empty">No tasks yet</div>');

      // Team workload
      var userRows = data.users.map(function (u) {
         var f = { user_id: String(u.id) };
         return '<div class="tdx-grid tdx-team tdx-list-row" data-user-row="' + u.id + '">' +
            '<span class="tdx-name-cell"><span class="tdx-avatar" style="--c:' + avatarColor(u.id) + '">' + esc(initials(u.name)) + '</span>' +
            '<span class="tdx-link tdx-label" data-user="' + attr($.extend({ status: '', bucket: '' }, f)) + '">' + esc(titleCase(u.name)) + '</span></span>' +
            userCell(u.open, $.extend({ bucket: 'open' }, f)) +
            userCell(u.overdue, $.extend({ bucket: 'overdue' }, f), true) +
            userCell(u.pending_approval, $.extend({ status: 'Pending Approval' }, f)) +
            userCell(u.completed, $.extend({ status: 'Completed' }, f)) + '</div>';
      }).join('');
      $('#tdUsers').html(userRows || '<div class="tdx-empty">No assigned tasks</div>');

      refreshActive();
      if (window.oTable) oTable.columns.adjust();
   }

   function userCell(value, filter, overdue) {
      if (!value) return '<span class="tdx-num tdx-zero">–</span>';
      var inner = overdue ? '<span class="tdx-od">' + num(value) + '</span>' : num(value);
      return '<span class="tdx-num"><span class="tdx-link" data-user="' + attr(filter) + '">' + inner + '</span></span>';
   }

   function refreshActive() {
      var tags = [], st = currentStatus(), user = $('#user_id').val() || '';
      if (state.department_id) tags.push(['department_id', 'Department: ' + (names.department[state.department_id] || state.department_id)]);
      if (state.priority_id) tags.push(['priority_id', 'Priority: ' + (names.priority[state.priority_id] || state.priority_id)]);
      if (state.bucket) tags.push(['bucket', BUCKET_LABELS[state.bucket]]);
      if (st) tags.push(['status', 'Status: ' + st]);
      if (user) tags.push(['user_id', 'Assigned to: ' + $.trim($('#user_id option:selected').text())]);

      $('#tdActiveFilters').toggleClass('is-shown', tags.length > 0).html(tags.length
         ? '<span>Filtered by</span>' + tags.map(function (t) { return '<span class="tdx-tag">' + esc(t[1]) + '<i class="material-icons" data-clear="' + t[0] + '" title="Remove">close</i></span>'; }).join('') +
           '<span class="tdx-clear" data-clear="all">Clear all</span>'
         : '');

      // Highlight what is currently applied.
      $('#tdKpis .tdx-kpi').each(function () {
         var f = $(this).data('filter');
         var on = f.bucket ? state.bucket === f.bucket : (f.status ? st === f.status : (!st && !state.bucket));
         $(this).toggleClass('is-active', on);
      });
      $('#tdStatuses .tdx-legend-item').each(function () { $(this).toggleClass('is-active', $(this).data('status') === st); });
      $('#tdPriorities .tdx-bar-row').each(function () { $(this).toggleClass('is-active', String($(this).data('priority')) === String(state.priority_id)); });
      $('#tdDepartments .tdx-list-row').each(function () { $(this).toggleClass('is-active', String($(this).data('dept')) === String(state.department_id)); });
      $('#tdUsers .tdx-list-row').each(function () { $(this).toggleClass('is-active', String($(this).data('user-row')) === String(user)); });
   }

   // ---------- data ----------
   var xhr = null;
   function load() {
      if (xhr) xhr.abort();
      xhr = $.get(@json(route('tasks.dashboard')), {
         user_id: $('#user_id').val(),
         start_date: $('#start_date').val(),
         end_date: $('#end_date').val()
      }).done(render).fail(function (x) {
         if (x.statusText !== 'abort') $('#tdKpis').html('<div class="tdx-empty" style="grid-column:1/-1">Could not load the task overview. Please refresh the page.</div>');
      });
   }

   $(function () {
      load();
      // The Filters panel changes the counts (assigned user, date range).
      $('#user_id, #start_date, #end_date').on('change', load);
      $('#user_id').on('change', refreshActive);
      $('#status').on('change', function () { if (currentStatus()) state.bucket = ''; refreshActive(); });

      $('#taskDashboard').on('click', '[data-filter]', function (e) {
         e.stopPropagation();
         applyFilters($(this).data('filter'));
      });
      // Team workload: pick the user in the Filters panel (its change handler redraws the list).
      $('#taskDashboard').on('click', '[data-user]', function (e) {
         e.stopPropagation();
         var f = $(this).data('user');
         if ('status' in f) setStatus(f.status);
         state.bucket = f.status ? '' : (f.bucket || '');
         $('#user_id').val(f.user_id).trigger('change');
         refreshActive();
         scrollToList();
      });
      $('#tdActiveFilters').on('click', '[data-clear]', function () {
         var what = $(this).data('clear');
         var userChanged = false;
         if (what === 'all') {
            state.bucket = state.department_id = state.priority_id = '';
            setStatus('');
            if ($('#user_id').val()) { $('#user_id').val('').trigger('change'); userChanged = true; }
         } else if (what === 'user_id') {
            $('#user_id').val('').trigger('change'); userChanged = true;
         } else if (what === 'status') {
            setStatus('');
         } else {
            state[what] = '';
         }
         refreshActive();
         if (!userChanged && window.oTable) oTable.draw();
      });

      function setHidden(h) {
         $('#tdBody').toggle(!h);
         $('#tdToggle .material-icons').text(h ? 'expand_more' : 'expand_less');
         $('#tdToggle span:last').text(h ? 'Show overview' : 'Hide');
         localStorage.setItem('taskDashHidden', h ? '1' : '0');
         if (window.oTable) setTimeout(function () { oTable.columns.adjust(); }, 50);
      }
      setHidden(localStorage.getItem('taskDashHidden') === '1');
      $('#tdToggle').on('click', function () { setHidden($('#tdBody').is(':visible')); });
   });
})();
</script>
