{{-- Task dashboard above the task list. Counts come from tasks.dashboard (same visibility and
     Filters panel as the list). Clicking any count filters the list below.
     Exposes window.TaskDash.state ({bucket, department_id, priority_id}) for the DataTable ajax. --}}
<style>
   .td-dash { margin-bottom: 18px; }
   .td-dash-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; }
   .td-dash-title { font-size: 13px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--fk-list-muted, #7d8fbf); display: flex; align-items: center; gap: 6px; }
   .td-dash-title .material-icons { font-size: 18px; }
   .td-dash-toggle { cursor: pointer; font-size: 12px; color: var(--fk-list-soft, #a9bce6); background: transparent; border: 1px solid var(--fk-list-border, rgba(120,160,255,.14)); border-radius: 8px; padding: 4px 10px; }
   .td-dash-toggle:hover { color: #fff; }

   .td-kpis { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
   .td-kpi { cursor: pointer; padding: 14px 16px; border-radius: 14px; border: 1px solid var(--fk-list-border, rgba(120,160,255,.14)); background: var(--fk-list-panel, rgba(8,20,50,.58)); border-top: 3px solid var(--td-c, #60a5fa); transition: transform .12s, box-shadow .12s; user-select: none; }
   .td-kpi:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(0,0,0,.25); }
   .td-kpi.is-active { box-shadow: 0 0 0 2px var(--td-c, #60a5fa); }
   .td-kpi-label { font-size: 11px; letter-spacing: .08em; text-transform: uppercase; color: var(--fk-list-muted, #7d8fbf); display: flex; align-items: center; gap: 6px; white-space: nowrap; }
   .td-kpi-label .material-icons { font-size: 16px; color: var(--td-c, #60a5fa); }
   .td-kpi-value { font-size: 26px; font-weight: 700; margin-top: 6px; color: var(--fk-list-heading, #fff); line-height: 1.1; }
   .td-kpi-note { font-size: 12px; margin-top: 3px; color: var(--fk-list-soft, #a9bce6); white-space: nowrap; }

   .td-strip { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 14px; }
   .td-strip-label { font-size: 11px; letter-spacing: .08em; text-transform: uppercase; color: var(--fk-list-muted, #7d8fbf); margin-right: 4px; }
   .td-chip { cursor: pointer; display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 999px; font-size: 12px; color: var(--fk-list-cell, #cbd9ff); border: 1px solid var(--fk-list-border, rgba(120,160,255,.14)); background: var(--fk-list-panel, rgba(8,20,50,.58)); user-select: none; }
   .td-chip b { color: #fff; }
   .td-chip:hover, .td-chip.is-active { border-color: var(--td-c, #60a5fa); }
   .td-chip.is-active { background: rgba(96,165,250,.15); }
   .td-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--td-c, #60a5fa); }

   .td-panels { display: grid; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); gap: 14px; }
   .td-panel { border-radius: 14px; border: 1px solid var(--fk-list-border, rgba(120,160,255,.14)); background: var(--fk-list-panel, rgba(8,20,50,.58)); overflow: hidden; }
   .td-panel-title { padding: 12px 16px; font-size: 12px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--fk-list-muted, #7d8fbf); border-bottom: 1px solid var(--fk-list-border, rgba(120,160,255,.14)); display: flex; align-items: center; gap: 6px; }
   .td-panel-title .material-icons { font-size: 16px; }
   .td-panel-scroll { overflow-x: auto; max-height: 330px; overflow-y: auto; }
   body .td-dash table.td-table { width: 100% !important; margin: 0 !important; border-collapse: collapse !important; background: transparent !important; }
   body .td-dash table.td-table th { position: sticky; top: 0; background: var(--fk-list-panel-solid, #0b1636) !important; color: var(--fk-list-head-text, #8798ca) !important; font-size: 10.5px !important; font-weight: 600 !important; letter-spacing: .07em; text-transform: uppercase; padding: 9px 12px !important; border: 0 !important; border-bottom: 1px solid var(--fk-list-border, rgba(120,160,255,.14)) !important; white-space: nowrap; text-align: right; }
   body .td-dash table.td-table td { padding: 8px 12px !important; background: transparent !important; color: var(--fk-list-cell, #cbd9ff) !important; font-size: 13px !important; border: 0 !important; border-bottom: 1px solid var(--fk-list-border, rgba(120,160,255,.08)) !important; white-space: nowrap; text-align: right; height: auto !important; }
   body .td-dash table.td-table th:first-child, body .td-dash table.td-table td:first-child { text-align: left; }
   body .td-dash table.td-table tbody tr:hover td { background: var(--fk-list-row, rgba(13,28,64,.62)) !important; }
   body .td-dash table.td-table tr.is-active td { background: rgba(96,165,250,.12) !important; }
   .td-link { cursor: pointer; border-radius: 6px; padding: 2px 6px; }
   .td-link:hover { background: rgba(255,255,255,.08); color: #fff; }
   .td-zero { opacity: .35; }
   .td-red { color: #f87171 !important; font-weight: 600; }
   .td-bar { height: 6px; width: 70px; display: inline-block; background: rgba(255,255,255,.08); border-radius: 4px; overflow: hidden; vertical-align: middle; margin-left: 6px; }
   .td-bar > span { display: block; height: 100%; background: #34d399; }

   .td-active-filters { display: none; flex-wrap: wrap; align-items: center; gap: 8px; margin: 2px 0 12px; font-size: 12px; color: var(--fk-list-soft, #a9bce6); }
   .td-active-filters.is-shown { display: flex; }
   .td-filter-tag { display: inline-flex; align-items: center; gap: 6px; padding: 4px 6px 4px 10px; border-radius: 999px; background: rgba(96,165,250,.15); border: 1px solid rgba(96,165,250,.4); color: #fff; }
   .td-filter-tag i { cursor: pointer; font-size: 15px; opacity: .8; }
   .td-filter-tag i:hover { opacity: 1; }
   .td-clear { cursor: pointer; text-decoration: underline; }
   .td-empty { padding: 24px 16px; text-align: center; color: var(--fk-list-muted, #7d8fbf); font-size: 13px; }

   @media (max-width: 1399px) { .td-kpis { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
   @media (max-width: 991px) { .td-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .td-panels { grid-template-columns: 1fr; } }
</style>

<div class="td-dash" id="taskDashboard">
   <div class="td-dash-head">
      <div class="td-dash-title"><span class="material-icons">insights</span>Task Dashboard</div>
      <button type="button" class="td-dash-toggle" id="tdToggle">Hide</button>
   </div>

   <div id="tdBody">
      <div class="td-kpis" id="tdKpis"></div>

      <div class="td-strip" id="tdStatuses"></div>
      <div class="td-strip" id="tdPriorities"></div>

      <div class="td-panels">
         <div class="td-panel">
            <div class="td-panel-title"><span class="material-icons">apartment</span>Department-wise</div>
            <div class="td-panel-scroll"><table class="td-table" id="tdDepartments"></table></div>
         </div>
         <div class="td-panel">
            <div class="td-panel-title"><span class="material-icons">groups</span>Team workload (top 10 by open tasks)</div>
            <div class="td-panel-scroll"><table class="td-table" id="tdUsers"></table></div>
         </div>
      </div>
   </div>
</div>

<div class="td-active-filters" id="tdActiveFilters"></div>

<script>
(function () {
   var COLORS = {
      'Total': '#60a5fa', 'Open': '#60a5fa', 'Overdue': '#f87171', 'Due Today': '#f59e0b',
      'New': '#38bdf8', 'Assigned': '#60a5fa', 'In Progress': '#22d3ee', 'On Hold': '#fbbf24',
      'Pending Approval': '#a78bfa', 'Completed': '#34d399', 'Cancelled': '#94a3b8'
   };
   var BUCKET_LABELS = { open: 'Open', overdue: 'Overdue', today: 'Due Today' };

   // Filters the dashboard adds on top of the Filters panel. Status lives in the panel's #status.
   var state = { bucket: '', department_id: '', priority_id: '' };
   var names = { department: {}, priority: {} };
   window.TaskDash = { state: state };

   function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
   function num(n) { return Number(n || 0).toLocaleString('en-IN'); }

   function currentStatus() { return $('#status').val() || ''; }
   function setStatus(v) {
      $('#status').val(v || '');
      if ($.fn.selectpicker && $('#status').data('selectpicker')) $('#status').selectpicker('refresh');
   }

   function applyFilters(next) {
      // next: {status?, bucket?, department_id?, priority_id?}; status and bucket exclude each other.
      if ('status' in next) { setStatus(next.status); if (next.status) state.bucket = ''; }
      if ('bucket' in next) { state.bucket = next.bucket || ''; if (next.bucket) setStatus(''); }
      if ('department_id' in next) state.department_id = next.department_id || '';
      if ('priority_id' in next) state.priority_id = next.priority_id || '';
      refreshActive();
      if (window.oTable) oTable.draw();
      var tbl = document.getElementById('gettasks');
      if (tbl) $('html, body').animate({ scrollTop: $('#tdActiveFilters').offset().top - 90 }, 250);
   }

   // ---------- rendering ----------
   function kpi(label, icon, value, note, filter, active) {
      return '<div class="td-kpi' + (active ? ' is-active' : '') + '" style="--td-c:' + COLORS[label] + '" data-filter=\'' + JSON.stringify(filter) + '\'>' +
         '<div class="td-kpi-label"><span class="material-icons">' + icon + '</span>' + label + '</div>' +
         '<div class="td-kpi-value">' + num(value) + '</div>' +
         '<div class="td-kpi-note">' + note + '</div></div>';
   }

   function render(data) {
      var t = data.totals, st = currentStatus();
      var doneBase = t.total - t.cancelled;
      var donePct = doneBase > 0 ? Math.round(t.completed * 100 / doneBase) : 0;

      $('#tdKpis').html(
         kpi('Total', 'assignment', t.total, 'all visible tasks', { status: '', bucket: '' }, !st && !state.bucket) +
         kpi('Open', 'pending_actions', t.open, num(t.in_progress) + ' in progress', { bucket: 'open' }, state.bucket === 'open') +
         kpi('Overdue', 'warning', t.overdue, 'past due, not done', { bucket: 'overdue' }, state.bucket === 'overdue') +
         kpi('Due Today', 'today', t.today, 'open, due today', { bucket: 'today' }, state.bucket === 'today') +
         kpi('Pending Approval', 'fact_check', t.pending_approval, 'waiting for approval', { status: 'Pending Approval' }, st === 'Pending Approval') +
         kpi('Completed', 'task_alt', t.completed, donePct + '% completion', { status: 'Completed' }, st === 'Completed') +
         kpi('Cancelled', 'cancel', t.cancelled, 'closed without work', { status: 'Cancelled' }, st === 'Cancelled')
      );

      $('#tdStatuses').html('<span class="td-strip-label">By status</span>' + data.statuses.map(function (s) {
         return '<span class="td-chip' + (st === s.name ? ' is-active' : '') + '" style="--td-c:' + COLORS[s.name] + '" data-filter=\'' + JSON.stringify({ status: s.name }) + '\'>' +
            '<span class="td-dot"></span>' + esc(s.name) + ' <b>' + num(s.count) + '</b></span>';
      }).join(''));

      names.priority = {};
      $('#tdPriorities').html(data.priorities.length ? '<span class="td-strip-label">Open by priority</span>' + data.priorities.map(function (p) {
         names.priority[p.id] = p.name;
         return '<span class="td-chip' + (String(state.priority_id) === String(p.id) ? ' is-active' : '') + '" data-filter=\'' + JSON.stringify({ priority_id: String(p.id), bucket: 'open' }) + '\'>' +
            esc(p.name) + ' <b>' + num(p.open) + '</b>' + (p.overdue ? ' <span class="td-red">(' + num(p.overdue) + ' overdue)</span>' : '') + '</span>';
      }).join('') : '');

      // Department-wise
      names.department = {};
      var cell = function (value, filter, cls) {
         if (!value) return '<td><span class="td-zero">0</span></td>';
         return '<td><span class="td-link ' + (cls || '') + '" data-filter=\'' + JSON.stringify(filter) + '\'>' + num(value) + '</span></td>';
      };
      var deptRows = data.departments.map(function (d) {
         names.department[d.id] = d.name;
         var id = String(d.id), base = d.total - d.cancelled;
         var pct = base > 0 ? Math.round(d.completed * 100 / base) : 0;
         return '<tr class="' + (String(state.department_id) === id ? 'is-active' : '') + '">' +
            '<td><span class="td-link" data-filter=\'' + JSON.stringify({ department_id: id, status: '', bucket: '' }) + '\'>' + esc(d.name) + '</span></td>' +
            cell(d.total, { department_id: id, status: '', bucket: '' }) +
            cell(d.open, { department_id: id, bucket: 'open' }) +
            cell(d.overdue, { department_id: id, bucket: 'overdue' }, 'td-red') +
            cell(d.pending_approval, { department_id: id, status: 'Pending Approval' }) +
            cell(d.completed, { department_id: id, status: 'Completed' }) +
            '<td>' + pct + '%<span class="td-bar"><span style="width:' + pct + '%"></span></span></td></tr>';
      }).join('');
      $('#tdDepartments').html(deptRows
         ? '<thead><tr><th>Department</th><th>Total</th><th>Open</th><th>Overdue</th><th>Approval</th><th>Completed</th><th>Done</th></tr></thead><tbody>' + deptRows + '</tbody>'
         : '<tbody><tr><td class="td-empty">No tasks</td></tr></tbody>');

      // Team workload
      var userRows = data.users.map(function (u) {
         var f = { user_id: String(u.id) };
         return '<tr class="' + ($('#user_id').val() === String(u.id) ? 'is-active' : '') + '">' +
            '<td><span class="td-link" data-user=\'' + JSON.stringify($.extend({ status: '', bucket: '' }, f)) + '\'>' + esc(u.name) + '</span></td>' +
            userCell(u.open, $.extend({ bucket: 'open' }, f)) +
            userCell(u.overdue, $.extend({ bucket: 'overdue' }, f), 'td-red') +
            userCell(u.pending_approval, $.extend({ status: 'Pending Approval' }, f)) +
            userCell(u.completed, $.extend({ status: 'Completed' }, f)) + '</tr>';
      }).join('');
      $('#tdUsers').html(userRows
         ? '<thead><tr><th>Assigned to</th><th>Open</th><th>Overdue</th><th>Approval</th><th>Completed</th></tr></thead><tbody>' + userRows + '</tbody>'
         : '<tbody><tr><td class="td-empty">No assigned tasks</td></tr></tbody>');

      refreshActive();
      if (window.oTable) oTable.columns.adjust();
   }

   function userCell(value, filter, cls) {
      if (!value) return '<td><span class="td-zero">0</span></td>';
      return '<td><span class="td-link ' + (cls || '') + '" data-user=\'' + JSON.stringify(filter) + '\'>' + num(value) + '</span></td>';
   }

   function refreshActive() {
      var tags = [], st = currentStatus();
      if (state.department_id) tags.push(['department_id', 'Department: ' + (names.department[state.department_id] || state.department_id)]);
      if (state.priority_id) tags.push(['priority_id', 'Priority: ' + (names.priority[state.priority_id] || state.priority_id)]);
      if (state.bucket) tags.push(['bucket', BUCKET_LABELS[state.bucket]]);
      if (st) tags.push(['status', 'Status: ' + st]);
      if ($('#user_id').val()) tags.push(['user_id', 'Assigned to: ' + $('#user_id option:selected').text()]);

      $('#tdActiveFilters').toggleClass('is-shown', tags.length > 0).html(tags.length
         ? 'Showing: ' + tags.map(function (t) { return '<span class="td-filter-tag">' + esc(t[1]) + ' <i class="material-icons" data-clear="' + t[0] + '">close</i></span>'; }).join('') +
           ' <span class="td-clear" data-clear="all">Clear all</span>'
         : '');

      // Highlight the matching cards / chips / rows without refetching.
      $('#tdKpis .td-kpi').each(function () {
         var f = $(this).data('filter');
         var on = f.bucket ? state.bucket === f.bucket : (f.status ? st === f.status : (!st && !state.bucket));
         $(this).toggleClass('is-active', on);
      });
      $('#tdStatuses .td-chip').each(function () { $(this).toggleClass('is-active', $(this).data('filter').status === st); });
      $('#tdPriorities .td-chip').each(function () { $(this).toggleClass('is-active', $(this).data('filter').priority_id === String(state.priority_id)); });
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
         if (x.statusText !== 'abort') $('#tdKpis').html('<div class="td-empty">Could not load the dashboard.</div>');
      });
   }

   $(function () {
      load();
      // The Filters panel changes the counts (assigned user, date range).
      $('#user_id, #start_date, #end_date').on('change', load);
      $('#status').on('change', function () { if (currentStatus()) state.bucket = ''; refreshActive(); });

      $('#taskDashboard').on('click', '[data-filter]', function () {
         applyFilters($(this).data('filter'));
      });
      // Team workload: pick the user in the Filters panel (its change handler redraws the list).
      $('#taskDashboard').on('click', '[data-user]', function () {
         var f = $(this).data('user');
         if ('status' in f) setStatus(f.status);
         state.bucket = f.bucket || '';
         if (f.status) state.bucket = '';
         $('#user_id').val(f.user_id).trigger('change');
         refreshActive();
         $('html, body').animate({ scrollTop: $('#tdActiveFilters').offset().top - 90 }, 250);
      });
      $('#tdActiveFilters').on('click', '[data-clear]', function () {
         var what = $(this).data('clear');
         if (what === 'all') {
            state.bucket = state.department_id = state.priority_id = '';
            setStatus('');
            if ($('#user_id').val()) { $('#user_id').val('').trigger('change'); }
         } else if (what === 'user_id') {
            $('#user_id').val('').trigger('change');
         } else if (what === 'status') {
            setStatus('');
         } else {
            state[what] = '';
         }
         refreshActive();
         if (window.oTable) oTable.draw();
      });

      var hidden = localStorage.getItem('taskDashHidden') === '1';
      function setHidden(h) {
         $('#tdBody').toggle(!h);
         $('#tdToggle').text(h ? 'Show' : 'Hide');
         localStorage.setItem('taskDashHidden', h ? '1' : '0');
         if (window.oTable) setTimeout(function () { oTable.columns.adjust(); }, 50);
      }
      setHidden(hidden);
      $('#tdToggle').on('click', function () { setHidden($('#tdBody').is(':visible')); });
   });
})();
</script>
