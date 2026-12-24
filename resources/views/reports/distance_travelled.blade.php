<x-app-layout>
<style>
  body.fk-shell .fk-export-report .fk-report-card.fk-dt-card { background: var(--fk-list-panel) !important; }
  .fk-dt-sub { margin: 6px 0 0; color: var(--fk-list-muted); font-size: 13px; }
  .fk-dt-req { color: #ff5d7a; }
  body.fk-shell .fk-export-report .fk-dt-card + .fk-dt-card { margin-top: 24px !important; }
  .fk-dt-card-title { margin: 0; color: var(--fk-list-heading); font-size: 18px; font-weight: 700; }
  .fk-dt-card .fk-dt-sub { margin-bottom: 18px; }
  .fk-dt-foot { display: flex; justify-content: flex-end; margin-top: 26px; }
</style>

<section class="fk-manual-listing fk-export-report">
  <div class="fk-list-page-head">
    <div class="fk-list-heading-block">
      <div class="fk-list-breadcrumb"><span>REPORTS</span><span>›</span><span>USER</span><span>›</span><span class="fk-current">DISTANCE TRAVELLED</span></div>
      <div class="fk-list-title-row"><h1 class="fk-list-title">Distance Travelled</h1></div>
      <p class="fk-dt-sub">Kilometres travelled on a day, added point to point over punch-in, live locations, check-ins, check-outs and punch-out, with each user's live-tracking status.</p>
    </div>
  </div>

  @if($errors->any())
  <div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
  @endif

  <div class="fk-report-card fk-dt-card">
    <div class="card-body">
      <form id="dt-form" method="GET" action="{{ route('reports.distance_travelled.download') }}">
        <div class="row">
          <div class="col-md-3">
            <label for="dt_user">User</label>
            <select name="user_id" id="dt_user" class="form-control select2">
              <option value="">All Users</option>
              @foreach($users as $item)<option value="{{ $item->id }}">{{ $item->name }}{{ $item->employee_codes ? ' ('.$item->employee_codes.')' : '' }}</option>@endforeach
            </select>
          </div>
          <div class="col-md-3">
            <label for="dt_zone">Zone</label>
            <select name="division_id" id="dt_zone" class="form-control select2">
              <option value="">All Zones</option>
              @foreach($divisions as $item)<option value="{{ $item->id }}">{{ $item->division_name }}</option>@endforeach
            </select>
          </div>
          <div class="col-md-3">
            <label for="dt_branch">Branch</label>
            <select name="branch_id" id="dt_branch" class="form-control select2">
              <option value="">All Branches</option>
              @foreach($branches as $item)<option value="{{ $item->id }}">{{ $item->branch_name }}</option>@endforeach
            </select>
          </div>
          <div class="col-md-3">
            <label for="dt_designation">Designation</label>
            <select name="designation_id" id="dt_designation" class="form-control select2">
              <option value="">All Designations</option>
              @foreach($designations as $item)<option value="{{ $item->id }}" @selected($item->id === $defaultDesignationId)>{{ $item->designation_name }}</option>@endforeach
            </select>
          </div>
          <div class="col-md-3">
            <label for="dt_status">Employee Status</label>
            <select name="active" id="dt_status" class="form-control select2">
              <option value="">All</option>
              <option value="Y">Active</option>
              <option value="N">Inactive</option>
            </select>
          </div>
          <div class="col-md-3">
            <label for="dt_date">Date <span class="fk-dt-req">*</span></label>
            <input type="date" name="date" id="dt_date" class="form-control" value="{{ now()->format('Y-m-d') }}" min="{{ $minDate }}" max="{{ now()->format('Y-m-d') }}" required>
          </div>
        </div>
        <div class="fk-dt-foot">
          <button type="submit" id="dt-download" class="btn fk-create-action"><span class="material-icons">download</span><span>Download Report</span></button>
        </div>
      </form>
    </div>
  </div>

  <div class="fk-report-card fk-dt-card">
    <div class="card-body">
      <h2 class="fk-dt-card-title">Distance Report Date Wise</h2>
      <p class="fk-dt-sub">One row per active user with the KM travelled on each date of the selected range.</p>
      <form id="dt-range-form" method="GET" action="{{ route('reports.distance_travelled.download_date_wise') }}">
        <div class="row">
          <div class="col-md-3">
            <label for="dt_range_user">User</label>
            <select name="user_id" id="dt_range_user" class="form-control select2">
              <option value="">All Users</option>
              @foreach($users->where('active', 'Y') as $item)<option value="{{ $item->id }}">{{ $item->name }}{{ $item->employee_codes ? ' ('.$item->employee_codes.')' : '' }}</option>@endforeach
            </select>
          </div>
          <div class="col-md-3">
            <label for="dt_from">From Date <span class="fk-dt-req">*</span></label>
            <input type="date" name="from_date" id="dt_from" class="form-control" value="{{ now()->startOfMonth()->format('Y-m-d') }}" min="{{ $minDate }}" max="{{ now()->format('Y-m-d') }}" required>
          </div>
          <div class="col-md-3">
            <label for="dt_to">To Date <span class="fk-dt-req">*</span></label>
            <input type="date" name="to_date" id="dt_to" class="form-control" value="{{ now()->format('Y-m-d') }}" min="{{ $minDate }}" max="{{ now()->format('Y-m-d') }}" required>
          </div>
        </div>
        <div class="fk-dt-foot">
          <button type="submit" id="dt-range-download" class="btn fk-create-action"><span class="material-icons">download</span><span>Distance Report</span></button>
        </div>
      </form>
    </div>
  </div>
</section>
</x-app-layout>
