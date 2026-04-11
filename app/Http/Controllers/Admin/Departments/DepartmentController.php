<?php

namespace App\Http\Controllers\Admin\Departments;

use App\Http\Controllers\Controller;
use App\Http\Requests\Department\DepartmentRequest;
use App\Models\Department;
use App\Models\DocumentTag;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DepartmentController extends Controller
{
    use AuthorizesRequests;

    public function index()
    {
        $sort = request()->get('sort', 'name');
        $direction = request()->get('direction', 'asc');

        // Validate sort field
        $allowedSorts = ['name', 'code', 'status'];
        if (!in_array($sort, $allowedSorts)) {
            $sort = 'name';
        }

        $departments = Department::where('name', 'not like', '%Admin%')
            ->orderBy($sort, $direction)
            ->paginate(8)
            ->appends(['sort' => $sort, 'direction' => $direction]);

        // Get document tags without department assigned (general tags that can be attached)
        $availableDocumentTags = DocumentTag::where('status', true)
            ->get();

        return view('admin.departments.index', compact('departments', 'availableDocumentTags'));
    }

    public function store(DepartmentRequest $request)
    {
        try {
            $code = $this->generateCodeTitle($request->input('title'));

            $data = [
                'name' => $request->input('title'),
                'code' => $code,
                'status' => $request->has('status') ? 1 : 0
            ];

            if ($request->hasFile('logo')) {
                $logoPath = $request->file('logo')->store('departments/logos', 'public');
                $data['logo'] = $logoPath;
            }

            $department = Department::create($data);

            // Attach document tags if provided
            $tagIds = array_filter($request->input('document_tags', []));
            if (!empty($tagIds)) {
                $department->documentTags()->sync($tagIds);
            }

            return redirect()
                ->route('admin.departments.index')
                ->with('success', 'Department created successfully');
        } catch (\Exception $e) {
            Log::error('Department creation failed: ' . $e->getMessage());
            return back()
                ->withInput()
                ->with('error', 'Department creation failed');
        }
    }

    public function edit($id)
    {
        $department = Department::findOrFail($id);


        // Get document tags for this department
        $departmentTags = $department->documentTags()->get(['document_tags.id', 'name', 'slug']);

        // Get all active tags (for selection - tags can be shared)
        $availableTags = DocumentTag::where('status', true)
            ->whereNotIn('id', $departmentTags->pluck('id'))
            ->get(['id', 'name', 'slug']);

        return response()->json([
            'id' => $department->id,
            'name' => $department->name,
            'code' => $department->code,
            'description' => $department->description,
            'status' => $department->status,
            'logo' => $department->logo,
            'logo_url' => $department->getLogoUrl(),
            'active_users_count' => $department->getActiveUsersCount(),
            'total_users_count' => $department->getTotalUsersCount(),
            'created_at' => $department->created_at,
            'updated_at' => $department->updated_at,
            'document_tags' => $departmentTags,
            'available_tags' => $availableTags
        ]);
    }
    /**
     * @param DepartmentRequest|\Illuminate\Http\Request $request
     */

    public function update(DepartmentRequest $request, $id)
    {
        try {
            $department = Department::findOrFail($id);

            //if only generate new code based on the title(name)
            $code = $request->input('title') !== $department->name
                ? $this->generateCodeTitle($request->input('title'))
                : $department->code;


            $data = [
                'name' => $request->input('title'),
                'code' => $code,
                'description' => $request->input('description') ?? $department->description,
                'status' => $request->has('status') ? 1 : 0
            ];

            if ($request->hasFile('logo')) {
                if ($department->logo && Storage::disk('public')->exists($department->logo)) {
                    Storage::disk('public')->delete($department->logo);
                };

                $logoPath = $request->file('logo')->store('departments/logos', 'public');
                $data['logo'] = $logoPath;
            }

            $department->update($data);

            $tagIds = array_filter($request->input('document_tags', []));
            $department->documentTags()->sync($tagIds);

            return redirect()
                ->route('admin.departments.index')
                ->with('success', 'Department updated successfully');
        } catch (\Exception $e) {
            Log::error('Department update failed' . $e->getMessage());
            return back()
                ->withInput()
                ->with('error', 'Department update failed');
        }
    }

    public function users($id)
    {
        $department = Department::findOrFail($id);

        $users = User::where('department_id', $id)
            ->orderBy('name')
            ->paginate(10);

        $availableUsers = User::where(function ($query) use ($id) {
                $query->whereNull('department_id')
                      ->orWhere('department_id', '!=', $id);
            })
            ->where('first_name', 'not like', '%Admin%')
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'email'])
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->first_name . ' ' . $user->last_name,
                    'email' => $user->email,
                ];
            });

        $users->getCollection()->transform(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->first_name . ' ' . $user->last_name,
                'email' => $user->email,
            ];
        });

        return response()->json([
            'department' => [
                'id' => $department->id,
                'name' => $department->name,
                'code' => $department->code
            ],
            'users' => $users,
            'available_users' => $availableUsers
        ]);
    }

    public function assignUser(Request $request, $id)
    {
        $request->validate(
            [
                'user_id' => 'required|exists:users,id'
            ]
        );

        try {
            $department = Department::findOrFail($id);
            $user = User::findOrFail($request->user_id);

            if ($user->department_id && $user->department_id != $id) {
                return back()->with('error', 'User is already assigned to another department.');
            }

            $user->department_id = $id;
            $user->save();

            return back()->with('success', 'User assigned successfully.');
        } catch (\Exception $e) {
        }
    }
    public function removeUser(Request $request, $id)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id'
        ]);

        try {
            $department = Department::findOrFail($id);
            $user = User::findOrFail($request->user_id);

            if ($user->department_id != $id) {
                return back()->with('error', 'User is not in this department.');
            }

            $user->department_id = null;
            $user->save();

            return back()->with('success', 'User removed successfully.');
        } catch (\Exception $e) {
            Log::error('User removal failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to remove user.');
        }
    }

    public function documentTags($id)
    {
        $department = Department::findOrFail($id);
        $tags = $department->documentTags()
            ->with('workflows')
            ->get()
            ->map(function ($tag) {
                return [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                    'description' => $tag->description,
                    'status' => $tag->status,
                    'workflows_count' => $tag->workflows->count(),
                    'created_at' => $tag->created_at
                ];
            });

        return response()->json([
            'department' => [
                'id' => $department->id,
                'name' => $department->code,
                'code' => $department->code
            ],
            'document_tags' => $tags
        ]);
    }

    public function workflowWithTags($id)
    {
        $department = Department::findOrFail($id);
        $workflows = $department->getWorkflowsWithTags()
            ->with(['documentTags'])
            ->get()
            ->map(function ($workflow) use ($department) {
                return [
                    'id' => $workflow->id,
                    'transaction_name' => $workflow->transaction_name,
                    'description' => $workflow->description,
                    'classification' => $workflow->classification,
                    'status' => $workflow->status,
                    'tags_from_department' =>  $workflow->documentTags
                        ->where('department_id', $department->id)
                        ->values()
                        ->map(function ($tag) {
                            return [
                                'id' => $tag->id,
                                'name' => $tag->name,
                                'is_required' => $tag->pivot->is_required
                            ];
                        }),
                ];
            });

        return response()->json([
            'department' => [
                'id' => $department->id,
                'name' => $department->name
            ],
            'workflows' => $workflows
        ]);
    }

    public function activeDocumentTags($id)
    {
        $department = Department::findOrFail($id);
        $tags = $department->getActiveDocumentTags()
            ->get(['id', 'name', 'slug']);

        return response()->json($tags);
    }

    /**
     * Generate a department code from title
     */
    private function generateCodeTitle($title)
    {
        // Convert to uppercase and remove special characters
      $words = preg_split('/\s+/', trim($title), -1, PREG_SPLIT_NO_EMPTY);
        $code = '';

        foreach ($words as $word) {
            $code .= strtoupper(substr($word, 0, 1));
        }

        //Unique
        $baseCode = $code;
        $counter = 1;
        while (Department::where('code', $baseCode)->exists()) {
            $code = $baseCode . $counter;
            $counter++;
        }
        
        return $code;
    }
}
