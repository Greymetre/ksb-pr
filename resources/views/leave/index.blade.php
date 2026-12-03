<x-app-layout>
  <style>
    .square-card h3 {
  color: #000 !important;
}
    a.custom-btn.create {
      background-color: #00aadb !important;
      font-size: 12px;
      padding: 13px 7px;
      font-weight: 500;
      border-radius: 5px;
      color: #000 !important;
      margin: 2px;
      text-align: center;
      line-height: normal;
      cursor: pointer;
      height: 42px;
      margin-top: 7px;
    }
  </style>
  <div class="row">
    <div class="col-md-12">
      <div class="card">
        <div class="card-header card-header-icon card-header-theme">
          <div class="card-icon">
            <i class="material-icons">perm_identity</i>
          </div>
          <h4 class="card-title">Leaves
            <span class="">
              <div class="btn-group header-frm-btn">
                @if(auth()->user()->can(['attendance_download']))
                <form method="GET" action="{{ URL::to('leaves-export') }}">
                  <div class="d-flex flex-row">

                    <div class="p-2" style="width: 250px;">
                      <select class="selectpicker" multiple name="branch_id" id="branch_id" data-style="select-with-transition" title="Select Branch">
                        <option value="">Select Branch</option>
                        @if(@isset($branches ))
                        @foreach($branches as $branche)
                        <option value="{!! $branche['id'] !!}" {{ old( 'branch_id') == $branche['id'] ? 'selected' : '' }}>{!! $branche['name'] !!}</option>
                        @endforeach
                        @endif
                      </select>
                    </div>

                    <div class="p-2" style="width: 250px;">
                      <select class="selectpicker" name="executive_id" id="executive_id" data-style="select-with-transition" title="Select User">
                        <option value="">Select User</option>
                        @if(@isset($users ))
                        @foreach($users as $user)
                        <option value="{!! $user['id'] !!}" {{ old( 'executive_id') == $user['id'] ? 'selected' : '' }}>{!! $user['name'] !!}</option>
                        @endforeach
                        @endif
                      </select>
                    </div>

                    <div class="p-2">
                      <input type="text" class="form-control datepicker" id="start_date" name="start_date" placeholder="Start Date" autocomplete="off" readonly>
                    </div>
                    <div class="p-2">
                      <input type="text" class="form-control datepicker" id="end_date" name="end_date" placeholder="End Date" autocomplete="off" readonly>
                    </div>
                    <div class="p-2">
                      <button class="btn btn-just-icon btn-theme" title="{!!  trans('panel.global.download') !!} Attendance">
                        <i class="material-icons">cloud_download</i>
                      </button>
                    </div>
                  </div>
                </form>
                @endif
                <div class="next-btn">
                  <div class="btn-group multi-a-r d-none fk-preserve-list-action">
                    <button type="button" class="btn btn-success btn-sm bulk-approve mr-1" title="Approve Selected">Approve</button>
                    <button type="button" class="btn btn-danger btn-sm bulk-reject mr-2" title="Reject Selected">Reject</button>
                  </div>
   <!-- <div class="p-2">
    <a href="{{ route('leaves.export') }}?executive_id={{ old('executive_id') }}&start_date={{ old('start_date') }}&end_date={{ old('end_date') }}"
       class="btn btn-just-icon btn-theme" title="Download Leaves Report">
        <i class="material-icons">cloud_download</i> Leaves Excel
    </a>
</div> -->

  

                  @if(auth()->user()->hasRole('superadmin') || auth()->user()->can('leave_create'))
                  <a data-toggle="modal" data-target="#submitLeave" class="custom-btn create" title="Add Leave">
                    Add Leave
                  </a>
                  @endif
                  <a href="{{ URL::to('attendance-location') }}" class="btn btn-just-icon btn-theme d-none" title="Update Location">
                    <i class="material-icons">add_location</i>
                  </a>
                </div>
              </div>
            </span>
          </h4>
        </div>
        <div class="card-body">
          @if(count($errors) > 0)
          <div class="alert alert-danger">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <i class="material-icons">close</i>
            </button>
            <span>
              @foreach($errors->all() as $error)
              <li>{{$error}}</li>
              @endforeach
            </span>
          </div>
          @endif
          @if(session()->has('message_success'))
          <div class="alert alert-success">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <i class="material-icons">close</i>
            </button>
            <span>
              {{ session()->get('message_success') }}
            </span>
          </div>
          @endif
          @if(session()->has('message_danger'))
          <div class="alert alert-danger">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <i class="material-icons">close</i>
            </button>
            <span>
              {{ session()->get('message_danger') }}
            </span>
          </div>
          @endif
          <div class="alert" id="leaveAjaxAlert" style="display: none;">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <i class="material-icons">close</i>
            </button>
            <span class="message"></span>
          </div>
          <div class="table-responsive">
            <table id="getattendance" class="table table-striped table-bordered table-hover w-100">
              <thead class=" text-primary">
                <th><input type="checkbox" id="check_all" /></th>
                <th>No</th>
                
                <th>User ID</th>
                <th>Status</th>
                <th>Employee Code</th>
                <th>User Name</th>
                <th>From Date</th>
                <th>To Address</th>
                <th>Reason</th>
                <th>Working Type</th>
                <th>Leave Status</th>
                <th>Action</th>
              </thead>
              <tbody></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!-- Modal -->
  <div class="modal fade bd-example-modal-lg" id="submitLeave" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content card">
        <div class="card-header card-header-icon card-header-theme">
          <div class="card-icon">
            <i class="material-icons">perm_identity</i>
          </div>
          <h4 class="card-title">
            <span class="modal-title">Add </span> Leave <span class="pull-right">
              <a href="javascript:void(0)" class="btn btn-just-icon btn-danger" data-dismiss="modal">
                <i class="material-icons">clear</i>
              </a>
            </span>
          </h4>
        </div>
        <!-- <div class="col-md-12 mt-3">
  <h6 class="text-muted mb-2">Available Leave Balances</h6>
  <div class="row g-2">

    <div class="col-6 col-lg-3">
      <div class="card shadow-sm border-0 text-center square-card">
        <div class="card-body py-2 px-2">
          <i class="material-icons text-primary mb-1">beach_access</i>
          <h6 class="text-primary fw-bold mb-1">Earned Leave</h6>
          <h3 class="fw-bold mb-0" id="earned_leave_balance_l">-</h3>
          <small class="text-muted">days</small>
        </div>
      </div>
    </div>

    <div class="col-6 col-lg-3">
      <div class="card shadow-sm border-0 text-center square-card">
        <div class="card-body py-2 px-2">
          <i class="material-icons text-success mb-1">park</i>
          <h6 class="text-success fw-bold mb-1">Casual Leave</h6>
          <h3 class="fw-bold mb-0" id="casual_leave_balance_l">-</h3>
          <small class="text-muted">days</small>
        </div>
      </div>
    </div>

    <div class="col-6 col-lg-3">
      <div class="card shadow-sm border-0 text-center square-card">
        <div class="card-body py-2 px-2">
          <i class="material-icons text-info mb-1">local_hospital</i>
          <h6 class="text-info fw-bold mb-1">Sick Leave</h6>
          <h3 class="fw-bold mb-0" id="sick_leave_balance_l">-</h3>
          <small class="text-muted">days</small>
        </div>
      </div>
    </div>

    <div class="col-6 col-lg-3">
      <div class="card shadow-sm border-0 text-center square-card">
        <div class="card-body py-2 px-2">
          <i class="material-icons text-warning mb-1">history_edu</i>
          <h6 class="text-warning fw-bold mb-1">Comp-off</h6>
          <h3 class="fw-bold mb-0" id="compb_off_l">-</h3>
          <small class="text-muted">days</small>
        </div>
      </div>
    </div>

  </div>
</div> -->

        <div class="modal-body">
          <form method="POST" action="{{ route('leaves.store') }}" enctype="multipart/form-data" id="createleadstagesForm"> @csrf
            <div class="row">
              <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">User</label>
                  <select class="form-control select2" name="user_id" id="user_id" style="width: 100%;" required>
                    <option value="">Select User</option>
                    @if(@isset($users))
                    @foreach($users as $user)
                    <option value="{!! $user['id'] !!}">{!! $user['name'] !!}</option>
                    @endforeach
                    @endif
                  </select>
                </div>
              </div>
              <!-- <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">Leave Balance</label>
                  <div>
                    <input type="number" readonly name="leave_balance" id="leave_balance" class="form-control" value="">
                  </div>
                </div>
              </div> -->
              <!-- <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">Comp off Balance</label>
                  <div>
                    <input type="number" readonly name="compb_off" id="compb_off" class="form-control" value="">
                  </div>
                </div>
              </div>
                            <div class="col-md-6">
  <div class="input_section">
    <label class="col-form-label">Earned Leave Balance</label>
    <input type="number" readonly id="earned_leave_balance" class="form-control">
  </div>
</div>

<div class="col-md-6">
  <div class="input_section">
    <label class="col-form-label">Casual Leave Balance</label>
    <input type="number" readonly id="casual_leave_balance" class="form-control">
  </div>
</div>

<div class="col-md-6">
  <div class="input_section">
    <label class="col-form-label">Sick Leave Balance</label>
    <input type="number" readonly id="sick_leave_balance" class="form-control">
  </div>
</div> -->

              <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">Leave Type</label>
                  <div>
                    <select class=" form-control" name="bal_type" id="bal_type" style="width: 100%;" required>
                      <option value="">Select Type</option>
                      <!-- <option value="Leave Balance" data-is-city="false">Leave Balance</option> -->
                      <option value="Casual Balance" data-is-city="false">Casual Leave</option>
                      <option value="Comp-off Balance" data-is-city="false">Comp-off Balance</option>
                      <option value="Leave Without Pay" data-is-city="false">Leave Without Pay</option>
                    </select>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">Available Balance</label>
                  <input type="number" id="selected_leave_balance" class="form-control" step="0.01" readonly>
                  <small id="leave_balance_message" class="form-text"></small>
                </div>
              </div>
              <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">From Date</label>
                  <div>
                    <input type="text" name="from_date" id="from_date" class="datepicker" value="{!! old( 'from_date') !!}" required>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">To Date</label>
                  <div>
                    <input type="text" name="to_date" id="to_date" class="datepicker" value="{!! old( 'to_date') !!}" required>
                  </div>
                </div>
              </div>

              <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">Duration</label>
                  <div>
                    <select class=" form-control" name="type" id="type" style="width: 100%;" required>
                      <option value="">Select Type</option>
                      <option value="First Half Leave" data-is-city="false">First Half Leave</option>
                      <option value="Second Half Leave" data-is-city="false">Second Half Leave</option>
                      <option value="Full Day Leave" data-is-city="false">Full Day Leave</option>
                    </select>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">Reason</label>
                  <div>
                    <textarea name="reason" id="reason" cols="50" rows="5">{!! old( 'reason') !!}</textarea>
                  </div>
                </div>
              </div>
            </div>
            <button id="add_leave" class="btn btn-info save pull-right"> Submit</button>
          </form>
        </div>
      </div>
    </div>
  </div>


  <!-- new model for reject attendance -->


  <div class="modal fade bd-example-modal-lg" id="rejec_leave" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content card">
        <div class="card-header card-header-icon card-header-theme">
          <div class="card-icon">
            <i class="material-icons">perm_identity</i>
          </div>
          <h4 class="card-title">
            <span class="modal-title">Submit </span> Remark <span class="pull-right">
              <a href="javascript:void(0)" class="btn btn-just-icon btn-danger" data-dismiss="modal">
                <i class="material-icons">clear</i>
              </a>
            </span>
          </h4>
        </div>
        <div class="modal-body">
          <form method="POST" action="{{ route('rejectLeave') }}" id="rejectLeaveForm"> @csrf
            <div class="row">
              <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">Remark</label>
                  <div>
                    <input type="text" name="remark_status" id="remark_status" class="form-control" required> <br><br>
                    <input type="text" name="leave_id" id="leave_id" class="form-control" hidden>
                  </div>
                </div>
              </div>
            </div>
            <button type="submit" id="rejectLeaveSubmit" class="btn btn-info save"> Submit</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- end model for attendance -->




  <script type="text/javascript">
    $(document).ready(function() {

      //new user filters  starts

      $.ajaxSetup({
        headers: {
          'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
      });
      var table = $('#getattendance').DataTable({
        processing: true,
        serverSide: true,
        // remember page / page length across refreshes
        stateSave: true,
        stateDuration: 0,
        "order": [],
        "retrieve": true,
        ajax: {
          url: "{{url('leaves')}}",
          data: function(d) {
            d.executive_id = $('#executive_id').val(),
              d.start_date = $('#start_date').val(),
              d.end_date = $('#end_date').val()
          }
        },

        columns: [{
            data: 'checkbox',
            name: 'checkbox',
            orderable: false,
            searchable: false
          },
          {
            data: 'DT_RowIndex',
            name: 'DT_RowIndex',
            orderable: false,
            searchable: false
          },
      
          {
            data: 'user_id',
            name: 'user_id',
            "defaultContent": ''
          },
          {
            data: 'action_status',
            name: 'action_status',
            "defaultContent": '',
            orderable: false,
            searchable: false
          },
              { 
        data: 'users.employee_codes',     // ← important: adjust according to your relation
        name: 'users.employee_codes',
        defaultContent: '-'
    },
          {
            data: 'users.name',
            name: 'users.name',
            "defaultContent": '',
            orderable: false
          },
          {
            data: 'from_date',
            name: 'from_date',
            "defaultContent": '',
            orderable: false,
            searchable: false
          },
          {
            data: 'to_date',
            name: 'to_date',
            "defaultContent": '',
            orderable: false,
            searchable: false
          },
          {
            data: 'reason',
            name: 'reason',
            "defaultContent": '',
            orderable: false,
            searchable: false
          },
          {
            data: 'type',
            name: 'type',
            "defaultContent": '',
            orderable: false
          },
          {
            data: 'status',
            name: 'status',
            "defaultContent": '',
            orderable: false,
            searchable: false
          },
          {
            data: 'action',
            name: 'action',
            "defaultContent": '',
            orderable: false,
            searchable: false
          },
        ]
      });

      $('#executive_id').change(function() {
        table.draw();
      });

      $('#start_date').change(function() {
        table.draw();
      });
      $('#end_date').change(function() {
        table.draw();
      });


      //new user filters end

      $('body').on('click', '.deleteLeave', function() {
        var id = $(this).attr("value");
        var token = $("meta[name='csrf-token']").attr("content");
        if (!confirm("Are You sure want to delete ?")) {
          return false;
        }
        $.ajax({
          url: "{{ url('leaves') }}" + '/' + id,
          type: 'DELETE',
          data: {
            _token: token,
            id: id
          },
          success: function(data) {
            $('.alert').show();
            if (data.status == 'success') {
              $('.alert').addClass("alert-success");
            } else {
              $('.alert').addClass("alert-danger");
            }
            $('.message').append(data.message);
            //oTable.draw();
            table.draw(false);
          },
        });
      });



      // ---------- selection ----------
      function selectedLeaveIds() {
        return $('.checked_all:checked').map(function() {
          return this.value;
        }).get();
      }

      function syncLeaveBulkActions() {
        var boxes = $('.checked_all');
        var checked = boxes.filter(':checked').length;
        $('.multi-a-r').toggleClass('d-none', checked === 0);
        $('#check_all')
          .prop('disabled', boxes.length === 0)
          .prop('checked', boxes.length > 0 && checked === boxes.length)
          .prop('indeterminate', checked > 0 && checked < boxes.length);
      }

      $('body').on('click', '#check_all', function() {
        $('.checked_all').prop('checked', $(this).prop('checked'));
        syncLeaveBulkActions();
      });
      $('body').on('change', '.checked_all', syncLeaveBulkActions);
      $('#getattendance').on('draw.dt', function() {
        $('#check_all').prop('checked', false).prop('indeterminate', false);
        syncLeaveBulkActions();
      });

      function showLeaveMessage(data) {
        var ok = data && data.status == 'success';
        $('#leaveAjaxAlert .message').text(data && data.message ? data.message : 'Something went wrong');
        $('#leaveAjaxAlert')
          .removeClass('alert-success alert-danger')
          .addClass(ok ? 'alert-success' : 'alert-danger')
          .show();
      }

      // reload rows but stay on the current page
      function reloadLeaves() {
        table.ajax.reload(null, false);
      }

      // ---------- approve ----------
      function approveLeaves(ids) {
        var msg = ids.length > 1 ? 'Are You sure want Approve ' + ids.length + ' Leaves' : 'Are You sure want Approve Leave';
        if (!confirm(msg)) {
          return;
        }
        $.ajax({
          url: "{{ url('approveLeave')}}",
          type: 'POST',
          dataType: 'json',
          data: {
            _token: $("meta[name='csrf-token']").attr("content"),
            id: ids
          },
          success: function(data) {
            showLeaveMessage(data);
            reloadLeaves();
          },
          error: function() {
            showLeaveMessage(null);
          }
        });
      }

      $('body').on('click', '.approve_status', function() {
        approveLeaves([$(this).attr("value")]);
      });

      $('body').on('click', '.bulk-approve', function() {
        var ids = selectedLeaveIds();
        if (!ids.length) {
          alert('Please select at least one leave');
          return;
        }
        approveLeaves(ids);
      });

      // ---------- reject ----------
      function openRejectModal(ids) {
        var msg = ids.length > 1 ? 'Are You sure want reject ' + ids.length + ' Leaves' : 'Are You sure want reject Leave';
        if (!confirm(msg)) {
          return;
        }
        $('#leave_id').val(ids.join(','));
        $('#remark_status').val('');
        $("#rejec_leave").modal();
      }

      $('body').on('click', '.reject_status', function() {
        openRejectModal([$(this).attr("value")]);
      });

      $('body').on('click', '.bulk-reject', function() {
        var ids = selectedLeaveIds();
        if (!ids.length) {
          alert('Please select at least one leave');
          return;
        }
        openRejectModal(ids);
      });

      $('#rejectLeaveForm').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#rejectLeaveSubmit').prop('disabled', true);
        $.ajax({
          url: $(this).attr('action'),
          type: 'POST',
          dataType: 'json',
          data: $(this).serialize(),
          success: function(data) {
            $("#rejec_leave").modal('hide');
            showLeaveMessage(data);
            reloadLeaves();
          },
          error: function() {
            showLeaveMessage(null);
          },
          complete: function() {
            btn.prop('disabled', false);
          }
        });
      });

    });

    $("#branch_id").on('change', function() {
      var search_branches = $(this).val();
      $.ajax({
        url: "{{ url('reports/attendancereport') }}",
        data: {
          "search_branches": search_branches
        },
        success: function(res) {
          if (res.status == true) {
            var select = $('#executive_id');
            select.empty();
            select.append('<option>Select User</option>');
            $.each(res.users, function(k, v) {
              select.append('<option value="' + v.id + '" >' + v.name + '</option>');
            });
            select.selectpicker('refresh');
          }
        }
      });

    })

    $(document).on("dp.change", "#punchin_date", function(e) {
      var formatedValue = moment(e.date).format('YYYY-MM-DD');
      var todayDate = moment().format('YYYY-MM-DD');

      var user_id = $("#user_id").val();
      if (user_id && user_id != null && user_id != '') {
        if (user_id == '{{auth()->user()->id}}') {
          if (formatedValue === todayDate) {
            $("#date_error").addClass('d-none');
            $("#add_attend").prop('disabled', false);
          } else {
            $("#date_error").removeClass('d-none');
            $("#add_attend").prop('disabled', true);
            return false;
          }
        }
        var tour_plan = getTourPlanByUserAndDate(formatedValue, user_id);
      }
    });

    var leaveBalances = {
      casual: 0,
      compOff: 0
    };

    function requiredLeaveDays() {
      var fromDate = moment($("#from_date").val(), ["YYYY-MM-DD", "DD-MM-YYYY"], true);
      var toDate = moment($("#to_date").val(), ["YYYY-MM-DD", "DD-MM-YYYY"], true);

      if (!fromDate.isValid() || !toDate.isValid() || toDate.isBefore(fromDate)) {
        return 0;
      }

      var days = toDate.diff(fromDate, "days") + 1;
      return ["First Half Leave", "Second Half Leave"].includes($("#type").val()) ? 0.5 : days;
    }

    function updateLeaveBalanceCheck() {
      var balanceType = $("#bal_type").val();
      var available = balanceType === "Casual Balance"
        ? leaveBalances.casual
        : balanceType === "Comp-off Balance"
          ? leaveBalances.compOff
          : balanceType === "Leave Without Pay"
            ? 0
            : null;
      var required = requiredLeaveDays();
      var message = $("#leave_balance_message");

      $("#selected_leave_balance").val(available === null ? "" : available);
      message.removeClass("text-danger text-success").text("");
      $("#add_leave").prop("disabled", false);

      // Leave Without Pay has no balance, so it is never blocked.
      if (available !== null && required > 0 && balanceType !== "Leave Without Pay") {
        if (available < required) {
          message.addClass("text-danger")
            .text("Insufficient balance. Required: " + required + " day(s).");
          $("#add_leave").prop("disabled", true);
        } else {
          message.addClass("text-success")
            .text("Required: " + required + " day(s).");
        }
      }
    }

    $(document).on("change", "#user_id", function(e) {
      var selectedDate = $('#punchin_date').val();
      var user_id = $(this).val();
      $.ajax({
        url: "{{ url('getLeaveBalance') }}",
        dataType: "json",
        type: "POST",
        data: {
          _token: "{{csrf_token()}}",
          user_id: user_id
        },
        success: function(res) {
  if (res.status == 'success') {

    leaveBalances.casual = Number(res.casual_leave_balance || 0);
    leaveBalances.compOff = Number(res.compb_off || 0);
    $("#casual_leave_balance_l").text(leaveBalances.casual);
    $("#compb_off_l").text(leaveBalances.compOff);
    updateLeaveBalanceCheck();
  }
}

      })
      if (selectedDate && selectedDate != null && selectedDate != '') {
        var formatedValue = moment(selectedDate).format('YYYY-MM-DD');
        var todayDate = moment().format('YYYY-MM-DD');

        if (user_id == '{{auth()->user()->id}}') {
          if (formatedValue === todayDate) {
            $("#date_error").addClass('d-none');
            $("#add_attend").prop('disabled', false);
          } else {
            $("#date_error").removeClass('d-none');
            $("#add_attend").prop('disabled', true);
            return false;
          }
        }
        var tour_plan = getTourPlanByUserAndDate(formatedValue, user_id);
      }
    });

    $(document).on("change dp.change", "#bal_type, #from_date, #to_date, #type", updateLeaveBalanceCheck);

    $("#createleadstagesForm").on("submit", function(e) {
      updateLeaveBalanceCheck();
      if ($("#add_leave").prop("disabled")) {
        e.preventDefault();
      }
    });

    $("#working_type").on("change", function() {
      var selectedOption = $(this).find('option:selected');
      var is_city = selectedOption.data('is-city');

      if (is_city == true) {
        var user_id = $("#user_id").val();
        if (user_id && user_id != null && user_id != '') {
          $.ajax({
            url: "{{ url('userCityList') }}",
            dataType: "json",
            type: "POST",
            data: {
              _token: "{{csrf_token()}}",
              user_id: user_id
            },
            success: function(res) {
              if (res.status == 'success') {
                $("#city_div").show();
                var html = '<option value="">Select City</option>';
                $.each(res.data, function(index, element) {
                  html += '<option value="' + element.id + '">' + element.city_name + '</option>';
                });
                $("#city").html(html);
              }

            }
          });
        }
      }
    });


    function getTourPlanByUserAndDate(date, user_id) {
      $.ajax({
        url: "{{ url('getTourPlanByUserAndDate') }}",
        dataType: "json",
        type: "POST",
        data: {
          _token: "{{csrf_token()}}",
          date: date,
          user_id: user_id
        },
        success: function(res) {
          if (res.status == true) {
            $("#tour_error").addClass("d-none");
            $("#add_attend").prop('disabled', false);
            $("#tour_name").val(res.data.town);
            $("#tourid").val(res.data.id);
          } else {
            $("#tour_error").removeClass("d-none");
            $("#add_attend").prop('disabled', true);
          }
        }
      });
    }
  </script>
  <script>
    $(document).ready(function() {
      // Initialize Select2 with the correct dropdown parent
      $('#user_id').select2({
        width: '100%',
        dropdownParent: $('#submitLeave') // Keeps dropdown inside the modal
      });

      // When the modal opens, destroy and reinitialize Select2
      $('#submitLeave').on('shown.bs.modal', function() {
        $('#user_id').select2('destroy').select2({
          width: '100%',
          dropdownParent: $('#submitLeave') // Reinitialize inside modal
        });

        // Force browser reflow (tricks it into recalculating layout)
        setTimeout(function() {
          $(window).trigger('resize');
        }, 200);
      });
    });
  </script>
</x-app-layout>
