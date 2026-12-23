 <x-app-layout>
  <div class="row">
    <div class="col-md-12">
      <div class="card p-0 mt-0">
        <div class="card-header m-0 card-header-tabs card-header-warning">
          <div class="nav-tabs-navigation">
            <div class="nav-tabs-wrapper new_id">
              <h4 class="card-title ">{{ trans('panel.global.edit') }} {{ trans('panel.expenses_type.title_singular') }}
                @if(auth()->user()->can(['expenses_type']))
              </h4>
                <ul class="nav nav-tabs pull-right" data-tabs="tabs">
                  <li class="nav-item">
                    <a class="nav-link" href="{{ url('expenses_type') }}">
                      <i class="material-icons">next_plan</i> {!! trans('panel.expenses_type.title') !!}
                      <div class="ripple-container"></div>
                    </a>
                  </li>
                </ul>
                @endif
             
            </div>
          </div>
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
          <form method="POST" action="{{ route('expenses_type.update', [$expensesType->id]) }}" enctype="multipart/form-data" id="storeExpensesTypeData">
            @method('PUT')
            @csrf
            <input type="hidden" name="id" id="id" value="{!! $expensesType->id !!}">
            <div class="row">

            <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">{{ trans('panel.expenses_type.fields.pay_roll') }}<span class="text-danger"> *</span></label>
                 
                    <div class="form-group has-default bmd-form-group">
                      @php
                      $selectedPayrolls = (array) old('payroll_id', $expensesType->payrollIds());
                      @endphp
                      <select name="payroll_id[]" id="payroll_id" class="form-control select2 {{ $errors->has('payroll_id') ? 'is-invalid' : '' }}" multiple>
                        @foreach($pay_rolls as $key=>$payroll)
                        <option {{ in_array((string) $key, array_map('strval', $selectedPayrolls), true) ? 'selected' : '' }} value="{{$key}}">{{$payroll}}</option>
                        @endforeach
                      </select>
                      @if($errors->has('payroll_id'))
                      <div class="invalid-feedback">
                        {{ $errors->first('payroll_id') }}
                      </div>
                      @endif
                    </div>
                
                </div>
              </div>


              <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">{{ trans('panel.expenses_type.fields.allowance_type') }}<span class="text-danger"> *</span></label>
                  
                    <div class="form-group has-default bmd-form-group">
                      <select name="allowance_type_id" id="allowance_type_id" class="form-control {{ $errors->has('allowance_type_id') ? 'is-invalid' : '' }}">
                        <option value="">Please select allowance type</option>
                        @foreach($allowance_type as $k=>$val)
                        <option {{$expensesType->allowance_type_id == $k?'selected':''}} value="{{$k}}">{{$val}}</option>
                        @endforeach
                      </select>
                      @if($errors->has('name'))
                      <div class="invalid-feedback">
                        {{ $errors->first('allowance_type_id') }}
                      </div>
                      @endif
                 
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">{{ trans('panel.expenses_type.fields.name') }}<span class="text-danger"> *</span></label>
               
                    <div class="form-group has-default bmd-form-group">
                      <input placeholder="Expenses type name" class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" type="text" name="name" id="name" value="{{$expensesType->name}}" maxlength="200" required>
                      @if($errors->has('name'))
                      <div class="invalid-feedback">
                        {{ $errors->first('name') }}
                      </div>
                      @endif
                    </div>
                
                </div>
              </div>
              <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">{{ trans('panel.expenses_type.fields.rate') }}</label>
                 
                    <div class="form-group has-default bmd-form-group">
                      <input class="form-control {{ $errors->has('rate') ? 'is-invalid' : '' }}" type="" name="rate" id="rate" value="{{$expensesType->rate}}" pattern="^\d*(\.\d{0,2})?$" placeholder="0.00">
                      @if($errors->has('display_name'))
                      <div class="invalid-feedback">
                        {{ $errors->first('rate') }}
                      </div>
                      @endif
                    </div>
                
                </div>
              </div>
              <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">Odoo Category Code</label>
                    <div class="form-group has-default bmd-form-group">
                      <input class="form-control {{ $errors->has('odoo_category_code') ? 'is-invalid' : '' }}" type="text" name="odoo_category_code" id="odoo_category_code" value="{{ old('odoo_category_code', $expensesType->odoo_category_code) }}" maxlength="64" placeholder="e.g. MIL">
                      <small class="form-text text-muted">Code of the Odoo expense category (shared by Odoo). Checked expenses of this type are sent to Odoo only when this is filled.</small>
                      @if($errors->has('odoo_category_code'))
                      <div class="invalid-feedback">
                        {{ $errors->first('odoo_category_code') }}
                      </div>
                      @endif
                    </div>
                </div>
              </div>
            </div>
            <div class="pull-right">
              {{ Form::submit('Update', array('class' => 'btn btn-theme')) }}
            </div>
            {{ Form::close() }}
        </div>
      </div>
    </div>
  </div>

  <script src="{{ url('/').'/'.asset('assets/js/validation_users.js') }}"></script>
</x-app-layout>
