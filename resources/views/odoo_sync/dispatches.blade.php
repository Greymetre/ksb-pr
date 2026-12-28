<x-app-layout>
  @include('odoo_sync.partials.assets')

  <div class="os-page">
    <div class="os-head">
      <div>
        <div class="os-breadcrumb">Odoo Sync › <b>Order Dispatch Odoo</b></div>
        <h1 class="os-title"><span class="material-icons">local_shipping</span>Order Dispatch Odoo</h1>
        <p class="os-subtitle">Status and dispatches of FieldKonnect orders in Odoo (orders whose Odoo customer reference holds the FieldKonnect order no), pulled twice a day (06:40 and 18:40) for orders changed since the last pull. FieldKonnect orders are not changed; an order is linked by its order no.</p>
      </div>
      <div class="os-head-actions">
        <select id="osLinkFilter" class="os-select" title="Filter table">
          <option value="">All orders</option>
          <option value="linked">Linked</option>
          <option value="unlinked">Not linked</option>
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
        <div class="os-stat-label"><span class="material-icons">receipt_long</span>Orders</div>
        <div class="os-stat-value">{{ number_format($counts['total']) }}</div>
        <div class="os-stat-note">FieldKonnect orders found in Odoo</div>
      </div>
      <div class="os-stat">
        <div class="os-stat-label"><span class="material-icons">local_shipping</span>Fully dispatched</div>
        <div class="os-stat-value">{{ number_format($counts['dispatched']) }}</div>
        <div class="os-stat-note">All quantity dispatched</div>
      </div>
      <div class="os-stat">
        <div class="os-stat-label"><span class="material-icons">link_off</span>Not linked</div>
        <div class="os-stat-value">{{ number_format($counts['unlinked']) }}</div>
        <div class="os-stat-note">No FieldKonnect order with the same order no</div>
      </div>
    </div>

    <p class="os-pane-note">Only orders whose Odoo customer reference holds the FieldKonnect order no come here. Sync history and errors are on <a href="{{ route('odoo_sync.index') }}">Sync Overview</a>.</p>
    <div class="os-table-wrap">
      <div class="os-table-scroll">
        <table id="osDispatchTable" class="os-table">
          <thead><tr><th>Odoo Order</th><th>FieldKonnect order</th><th>Status</th><th>Dispatched / Ordered</th><th>Last dispatch</th><th>Odoo updated</th><th>Synced</th></tr></thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
  </div>

  <script type="text/javascript">
    $(function() {
      var table = $('#osDispatchTable').DataTable($.extend({}, window.osDataTableDefaults, {
        order: [[5, 'desc']],
        ajax: {
          url: "{{ route('odoo_sync.dispatches_data') }}",
          data: function(d) { d.link = $('#osLinkFilter').val(); }
        },
        columns: window.osPreserveCase([
          { data: 'odoo_order_no', name: 'od.odoo_order_no' },
          { data: 'linked', name: 'od.fieldkonnect_order_no' },
          { data: 'status', name: 'od.order_status_name' },
          { data: 'qty', name: 'od.pending_qty', searchable: false },
          { data: 'last_dispatch', name: 'od.last_dispatch_no' },
          { data: 'odoo_updated_at', name: 'od.odoo_updated_at', searchable: false },
          { data: 'updated_at', name: 'od.updated_at', searchable: false }
        ])
      }));

      $('#osLinkFilter, #osBucketFilter').on('change', function() { table.draw(); });

      $('#osSyncNow').on('click', function() {
        var $btn = $(this).prop('disabled', true).addClass('is-busy');
        $btn.find('.os-btn-label').text('Syncing…');

        $.ajax({
          url: "{{ route('odoo_sync.dispatches_sync') }}",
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
