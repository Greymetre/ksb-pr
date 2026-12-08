{{-- Edit / delete task priorities straight from the "Priority" dropdown.
     Used by tasks/create, tasks/edit and tasks/show. Needs a select#task_priority_id on the page.
     Icons show only with the task_priority_edit / task_priority_delete permissions. --}}
@php
   $canEditTaskPriority = auth()->user()->can('task_priority_edit');
   $canDeleteTaskPriority = auth()->user()->can('task_priority_delete');
@endphp

@if($canEditTaskPriority)

<div class="modal fade" id="editTaskPriorityModal" tabindex="-1">
   <div class="modal-dialog">
      <form id="editTaskPriorityForm">
         <input type="hidden" id="editTaskPriorityId">
         <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Edit Priority</h5></div>
            <div class="modal-body">
               <input id="editTaskPriorityName" class="form-control" placeholder="Priority Name" maxlength="191" required>
            </div>
            <div class="modal-footer">
               <button type="submit" id="editTaskPriorityBtn" class="btn btn-primary mx-1">Update</button>
               <button type="button" class="btn btn-primary" data-dismiss="modal">Close</button>
            </div>
         </div>
      </form>
   </div>
</div>
@endif

<style>
   .task-prio-opt { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
   .task-prio-opt .task-prio-name { overflow: hidden; text-overflow: ellipsis; }
   .task-prio-actions { white-space: nowrap; }
   .task-prio-action { cursor: pointer; padding: 2px 6px; border-radius: 4px; opacity: .75; }
   .task-prio-action:hover { opacity: 1; background: rgba(255, 255, 255, .12); }
   .task-prio-action.edit { color: #f0ad4e; }
   .task-prio-action.delete { color: #ef5350; }
</style>

<script>
$(function () {
   var $sel = $('#task_priority_id');
   if (!$sel.length) return;

   var canEdit = @json($canEditTaskPriority);
   var canDelete = @json($canDeleteTaskPriority);
   var urlTpl = @json(route('task-priorities.update', '__ID__'));
   var token = $('meta[name="csrf-token"]').attr('content');

   function priorityUrl(id) { return urlTpl.replace('__ID__', encodeURIComponent(id)); }

   function errorMessage(xhr, fallback) {
      return (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : fallback;
   }

   function templateResult(data) {
      if (!data.id) return data.text;
      if (data.id === '__add__') return $('<span style="color:green;"></span>').text(data.text);
      if (!canEdit && !canDelete) return data.text;

      var $opt = $('<span class="task-prio-opt"></span>');
      $('<span class="task-prio-name"></span>').text($.trim(data.text)).appendTo($opt);
      var $actions = $('<span class="task-prio-actions"></span>').appendTo($opt);
      if (canEdit) $('<i class="fa fa-pencil task-prio-action edit" data-action="edit" title="Edit"></i>').attr('data-id', data.id).appendTo($actions);
      if (canDelete) $('<i class="fa fa-trash task-prio-action delete" data-action="delete" title="Delete"></i>').attr('data-id', data.id).appendTo($actions);
      return $opt;
   }

   // The layout runs $('.select2').select2() in its own ready handler, after this one,
   // which would wipe the custom template. Initialise once all ready handlers are done.
   setTimeout(function () {
      if ($sel.hasClass('select2-hidden-accessible')) $sel.select2('destroy');
      $sel.select2({ width: '100%', templateResult: templateResult });
   }, 0);

   // Select2 picks an option on mouseup. Catch clicks on the icons in the capture
   // phase, so clicking an icon edits/deletes instead of selecting the priority.
   ['mousedown', 'mouseup', 'click'].forEach(function (evt) {
      document.addEventListener(evt, function (e) {
         var el = e.target.closest ? e.target.closest('.task-prio-action') : null;
         if (!el) return;
         e.preventDefault();
         e.stopPropagation();
         if (evt !== 'mouseup') return;

         var id = el.getAttribute('data-id');
         $sel.select2('close');
         if (el.getAttribute('data-action') === 'edit') openEdit(id);
         else deletePriority(id);
      }, true);
   });

   function optionFor(id) {
      return $sel.find('option').filter(function () { return this.value === String(id); });
   }

   function openEdit(id) {
      $('#editTaskPriorityId').val(id);
      $('#editTaskPriorityName').val($.trim(optionFor(id).text()));
      $('#editTaskPriorityModal').modal('show');
   }

   $('#editTaskPriorityModal').on('shown.bs.modal', function () {
      $('#editTaskPriorityName').trigger('focus');
   });

   $('#editTaskPriorityForm').on('submit', function (e) {
      e.preventDefault();
      var id = $('#editTaskPriorityId').val();
      var name = $.trim($('#editTaskPriorityName').val());
      if (!name) { alert('Please enter a priority name.'); return; }

      var $btn = $('#editTaskPriorityBtn').prop('disabled', true);
      $.ajax({
         url: priorityUrl(id),
         type: 'POST',
         data: { _method: 'PUT', name: name },
         headers: { 'X-CSRF-TOKEN': token },
         success: function (res) {
            if (!res.status) { alert(res.message || 'Failed to update priority.'); return; }
            // Swap in a fresh <option>: Select2 caches the text of the old one.
            var current = $sel.val();
            optionFor(id).replaceWith($('<option></option>').val(id).text(res.data.name));
            $sel.val(current).trigger('change');
            $('#editTaskPriorityModal').modal('hide');
         },
         error: function (xhr) { alert(errorMessage(xhr, 'Failed to update priority. Please try again.')); },
         complete: function () { $btn.prop('disabled', false); }
      });
   });

   function deletePriority(id) {
      var name = $.trim(optionFor(id).text());
      if (!confirm('Delete priority "' + name + '"?')) return;

      $.ajax({
         url: priorityUrl(id),
         type: 'POST',
         data: { _method: 'DELETE' },
         headers: { 'X-CSRF-TOKEN': token },
         success: function (res) {
            if (!res.status) { alert(res.message || 'Failed to delete priority.'); return; }
            var wasSelected = $sel.val() === String(id);
            optionFor(id).remove();
            if (wasSelected) $sel.val('');
            $sel.trigger('change');
         },
         error: function (xhr) { alert(errorMessage(xhr, 'Failed to delete priority. Please try again.')); }
      });
   }
});
</script>
