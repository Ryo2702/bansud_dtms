<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AssignStaff;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        if ($user->type !== 'Head') {
            abort(403, 'Unauthorized');
        }

        $showArchived = $request->get('archived', false);

        $query = AssignStaff::where('department_id', $user->department_id);

        if ($showArchived) {
            $query->where('is_archived', true);
        } else {
            $query->where('is_archived', false);
        }

        $staffs = $query->orderBy('full_name')->paginate(10);

        $departments = Department::orderBy('name')->get();

        return view('staff.index', compact('staffs', 'departments', 'showArchived'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        if ($user->type !== 'Head') {
            abort(403, 'Unauthorized');
        }

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'position' => 'nullable|string|max:255',
            'role' => 'required|string|in:Personnel,Staff',
        ]);

        $validated['department_id'] = $user->department_id;

        $staff = AssignStaff::create($validated);

        // Return JSON for AJAX requests
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Staff created successfully',
                'staff' => $staff
            ]);
        }

        return redirect()->back()->with('success', 'Success Staff Created');
    }

    public function update(Request $request, AssignStaff $staff) {

        $user = Auth::user();

        if ($user->type !== 'Head') {
            abort(403, 'Unauthorized');
        }

        if ($staff->department_id !== $user->department_id) {
            abort(403, 'Unauthorize person');
        }
        $validated = $request->validate([
            'full_name' => [
                'required',
                'string',
                Rule::unique('assign_staff', 'full_name')->ignore($staff->id)->where('department_id', $user->department_id)
            ],
            'position' => 'nullable|string|max:255',
            'role' => [
                'required',
                'string',
                'in:Personnel,Staff',
                Rule::unique('assign_staff','role')->ignore($staff->id)->where('department_id', $user->department_id)
            ]
        ]);

        $staff->update($validated);

        return redirect()->back()->with('success', 'Staff Updated');
    }

    public function archive(AssignStaff $staff)
    {
        $user = Auth::user();

        if ($user->type !== 'Head') {
            abort(403, 'Unauthorized');
        }

        if ($staff->department_id !== $user->department_id) {
            abort(403, 'Unauthorized person');
        }

        $staff->update([
            'is_archived' => true,
            'is_active' => false,
        ]);

        return redirect()->back()->with('success', 'Staff archived successfully');
    }

    public function unarchive(AssignStaff $staff)
    {
        $user = Auth::user();

        if ($user->type !== 'Head') {
            abort(403, 'Unauthorized');
        }

        if ($staff->department_id !== $user->department_id) {
            abort(403, 'Unauthorized person');
        }

        $staff->update([
            'is_archived' => false,
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', 'Staff restored successfully');
    }

}
