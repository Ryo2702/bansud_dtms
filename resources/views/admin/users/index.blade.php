@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold">User Management</h1>
        <button onclick="openCreateModal()" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add New User
        </button>
    </div>

    <!-- Success/Error Messages -->
    @if(session('success'))
        <div class="alert alert-success mb-4">
            <i class="fas fa-check-circle"></i>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-error mb-4">
            <i class="fas fa-exclamation-circle"></i>
            {{ session('error') }}
        </div>
    @endif

    <!-- Filters -->
    <div class="card bg-base-100 shadow-xl mb-6">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="form-control">
                    <label class="label">
                        <span class="label-text">Sort By</span>
                    </label>
                    <select name="sort" class="select select-bordered">
                        <option value="name" {{ request('sort') == 'name' ? 'selected' : '' }}>Name</option>
                        <option value="email" {{ request('sort') == 'email' ? 'selected' : '' }}>Email</option>
                        <option value="type" {{ request('sort') == 'type' ? 'selected' : '' }}>Type</option>
                        <option value="status" {{ request('sort') == 'status' ? 'selected' : '' }}>Status</option>
                        <option value="created_at" {{ request('sort') == 'created_at' ? 'selected' : '' }}>Created Date</option>
                    </select>
                </div>

                <div class="form-control">
                    <label class="label">
                        <span class="label-text">Direction</span>
                    </label>
                    <select name="direction" class="select select-bordered">
                        <option value="asc" {{ request('direction') == 'asc' ? 'selected' : '' }}>Ascending</option>
                        <option value="desc" {{ request('direction') == 'desc' ? 'selected' : '' }}>Descending</option>
                    </select>
                </div>

                <div class="form-control">
                    <label class="label">
                        <span class="label-text">User Type</span>
                    </label>
                    <select name="type" class="select select-bordered">
                        <option value="">All Types</option>
                        <option value="Head" {{ request('type') == 'Head' ? 'selected' : '' }}>Head</option>
                    </select>
                </div>

                <div class="form-control">
                    <label class="label">
                        <span class="label-text">Verification Status</span>
                    </label>
                    <select name="verification_status" class="select select-bordered">
                        <option value="">All Status</option>
                        <option value="pending" {{ request('verification_status') == 'pending' ? 'selected' : '' }}>🔴 Pending</option>
                        <option value="verified" {{ request('verification_status') == 'verified' ? 'selected' : '' }}>🟢 Active</option>
                        <option value="expired" {{ request('verification_status') == 'expired' ? 'selected' : '' }}>⏰ Expired</option>
                    </select>
                </div>

                <div class="form-control md:col-span-4 flex flex-row gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-ghost">
                        <i class="fas fa-undo"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card bg-base-100 shadow-xl">
        <div class="card-body">
            <div class="overflow-x-auto">
                <table class="table table-zebra w-full">
                    <thead>
                        <tr>
                            <th>Avatar</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Employee ID</th>
                            <th>Department</th>
                            <th>Type</th>
                            <th>Verification Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td>
                                    <div class="avatar">
                                        <div class="w-12 rounded-full">
                                            <img src="{{ $user->avatar ? asset('storage/' . $user->avatar) : asset('images/default-avatar.png') }}" alt="{{ $user->name }}">
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="font-bold">{{ $user->name }}</div>
                                    <div class="text-sm opacity-50">{{ $user->last_seen }}</div>
                                </td>
                                <td>{{ $user->email }}</td>
                                <td><code class="badge badge-ghost">{{ $user->employee_id }}</code></td>
                                <td>{{ $user->department_name ?? 'N/A' }}</td>
                                <td>{!! $user->formatted_type !!}</td>
                                <td>{!! $user->verification_status !!}</td>
                                <td>
                                    <div class="flex gap-2">
                                        @if($user->canResendVerification())
                                            <button onclick="resendVerification({{ $user->id }})" 
                                                    class="btn btn-sm btn-warning" 
                                                    title="Resend Verification Email">
                                                <i class="fas fa-envelope"></i>
                                            </button>
                                        @endif
                                        
                                        <button onclick="editUser({{ $user->id }})" class="btn btn-sm btn-info">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        
                                        <button onclick="deleteUser({{ $user->id }})" class="btn btn-sm btn-error">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-8">
                                    <i class="fas fa-users text-4xl text-gray-300 mb-4"></i>
                                    <p class="text-gray-500">No users found</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-6">
                {{ $users->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Create User Modal -->
<dialog id="createUserModal" class="modal">
    <div class="modal-box w-11/12 max-w-2xl">
        <h3 class="font-bold text-lg mb-4">Create New User</h3>
        <form method="POST" action="{{ route('admin.users.store') }}" enctype="multipart/form-data">
            @csrf
            
            <div class="form-control mb-4">
                <label class="label">
                    <span class="label-text">Full Name *</span>
                </label>
                <input type="text" name="name" class="input input-bordered" required value="{{ old('name') }}">
                @error('name')
                    <label class="label">
                        <span class="label-text-alt text-error">{{ $message }}</span>
                    </label>
                @enderror
            </div>

            <div class="form-control mb-4">
                <label class="label">
                    <span class="label-text">Email *</span>
                </label>
                <input type="email" name="email" class="input input-bordered" required value="{{ old('email') }}">
                @error('email')
                    <label class="label">
                        <span class="label-text-alt text-error">{{ $message }}</span>
                    </label>
                @enderror
            </div>

            <div class="form-control mb-4">
                <label class="label">
                    <span class="label-text">Department *</span>
                </label>
                <select name="department_id" class="select select-bordered" required>
                    <option value="">Select Department</option>
                    @foreach($availableDepartments as $dept)
                        <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }} ({{ $dept->code }})
                        </option>
                    @endforeach
                </select>
                @error('department_id')
                    <label class="label">
                        <span class="label-text-alt text-error">{{ $message }}</span>
                    </label>
                @enderror
            </div>

            <div class="form-control mb-4">
                <label class="label">
                    <span class="label-text">Avatar</span>
                </label>
                <input type="file" name="avatar" class="file-input file-input-bordered" accept="image/*">
                @error('avatar')
                    <label class="label">
                        <span class="label-text-alt text-error">{{ $message }}</span>
                    </label>
                @enderror
            </div>

            <div class="alert alert-info mb-4">
                <i class="fas fa-info-circle"></i>
                <span>A verification email will be sent to the user. They will set their password after email verification.</span>
            </div>

            <div class="modal-action">
                <button type="button" class="btn" onclick="document.getElementById('createUserModal').close()">Cancel</button>
                <button type="submit" class="btn btn-primary">Create User & Send Email</button>
            </div>
        </form>
    </div>
</dialog>

<script>
function openCreateModal() {
    document.getElementById('createUserModal').showModal();
}

function resendVerification(userId) {
    if (confirm('Resend verification email to this user?')) {
        fetch(`/admin/users/${userId}/resend-verification`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert(data.message || 'Failed to resend verification email');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
        });
    }
}

function editUser(userId) {
    // Your existing edit logic
}

function deleteUser(userId) {
    // Your existing delete logic
}
</script>
@endsection