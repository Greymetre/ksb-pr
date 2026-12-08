{{-- Edit / delete task departments straight from the "Task Department" dropdown.
     Used by tasks/create, tasks/edit and tasks/show. Needs a select#task_department_id on the page.
     Icons show only with the task_department_edit / task_department_delete permissions. --}}
@php
   $canEditTaskDept = auth()->user()->can('task_department_edit');
   $canDeleteTaskDept = auth()->user()->can('task_department_delete');
@endphp

@if($canEditTaskDept)

<div class="modal fade" id="editTaskDepartmentModal" tabindex="-1">
   <div class="modal-dialog">
      <form id="editTaskDepartmentForm">
         <input type="hidden" id="editTaskDepartmentId">
         <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Edit Department</h5></div>
            <div class="modal-body">
               <input id="editTaskDepartmentName" class="form-control" placeholder="Department Name" maxlength="191" required>
            </div>
            <div class="modal-footer">
               <button type="submit" id="editTaskDepartmentBtn" class="btn btn-primary mx-1">Update</button>
               <button type="button" class="btn btn-primary" data-dismiss="modal">Close</button>
            </div>
         </div>
      </form>
   </div>
</div>
@endif

<style>
   .task-dept-opt { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
   .task-dept-opt .task-dept-name { overflow: hidden; text-overflow: ellipsis; }
   .task-dept-actions { white-space: nowrap; }
   .task-dept-action { cursor: pointer; padding: 2px 6px; border-radius: 4px; opacity: .75; }
   .task-dept-action:hover { opacity: 1; background: rgba(255, 255, 255, .12); }
   .task-dept-action.edit { color: #f0ad4e; }
   .task-dept-action.delete { color: #ef5350; }
</style>

<script>
$(function () {
   var $sel = $('#task_department_id');
   if (!$sel.length) return;

   var canEdit = @json($canEditTaskDept);
   var canDelete = @json($canDeleteTaskDept);
   var urlTpl = @json(route('task-departments.update', '__ID__'));
   var token = $('meta[name="csrf-token"]').attr('content');

   function deptUrl(id) { return urlTpl.replace('__ID__', encodeURIComponent(id)); }

   function errorMessage(xhr, fallback) {
      return (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : fallback;
   }

   function templateResult(data) {
      if (!data.id) return data.text;
      if (data.id === '__add__') return $('<span style="color:green;"></span>').text(data.text);
      if (!canEdit && !canDelete) return data.text;

      var $opt = $('<span class="task-dept-opt"></span>');
      $('<span class="task-dept-name"></span>').text($.trim(data.text)).appendTo($opt);
      var $actions = $('<span class="task-dept-actions"></span>').appendTo($opt);
      if (canEdit) $('<i class="fa fa-pencil task-dept-action edit" data-action="edit" title="Edit"></i>').attr('data-id', data.id).appendTo($actions);
      if (canDelete) $('<i class="fa fa-trash task-dept-action delete" data-action="delete" title="Delete"></i>').attr('data-id', data.id).appendTo($actions);
      return $opt;
   }

   // The layout runs $('.select2').select2() in its own ready handler, after this one,
   // which would wipe the custom template. Initialise once all ready handlers are done.
   setTimeout(function () {
      if ($sel.hasClass('select2-hidden-accessible')) $sel.select2('destroy');
      $sel.select2({ width: '100%', templateResult: templateResult });
   }, 0);

   // Select2 picks an option on mouseup. Catch clicks on the icons in the capture
   // phase, so clicking an icon edits/deletes instead of selecting the department.
   ['mousedown', 'mouseup', 'click'].forEach(function (evt) {
      document.addEventListener(evt, function (e) {
         var el = e.target.closest ? e.target.closest('.task-dept-action') : null;
         if (!el) return;
         e.preventDefault();
         e.stopPropagation();
         if (evt !== 'mouseup') return;

         var id = el.getAttribute('data-id');
         $sel.select2('close');
         if (el.getAttribute('data-action') === 'edit') openEdit(id);
         else deleteDepartment(id);
      }, true);
   });

   function optionFor(id) {
      return $sel.find('option').filter(function () { return this.value === String(id); });
   }

   function openEdit(id) {
      $('#editTaskDepartmentId').val(id);
      $('#editTaskDepartmentName').val($.trim(optionFor(id).text()));
      $('#editTaskDepartmentModal').modal('show');
   }

   $('#editTaskDepartmentModal').on('shown.bs.modal', function () {
      $('#editTaskDepartmentName').trigger('focus');
   });

   $('#editTaskDepartmentForm').on('submit', function (e) {
      e.preventDefault();
      var id = $('#editTaskDepartmentId').val();
      var name = $.trim($('#editTaskDepartmentName').val());
      if (!name) { alert('Please enter a department name.'); return; }

      var $btn = $('#editTaskDepartmentBtn').prop('disabled', true);
      $.ajax({
         url: deptUrl(id),
         type: 'POST',
         data: { _method: 'PUT', name: name },
         headers: { 'X-CSRF-TOKEN': token },
         success: function (res) {
            if (!res.status) { alert(res.message || 'Failed to update department.'); return; }
            // Swap in a fresh <option>: Select2 caches the text of the old one.
            var current = $sel.val();
            optionFor(id).replaceWith($('<option></option>').val(id).text(res.data.name));
            $sel.val(current).trigger('change');
            $('#editTaskDepartmentModal').modal('hide');
         },
         error: function (xhr) { alert(errorMessage(xhr, 'Failed to update department. Please try again.')); },
         complete: function () { $btn.prop('disabled', false); }
      });
   });

   function deleteDepartment(id) {
      var name = $.trim(optionFor(id).text());
      if (!confirm('Delete department "' + name + '"?')) return;

      $.ajax({
         url: deptUrl(id),
         type: 'POST',
         data: { _method: 'DELETE' },
         headers: { 'X-CSRF-TOKEN': token },
         success: function (res) {
            if (!res.status) { alert(res.message || 'Failed to delete department.'); return; }
            var wasSelected = $sel.val() === String(id);
            optionFor(id).remove();
            if (wasSelected) $sel.val('');
            $sel.trigger('change');
         },
         error: function (xhr) { alert(errorMessage(xhr, 'Failed to delete department. Please try again.')); }
      });
   }
});
</script>
