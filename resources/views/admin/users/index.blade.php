@extends('layouts.app')

@section('content')
<div class="mx-auto px-4 py-8">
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
                        <option value="first_name" {{ request('sort') == 'first_name' ? 'selected' : '' }}>First Name</option>
                        <option value="last_name" {{ request('sort') == 'last_name' ? 'selected' : '' }}>Last Name</option>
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

                <div class="form-control">
                    <label class="label">
                        <span class="label-text">Online Status</span>
                    </label>
                    <select name="online_status" class="select select-bordered">
                        <option value="">All Status</option>
                        <option value="online" {{ request('online_status') == 'online' ? 'selected' : '' }}>🟢 Online</option>
                        <option value="offline" {{ request('online_status') == 'offline' ? 'selected' : '' }}>⚫ Offline</option>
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
            <x-data-table
                :headers="[
                    'Avatar',
                    ['label' => 'Name', 'key' => 'name', 'sortable' => true],
                    ['label' => 'Email', 'key' => 'email', 'sortable' => true],
                    ['label' => 'Employee ID', 'key' => 'employee_id', 'sortable' => true],
                    ['label' => 'Department', 'key' => 'department', 'sortable' => true],
                    ['label' => 'Type', 'key' => 'type', 'sortable' => true],
                    ['label' => 'Online Status', 'key' => 'online_status', 'sortable' => true],
                    ['label' => 'Verification', 'key' => 'verification', 'sortable' => true],
                    'Actions'
                ]"
                emptyMessage="No users found"
                emptyIcon="users">
                @foreach($users as $user)
                    <tr class="hover">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="avatar">
                                <div class="w-12 rounded-full">
                                    <img src="{{ $user->avatar ? asset('storage/' . $user->avatar) : asset('images/default-avatar.png') }}" alt="{{ $user->name }}">
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap" data-name="{{ $user->name }}">
                            <div class="font-bold">{{ $user->name }}</div>
                            <div class="text-sm opacity-50">{{ $user->last_seen }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap" data-email="{{ $user->email }}">{{ $user->email }}</td>
                        <td class="px-6 py-4 whitespace-nowrap" data-employee_id="{{ $user->employee_id }}">
                            <code class="badge badge-ghost">{{ $user->employee_id }}</code>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap" data-department="{{ $user->department_name ?? '' }}">
                            {{ $user->department_name ?? 'N/A' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap" data-type="{{ $user->type ?? '' }}">
                            {!! $user->formatted_type !!}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap" data-online_status="{{ $user->is_online ? 'online' : 'offline' }}">
                            @if($user->is_online)
                                <span class="badge badge-success gap-2">
                                    <span class="h-2 w-2 rounded-full bg-white animate-pulse"></span>
                                    Online
                                </span>
                            @else
                                <span class="badge badge-ghost gap-2">
                                    <span class="h-2 w-2 rounded-full bg-gray-400"></span>
                                    Offline
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap" data-verification="{{ $user->email_verified_at ? 'verified' : 'pending' }}">
                            {!! $user->verification_status !!}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex gap-2">
                                @if($user->canResendVerification())
                                    <button onclick="resendVerification({{ $user->id }})"
                                            class="btn btn-sm btn-warning"
                                            title="Resend Verification Email">
                                        <i data-lucide="mail" class="w-4 h-4"></i>
                                    </button>
                                @endif

                                <button onclick="showUser({{ $user->id }})" class="btn btn-sm btn-primary" title="View Details">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </button>

                                <button onclick="editUser({{ $user->id }})" class="btn btn-sm btn-info" title="Edit User">
                                    <i data-lucide="edit" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-data-table>

            <!-- Pagination -->
            <div class="mt-6">
                {{ $users->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Create User Modal -->
<x-modal id="createUserModal" title="Create New User" size="lg">
    <form method="POST" action="{{ route('admin.users.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="form-control mb-4">
            <label class="label">
                <span class="label-text">First Name *</span>
            </label>
            <input type="text" name="first_name" class="input input-bordered" required value="{{ old('first_name') }}">
            @error('first_name')
                <label class="label">
                    <span class="label-text-alt text-error">{{ $message }}</span>
                </label>
            @enderror
        </div>

        <div class="form-control mb-4">
            <label class="label">
                <span class="label-text">Last Name *</span>
            </label>
            <input type="text" name="last_name" class="input input-bordered" required value="{{ old('last_name') }}">
            @error('last_name')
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

        <div class="flex justify-end gap-3">
            <button type="button" class="btn" onclick="window['createUserModal'].close()">Cancel</button>
            <button type="submit" class="btn btn-primary">Create User & Send Email</button>
        </div>
    </form>
</x-modal>

<!-- Show User Modal -->
<x-modal id="showUserModal" title="User Details" size="lg">
    <div id="showUserContent">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Avatar -->
            <div class="md:col-span-2 flex justify-center">
                <div class="avatar">
                    <div class="w-32 rounded-full ring ring-primary ring-offset-base-100 ring-offset-2">
                        <img id="show-avatar" src="" alt="User Avatar">
                    </div>
                </div>
            </div>

            <!-- Hash ID -->
            <div class="md:col-span-2">
                <div class="alert alert-info">
                    <i class="fas fa-fingerprint"></i>
                    <div>
                        <div class="font-semibold">Hash ID</div>
                        <code id="show-hash-id" class="text-sm">Loading...</code>
                    </div>
                </div>
            </div>

            <!-- Name -->
            <div>
                <label class="label">
                    <span class="label-text font-semibold">Full Name</span>
                </label>
                <div id="show-name" class="text-base">-</div>
            </div>

            <!-- Email -->
            <div>
                <label class="label">
                    <span class="label-text font-semibold">Email</span>
                </label>
                <div id="show-email" class="text-base">-</div>
            </div>

            <!-- Employee ID -->
            <div>
                <label class="label">
                    <span class="label-text font-semibold">Employee ID</span>
                </label>
                <code id="show-employee-id" class="badge badge-ghost badge-lg">-</code>
            </div>

            <!-- Type -->
            <div>
                <label class="label">
                    <span class="label-text font-semibold">User Type</span>
                </label>
                <div id="show-type" class="text-base">-</div>
            </div>

            <!-- Department -->
            <div>
                <label class="label">
                    <span class="label-text font-semibold">Department</span>
                </label>
                <div id="show-department" class="text-base">-</div>
            </div>

            <!-- Status -->
            <div>
                <label class="label">
                    <span class="label-text font-semibold">Account Status</span>
                </label>
                <div id="show-status" class="text-base">-</div>
            </div>

            <!-- Verification Status -->
            <div>
                <label class="label">
                    <span class="label-text font-semibold">Verification Status</span>
                </label>
                <div id="show-verification-status" class="text-base">-</div>
            </div>

            <!-- Last Seen -->
            <div>
                <label class="label">
                    <span class="label-text font-semibold">Last Seen</span>
                </label>
                <div id="show-last-seen" class="text-base">-</div>
            </div>

            <!-- Created At -->
            <div>
                <label class="label">
                    <span class="label-text font-semibold">Created At</span>
                </label>
                <div id="show-created-at" class="text-base">-</div>
            </div>

            <!-- Updated At -->
            <div>
                <label class="label">
                    <span class="label-text font-semibold">Updated At</span>
                </label>
                <div id="show-updated-at" class="text-base">-</div>
            </div>
        </div>
    </div>

    <div class="flex justify-end gap-3 mt-6">
        <button type="button" class="btn" onclick="window['showUserModal'].close()">Close</button>
    </div>
</x-modal>

<!-- Edit User Modal -->
<x-modal id="editUserModal" title="Edit User" size="lg">
    <form id="editUserForm" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <input type="hidden" id="edit-user-id" name="user_id">

        <!-- Avatar Preview -->
        <div class="form-control mb-4">
            <label class="label">
                <span class="label-text">Current Avatar</span>
            </label>
            <div class="flex items-center gap-4">
                <div class="avatar">
                    <div class="w-16 rounded-full">
                        <img id="edit-avatar-preview" src="" alt="Avatar">
                    </div>
                </div>
                <input type="file" name="avatar" id="edit-avatar" class="file-input file-input-bordered" accept="image/*">
            </div>
        </div>

        <div class="form-control mb-4">
            <label class="label">
                <span class="label-text">First Name *</span>
            </label>
            <input type="text" name="first_name" id="edit-first-name" class="input input-bordered" required>
        </div>

        <div class="form-control mb-4">
            <label class="label">
                <span class="label-text">Last Name *</span>
            </label>
            <input type="text" name="last_name" id="edit-last-name" class="input input-bordered" required>
        </div>

        <div class="form-control mb-4">
            <label class="label">
                <span class="label-text">Email *</span>
            </label>
            <input type="email" name="email" id="edit-email" class="input input-bordered" required>
        </div>

        <div class="form-control mb-4">
            <label class="label">
                <span class="label-text">Employee ID</span>
            </label>
            <input type="text" id="edit-employee-id" class="input input-bordered" disabled>
        </div>

        <div class="form-control mb-4">
            <label class="label">
                <span class="label-text">Department *</span>
            </label>
            <select name="department_id" id="edit-department" class="select select-bordered" required>
                <option value="">Select Department</option>
            </select>
        </div>

        <div class="form-control mb-4">
            <label class="label">
                <span class="label-text">Password (Leave blank to keep current)</span>
            </label>
            <input type="password" name="password" id="edit-password" class="input input-bordered" autocomplete="new-password">
        </div>

        <div class="form-control mb-4">
            <label class="label cursor-pointer justify-start gap-3">
                <input type="checkbox" name="status" id="edit-status" class="checkbox checkbox-primary" value="1">
                <span class="label-text">Active Status</span>
            </label>
        </div>

        <div class="flex justify-end gap-3">
            <button type="button" class="btn" onclick="window['editUserModal'].close()">Cancel</button>
            <button type="submit" class="btn btn-primary">Update User</button>
        </div>
    </form>
</x-modal>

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

function showUser(userId) {
    fetch(`/admin/users/${userId}/edit`)
        .then(response => response.json())
        .then(data => {
            // Hash ID generation (using btoa for base64 encoding as a simple hash)
            const hashId = btoa(data.id + '-' + data.employee_id + '-' + Date.now()).substring(0, 16);

            document.getElementById('show-hash-id').textContent = hashId;
            document.getElementById('show-avatar').src = data.avatar_url;
            document.getElementById('show-name').textContent = data.name;
            document.getElementById('show-email').textContent = data.email;
            document.getElementById('show-employee-id').textContent = data.employee_id;
            document.getElementById('show-type').innerHTML = data.type === 'Head'
                ? '<span class="badge badge-primary">Head</span>'
                : '<span class="badge badge-ghost">' + data.type + '</span>';
            document.getElementById('show-department').textContent = data.department_name || 'N/A';
            document.getElementById('show-status').innerHTML = data.status
                ? '<span class="badge badge-success">Active</span>'
                : '<span class="badge badge-error">Inactive</span>';
            document.getElementById('show-verification-status').innerHTML = data.verification_status;
            document.getElementById('show-last-seen').textContent = data.last_seen || 'Never';
            document.getElementById('show-created-at').textContent = new Date(data.created_at).toLocaleString();
            document.getElementById('show-updated-at').textContent = new Date(data.updated_at).toLocaleString();

            window['showUserModal'].showModal();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load user details');
        });
}

function editUser(userId) {
    fetch(`/admin/users/${userId}/edit`)
        .then(response => response.json())
        .then(data => {
            // Populate form fields
            document.getElementById('edit-user-id').value = data.id;
            document.getElementById('edit-first-name').value = data.first_name;
            document.getElementById('edit-last-name').value = data.last_name;
            document.getElementById('edit-email').value = data.email;
            document.getElementById('edit-employee-id').value = data.employee_id;
            document.getElementById('edit-avatar-preview').src = data.avatar_url;
            document.getElementById('edit-status').checked = data.status === 1;
            document.getElementById('edit-password').value = '';

            // Populate department dropdown
            const deptSelect = document.getElementById('edit-department');
            deptSelect.innerHTML = '<option value="">Select Department</option>';

            data.available_departments.forEach(dept => {
                const option = document.createElement('option');
                option.value = dept.id;
                option.textContent = `${dept.name} (${dept.code})`;
                option.selected = dept.id === data.department_id;
                deptSelect.appendChild(option);
            });

            // Set form action
            document.getElementById('editUserForm').action = `/admin/users/${userId}`;

            window['editUserModal'].showModal();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load user data for editing');
        });
}

    // Initialize Lucide icons for the current DOM
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

</script>
@endsection
