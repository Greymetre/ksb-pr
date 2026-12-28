<x-app-layout>
  @include('odoo_sync.partials.assets')

  <div class="os-page">
    <div class="os-head">
      <div>
        <div class="os-breadcrumb">Odoo Sync › <b>Leave Balance Odoo</b></div>
        <h1 class="os-title"><span class="material-icons">event_available</span>Leave Balance Odoo</h1>
        <p class="os-subtitle">Leave balances per employee and leave type from Odoo, refreshed as a full snapshot twice a day (06:50 and 18:50). Shown for comparison only: FieldKonnect’s own leave balances are not changed. An employee is linked through Employee Master Odoo.</p>
      </div>
      <div class="os-head-actions">
        <select id="osLinkFilter" class="os-select" title="Filter table">
          <option value="linked">Linked to FieldKonnect users</option>
          <option value="unlinked">Not linked</option>
          <option value="all">All Odoo employees</option>
        </select>
        <button type="button" class="os-btn" id="osSyncNow"><span class="material-icons">sync</span><span class="os-btn-label">Sync now</span></button>
      </div>
    </div>

    <div class="os-stats">
      <div class="os-stat">
        <div class="os-stat-label"><span class="material-icons">schedule</span>Last sync</div>
        <div class="os-stat-value is-small">{{ $lastRun ? \Carbon\Carbon::parse($lastRun->created_at)->diffForHumans() : 'Not synced yet' }}</div>
        <div class="os-stat-note {{ $lastRun && $lastRun->status_code >= 300 ? 'is-danger' : '' }}">
          @if($lastRun)
            {{ \Carbon\Carbon::parse($lastRun->created_at)->format('d M Y, h:i A') }} · {{ $lastRun->status_code === 502 ? 'Odoo call failed, see Sync Overview' : number_format($lastRun->received_count) . ' received' }}
          @else
            Click Sync now or wait for the cron
          @endif
        </div>
      </div>
      <div class="os-stat">
        <div class="os-stat-label"><span class="material-icons">event_available</span>Balances</div>
        <div class="os-stat-value">{{ number_format($counts['rows']) }}</div>
        <div class="os-stat-note">Employee × leave type rows</div>
      </div>
      <div class="os-stat">
        <div class="os-stat-label"><span class="material-icons">groups</span>Odoo employees</div>
        <div class="os-stat-value">{{ number_format($counts['employees']) }}</div>
        <div class="os-stat-note">Active employees in Odoo</div>
      </div>
      <div class="os-stat">
        <div class="os-stat-label"><span class="material-icons">link</span>Linked</div>
        <div class="os-stat-value">{{ number_format($counts['linked']) }}</div>
        <div class="os-stat-note">Employees linked to a FieldKonnect user</div>
      </div>
    </div>

    <p class="os-pane-note">Only employees linked in Employee Master Odoo are shown by default. Sync history and errors are on <a href="{{ route('odoo_sync.index') }}">Sync Overview</a>.</p>
    <div class="os-table-wrap">
      <div class="os-table-scroll">
        <table id="osLeaveTable" class="os-table">
          <thead><tr><th>Employee</th><th>Leave type</th><th>Period</th><th>Opening</th><th>Accrued</th><th>Availed</th><th>Pending</th><th>Available</th><th>Synced</th></tr></thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
  </div>

  <script type="text/javascript">
    $(function() {
      var table = $('#osLeaveTable').DataTable($.extend({}, window.osDataTableDefaults, {
        order: [[0, 'asc']],
        ajax: {
          url: "{{ route('odoo_sync.leave_balances_data') }}",
          data: function(d) { d.link = $('#osLinkFilter').val(); }
        },
        columns: window.osPreserveCase([
          { data: 'employee', name: 'u.name' },
          { data: 'leave_type_name', name: 'lb.leave_type_name' },
          { data: 'period', name: 'lb.period_start', searchable: false },
          { data: 'opening_balance', name: 'lb.opening_balance', searchable: false },
          { data: 'accrued', name: 'lb.accrued', searchable: false },
          { data: 'availed', name: 'lb.availed', searchable: false },
          { data: 'pending', name: 'lb.pending', searchable: false },
          { data: 'available_balance', name: 'lb.available_balance', searchable: false },
          { data: 'updated_at', name: 'lb.updated_at', searchable: false }
        ])
      }));

      $('#osLinkFilter, #osBucketFilter').on('change', function() { table.draw(); });

      $('#osSyncNow').on('click', function() {
        var $btn = $(this).prop('disabled', true).addClass('is-busy');
        $btn.find('.os-btn-label').text('Syncing…');

        $.ajax({
          url: "{{ route('odoo_sync.leave_balances_sync') }}",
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
