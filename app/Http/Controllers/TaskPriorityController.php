<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Department;
use App\Models\TaskPriority;
use App\Models\Tasks;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use DataTables;
use Validator;
use Gate;
use Excel;
use App\Exports\DepartmentExport;



class TaskPriorityController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function __construct()
    {
        $this->middleware('auth');
        $this->departments = new Department();
        $this->path = 'departments';
    }



    public function index(Request $request)
    {
        
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        
    }
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first()], 422);
        }
        $name = trim($request->name);

        $taskPriority=TaskPriority::create([
            'name' => $name,
            'created_by' => Auth::user()->id,
            'active' => 'Y'
        ]);

        return response()->json(['status' => true, 'message' => 'Priority added successfully!','data'=>$taskPriority]);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        
    }


    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        if (!Auth::user()->can('task_priority_edit')) {
            return response()->json(['status' => false, 'message' => 'You do not have permission to edit priorities.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:191',
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first()], 422);
        }

        $taskPriority = TaskPriority::find($id);
        if (!$taskPriority) {
            return response()->json(['status' => false, 'message' => 'Priority not found.'], 404);
        }

        $taskPriority->name = trim($request->name);
        $taskPriority->save();

        return response()->json(['status' => true, 'message' => 'Priority updated successfully!', 'data' => $taskPriority]);
    }


    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        if (!Auth::user()->can('task_priority_delete')) {
            return response()->json(['status' => false, 'message' => 'You do not have permission to delete priorities.'], 403);
        }

        $taskPriority = TaskPriority::find($id);
        if (!$taskPriority) {
            return response()->json(['status' => false, 'message' => 'Priority not found.'], 404);
        }

        $usedIn = Tasks::where('task_priority_id', $id)->count();
        if ($usedIn > 0) {
            return response()->json([
                'status' => false,
                'message' => "This priority is used in {$usedIn} task(s), so it cannot be deleted. You can rename it instead.",
            ], 422);
        }

        $taskPriority->delete();
        return response()->json(['status' => true, 'message' => 'Priority deleted successfully!']);
    }

    public function active(Request $request)
    {

        if (Department::where('id', $request['id'])->update(['active' => ($request['active'] == 'Y') ? 'N' : 'Y'])) {
            $message = ($request['active'] == 'Y') ? 'Inactive' : 'Active';
            return response()->json(['status' => 'success', 'message' => 'Department ' . $message . ' Successfully!']);
        }
        return response()->json(['status' => 'error', 'message' => 'Error in Status Update']);
    }

    public function department_report_download(Request $request)
    {
        if ($request->export_department_report) {

            abort_if(Gate::denies('department_report_download'), Response::HTTP_FORBIDDEN, '403 Forbidden');
            if (ob_get_contents()) ob_end_clean();
            ob_start();

            return Excel::download(new DepartmentExport($request), 'departments.xlsx');
        }
    }
}
