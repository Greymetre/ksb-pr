<x-app-layout>
  @include('odoo_sync.partials.assets')

  <div class="os-page">
    <div class="os-head">
      <div>
        <div class="os-breadcrumb">Odoo Sync › <b>Employee Master Odoo</b></div>
        <h1 class="os-title"><span class="material-icons">badge</span>Employee Master Odoo</h1>
        <p class="os-subtitle">Employees Odoo sends with "Sync to FieldKonnect", refreshed by ID. An employee is linked to a FieldKonnect user by Odoo ID, else employee code, else work email. Only the user's Odoo ID and Odoo code are saved; Odoo never creates or edits a user.</p>
      </div>
      <div class="os-head-actions">
        <select id="osLinkFilter" class="os-select" title="Filter table">
          <option value="">All employees</option>
          <option value="linked">Linked</option>
          <option value="unlinked">Not linked</option>
        </select>
        <button type="button" class="os-btn" id="osSyncNow"><span class="material-icons">sync</span><span class="os-btn-label">Sync now</span></button>
      </div>
    </div>

    <div class="os-stats is-3">
      <div class="os-stat">
        <div class="os-stat-label"><span class="material-icons">schedule</span>Last sync</div>
        <div class="os-stat-value is-small">{{ $lastRun ? \Carbon\Carbon::parse($lastRun->created_at)->diffForHumans() : 'Not synced yet' }}</div>
        <div class="os-stat-note {{ $lastRun && $lastRun->status_code >= 300 ? 'is-danger' : '' }}">
          @if($lastRun)
            {{ \Carbon\Carbon::parse($lastRun->created_at)->format('d M Y, h:i A') }} · {{ $lastRun->method === 'RECEIVE' ? 'pushed by Odoo' : 'pulled by ID' }} · {{ $lastRun->status_code === 502 ? 'Odoo call failed, see Sync Overview' : 'HTTP ' . $lastRun->status_code }}
          @else
            Waiting for Odoo to push employees
          @endif
        </div>
      </div>
      <div class="os-stat">
        <div class="os-stat-label"><span class="material-icons">badge</span>Employees</div>
        <div class="os-stat-value">{{ number_format($counts['total']) }}</div>
        <div class="os-stat-note">{{ number_format($counts['active']) }} active</div>
      </div>
      <div class="os-stat">
        <div class="os-stat-label"><span class="material-icons">link_off</span>Not linked</div>
        <div class="os-stat-value">{{ number_format($counts['unlinked']) }}</div>
        <div class="os-stat-note {{ $counts['unlinked'] > 0 ? 'is-warning' : '' }}">No FieldKonnect user with the same Odoo ID, employee code or work email</div>
      </div>
    </div>

    <p class="os-pane-note">Click an Odoo ID to copy it. Sync now refreshes the employees already listed here; new ones come from Odoo's push. Sync history and errors are on <a href="{{ route('odoo_sync.index') }}">Sync Overview</a>.</p>
    <div class="os-table-wrap">
      <div class="os-table-scroll">
        <table id="osEmployeesTable" class="os-table">
          <thead><tr><th>Odoo Employee ID</th><th>Odoo Code</th><th>Employee</th><th>Phone</th><th>Department</th><th>Manager</th><th>FieldKonnect user</th><th>Status</th><th>Odoo updated</th><th>Synced</th></tr></thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
  </div>

  <script type="text/javascript">
    $(function() {
      var table = $('#osEmployeesTable').DataTable($.extend({}, window.osDataTableDefaults, {
        order: [[2, 'asc']],
        ajax: {
          url: "{{ route('odoo_sync.employees_data') }}",
          data: function(d) { d.link = $('#osLinkFilter').val(); }
        },
        columns: window.osPreserveCase([
          { data: 'employee_odoo_id', name: 'oe.employee_odoo_id' },
          { data: 'employee_code', name: 'oe.employee_code' },
          { data: 'name', name: 'oe.name' },
          { data: 'phone', name: 'oe.mobile_phone' },
          { data: 'department', name: 'oe.department' },
          { data: 'manager_name', name: 'oe.manager_name' },
          { data: 'linked', name: 'u.name' },
          { data: 'status', name: 'oe.active', searchable: false },
          { data: 'odoo_updated_at', name: 'oe.odoo_updated_at', searchable: false },
          { data: 'updated_at', name: 'oe.updated_at', searchable: false }
        ])
      }));

      $('#osLinkFilter').on('change', function() { table.draw(); });

      $('#osSyncNow').on('click', function() {
        var $btn = $(this).prop('disabled', true).addClass('is-busy');
        $btn.find('.os-btn-label').text('Syncing…');

        $.ajax({
          url: "{{ route('odoo_sync.employees_sync') }}",
          method: 'POST',
          headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
        }).done(function(r) {
          window.osToast('Synced: ' + r.created + ' created, ' + r.updated + ' updated, ' + r.skipped + ' unchanged, ' + r.failed + ' failed');
          setTimeout(function() { location.reload(); }, 1400);
        }).fail(function() {
          window.osToast('Sync failed. See Sync Overview for the error.');
          $btn.prop('disabled', false).removeClass('is-busy').find('.os-btn-label').text('Sync now');
        });
      });
    });
  </script>
</x-app-layout>
