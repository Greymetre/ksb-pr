<x-app-layout>
  @include('odoo_sync.partials.assets')

  <div class="os-page">
    <div class="os-head">
      <div>
        <div class="os-breadcrumb">Odoo Sync › <b>Customer Outstanding Odoo</b></div>
        <h1 class="os-title"><span class="material-icons">account_balance_wallet</span>Customer Outstanding Odoo</h1>
        <p class="os-subtitle">Open customer invoices and credit notes from Odoo, refreshed as a full snapshot twice a day (06:45 and 18:45): items paid in Odoo drop off. A party is linked to its FieldKonnect customer through Primary Customer Odoo, else its Odoo Code.</p>
      </div>
      <div class="os-head-actions">
        <select id="osLinkFilter" class="os-select" title="Filter table">
          <option value="">All parties</option>
          <option value="linked">Linked</option>
          <option value="unlinked">Not linked</option>
        </select>
        <select id="osBucketFilter" class="os-select" title="Ageing">
          <option value="">All ageing</option>
          <option value="CURRENT">Current</option>
          <option value="1_30">1–30 days</option>
          <option value="31_60">31–60 days</option>
          <option value="61_90">61–90 days</option>
          <option value="91_180">91–180 days</option>
          <option value="180_PLUS">180+ days</option>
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
        <div class="os-stat-label"><span class="material-icons">account_balance_wallet</span>Outstanding</div>
        <div class="os-stat-value">₹{{ number_format($counts['outstanding'], 2) }}</div>
        <div class="os-stat-note">{{ number_format($counts['items']) }} open items · {{ number_format($counts['parties']) }} parties</div>
      </div>
      <div class="os-stat">
        <div class="os-stat-label"><span class="material-icons">warning</span>Overdue</div>
        <div class="os-stat-value">₹{{ number_format($counts['overdue'], 2) }}</div>
        <div class="os-stat-note">Past due date</div>
      </div>
      <div class="os-stat">
        <div class="os-stat-label"><span class="material-icons">link_off</span>Parties not linked</div>
        <div class="os-stat-value">{{ number_format($counts['unlinked']) }}</div>
        <div class="os-stat-note">No FieldKonnect customer for the Odoo party</div>
      </div>
    </div>

    <p class="os-pane-note">Credit notes show as negative amounts. Sync history and errors are on <a href="{{ route('odoo_sync.index') }}">Sync Overview</a>.</p>
    <div class="os-table-wrap">
      <div class="os-table-scroll">
        <table id="osOutstandingTable" class="os-table">
          <thead><tr><th>Party</th><th>Invoice</th><th>Due</th><th>Amount</th><th>Paid</th><th>Outstanding</th><th>Overdue</th><th>Ageing</th><th>Available credit</th><th>Synced</th></tr></thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
  </div>

  <script type="text/javascript">
    $(function() {
      var table = $('#osOutstandingTable').DataTable($.extend({}, window.osDataTableDefaults, {
        order: [[2, 'asc']],
        ajax: {
          url: "{{ route('odoo_sync.outstandings_data') }}",
          data: function(d) { d.link = $('#osLinkFilter').val(); d.bucket = $('#osBucketFilter').val(); }
        },
        columns: window.osPreserveCase([
          { data: 'party_name', name: 'oo.party_name' },
          { data: 'invoice_no', name: 'oo.invoice_no' },
          { data: 'due_date', name: 'oo.due_date', searchable: false },
          { data: 'original_amount', name: 'oo.original_amount', searchable: false },
          { data: 'paid_amount', name: 'oo.paid_amount', searchable: false },
          { data: 'outstanding_amount', name: 'oo.outstanding_amount', searchable: false },
          { data: 'overdue_amount', name: 'oo.overdue_amount', searchable: false },
          { data: 'ageing_bucket', name: 'oo.ageing_bucket', searchable: false },
          { data: 'credit', name: 'oo.available_credit', searchable: false },
          { data: 'updated_at', name: 'oo.updated_at', searchable: false }
        ])
      }));

      $('#osLinkFilter, #osBucketFilter').on('change', function() { table.draw(); });

      $('#osSyncNow').on('click', function() {
        var $btn = $(this).prop('disabled', true).addClass('is-busy');
        $btn.find('.os-btn-label').text('Syncing…');

        $.ajax({
          url: "{{ route('odoo_sync.outstandings_sync') }}",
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
