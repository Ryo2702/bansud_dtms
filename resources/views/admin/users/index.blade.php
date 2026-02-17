@extends('layouts.app')

@section('content')
<div class="mx-auto px-4 py-8">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold">Department Heads Account</h1>
        <button onclick="openCreateModal()" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors duration-150">
            <i data-lucide="plus" class="w-4 h-4 mr-2"></i> Add Department Head
        </button>
    </div>

    <!-- Filters Component -->
    <x-filter-section
        title="Head Filters"
        :filters="[
            [
                'label' => 'Sort By',
                'type' => 'select',
                'id' => 'filter-sort',
                'options' => [
                    'first_name' => 'First Name',
                    'last_name' => 'Last Name',
                    'email' => 'Email',
                    'type' => 'Type',
                    'status' => 'Status',
                    'created_at' => 'Created Date'
                ]
            ],
            [
                'label' => 'Direction',
                'type' => 'select',
                'id' => 'filter-direction',
                'options' => [
                    'asc' => 'Ascending',
                    'desc' => 'Descending'
                ]
            ],
            [
                'label' => 'User Type',
                'type' => 'select',
                'id' => 'filter-type',
                'options' => [
                    'Head' => 'Head'
                ]
            ],
            [
                'label' => 'Verification Status',
                'type' => 'select',
                'id' => 'filter-verification',
                'options' => [
                    'pending' => 'Pending',
                    'verified' => 'Active',
                    'expired' => 'Expired'
                ]
            ],
            [
                'label' => 'Online Status',
                'type' => 'select',
                'id' => 'filter-online',
                'options' => [
                    'online' => 'Online',
                    'offline' => 'Offline'
                ]
            ]
        ]"
        :showActiveFilters="true"
        :showResultsCount="true"
        resultsText="Showing {{ $users->total() }} user(s)"
        onFilterChange="applyUserFilters"
    />

    <!-- Users Table -->
    <div class="bg-white rounded-lg shadow-xl">
        <div class="p-6">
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
                            <div class="flex-shrink-0">
                                <img src="{{ $user->avatar ? asset('storage/' . $user->avatar) : asset('images/default-avatar.png') }}"
                                     alt="{{ $user->name }}"
                                     class="w-12 h-12 rounded-full object-cover">
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap" data-name="{{ $user->name }}">
                            <div class="font-bold">{{ $user->name }}</div>
                            <div class="text-sm text-gray-500">{{ $user->last_seen }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap" data-email="{{ $user->email }}">{{ $user->email }}</td>
                        <td class="px-6 py-4 whitespace-nowrap" data-employee_id="{{ $user->employee_id }}">
                            <code class="inline-flex items-center px-2 py-1 text-xs font-mono bg-gray-100 text-gray-800 rounded">{{ $user->employee_id }}</code>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap" data-department="{{ $user->department_name ?? '' }}">
                            {{ $user->department_name ?? 'N/A' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap" data-type="{{ $user->type ?? '' }}">
                            {!! $user->formatted_type !!}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap" data-online_status="{{ $user->is_online ? 'online' : 'offline' }}">
                            @if($user->is_online)
                                <span class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    <span class="h-2 w-2 rounded-full bg-green-600 animate-pulse"></span>
                                    Online
                                </span>
                            @else
                                <span class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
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
                                    <button onclick="openResendConfirmModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ $user->email }}')"
                                            class="inline-flex items-center p-2 text-sm bg-yellow-500 hover:bg-yellow-600 text-white rounded-lg transition-colors duration-150"
                                            title="Resend Verification Email">
                                        <i data-lucide="mail" class="w-4 h-4"></i>
                                    </button>
                                @endif

                                <button onclick="showUser({{ $user->id }})" class="inline-flex items-center p-2 text-sm bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors duration-150" title="View Details">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </button>

                                <button onclick="editUser({{ $user->id }})" class="inline-flex items-center p-2 text-sm bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg transition-colors duration-150" title="Edit User">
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

<!-- Resend Confirmation Modal -->
<x-modal id="resendConfirmModal" title="Confirm Resend Verification" size="md">
    <div class="mb-4">
        <div class="flex items-center p-4 mb-4 text-blue-800 bg-blue-50 rounded-lg">
            <i data-lucide="info" class="w-5 h-5 mr-3"></i>
            <div>
                <p class="text-sm font-medium">Are you sure you want to resend the verification email?</p>
            </div>
        </div>
        <div class="space-y-2 text-sm">
            <p><span class="font-semibold">Name:</span> <span id="confirm-user-name"></span></p>
            <p><span class="font-semibold">Email:</span> <span id="confirm-user-email"></span></p>
        </div>
    </div>
    <div class="flex justify-end gap-3">
        <button type="button" onclick="window['resendConfirmModal'].close()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-lg transition-colors duration-150">
            Cancel
        </button>
        <button type="button" onclick="confirmResendVerification()" class="px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white font-medium rounded-lg transition-colors duration-150">
            <i data-lucide="send" class="w-4 h-4 mr-2"></i>Resend Email
        </button>
    </div>
</x-modal>

<!-- Result Modal -->
<x-modal id="resultModal" title="" size="md">
    <div class="text-center py-4">
        <div id="result-icon" class="mx-auto mb-4"></div>
        <p id="result-message" class="text-gray-700 text-lg"></p>
    </div>
    <div class="flex justify-center mt-6">
        <button type="button" onclick="window['resultModal'].close(); location.reload();" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors duration-150">
            OK
        </button>
    </div>
</x-modal>

<!-- Create User Modal -->
<x-modal id="createUserModal" title="Create Department Head" size="lg">
    <form method="POST" action="{{ route('admin.users.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    First Name *
                </label>
                <input type="text" name="first_name" class="mt-1 block w-full h-12 px-4 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required value="{{ old('first_name') }}">
                @error('first_name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Last Name *
                </label>
                <input type="text" name="last_name" class="mt-1 block w-full h-12 px-4 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required value="{{ old('last_name') }}">
                @error('last_name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4 md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Email *
                </label>
                <input type="email" name="email" class="mt-1 block w-full h-12 px-4 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required value="{{ old('email') }}">
                @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4 md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Department *
                </label>
                <select name="department_id" class="mt-1 block w-full h-12 px-4 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                    <option value="">Select Department</option>
                    @foreach($availableDepartments as $dept)
                        <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }} ({{ $dept->code }})
                        </option>
                    @endforeach
                </select>
                @error('department_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex items-center p-4 mb-4 text-blue-800 bg-blue-50 rounded-lg">
            <i data-lucide="info" class="w-4 h-4 mr-3"></i>
            <span class="text-sm">A verification email will be sent to the user. They will set their password after email verification.</span>
        </div>

        <div class="flex justify-end gap-3">
            <button type="button" onclick="window['createUserModal'].close()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-lg transition-colors duration-150">Cancel</button>
            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors duration-150">Create User & Send Email</button>
        </div>
    </form>
</x-modal>

<!-- Show User Modal -->
<x-modal id="showUserModal" title="User Details" size="lg">
    <div id="showUserContent">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Avatar -->
            <div class="md:col-span-2 flex justify-center">
                <div class="flex-shrink-0">
                    <img id="show-avatar" src="" alt="User Avatar" class="w-32 h-32 rounded-full object-cover ring-4 ring-blue-100">
                </div>
            </div>

            <!-- Hash ID -->
            <div class="md:col-span-2">
                <div class="flex items-center p-4 text-blue-800 bg-blue-50 rounded-lg">
                    <i data-lucide="fingerprint" class="w-5 h-5 mr-3"></i>
                    <div>
                        <div class="font-semibold">Hash ID</div>
                        <code id="show-hash-id" class="text-sm">Loading...</code>
                    </div>
                </div>
            </div>

            <!-- Name -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Full Name
                </label>
                <div id="show-name" class="text-base">-</div>
            </div>

            <!-- Email -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Email
                </label>
                <div id="show-email" class="text-base">-</div>
            </div>

            <!-- Employee ID -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Employee ID
                </label>
                <code id="show-employee-id" class="inline-flex items-center px-3 py-1 text-sm font-mono bg-gray-100 text-gray-800 rounded">-</code>
            </div>

            <!-- Type -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    User Type
                </label>
                <div id="show-type" class="text-base">-</div>
            </div>

            <!-- Department -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Department
                </label>
                <div id="show-department" class="text-base">-</div>
            </div>

            <!-- Status -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Account Status
                </label>
                <div id="show-status" class="text-base">-</div>
            </div>

            <!-- Verification Status -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Verification Status
                </label>
                <div id="show-verification-status" class="text-base">-</div>
            </div>

            <!-- Last Seen -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Last Seen
                </label>
                <div id="show-last-seen" class="text-base">-</div>
            </div>

            <!-- Created At -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Created At
                </label>
                <div id="show-created-at" class="text-base">-</div>
            </div>

            <!-- Updated At -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Updated At
                </label>
                <div id="show-updated-at" class="text-base">-</div>
            </div>
        </div>
    </div>

    <div class="flex justify-end gap-3 mt-6">
        <button type="button" onclick="window['showUserModal'].close()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-lg transition-colors duration-150">Close</button>
    </div>
</x-modal>

<!-- Edit User Modal -->
<x-modal id="editUserModal" title="Edit User" size="lg">
    <form id="editUserForm" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <input type="hidden" id="edit-user-id" name="user_id">

        <!-- Avatar Preview -->
        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">
                Current Avatar
            </label>
            <div class="flex items-center gap-4">
                <div class="flex-shrink-0">
                    <img id="edit-avatar-preview" src="" alt="Avatar" class="w-16 h-16 rounded-full object-cover">
                </div>
                <input type="file" name="avatar" id="edit-avatar" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" accept="image/*">
            </div>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">
                First Name *
            </label>
            <input type="text" name="first_name" id="edit-first-name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">
                Last Name *
            </label>
            <input type="text" name="last_name" id="edit-last-name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">
                Email *
            </label>
            <input type="email" name="email" id="edit-email" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">
                Employee ID
            </label>
            <input type="text" id="edit-employee-id" class="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 shadow-sm" disabled>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">
                Department *
            </label>
            <select name="department_id" id="edit-department" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                <option value="">Select Department</option>
            </select>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">
                Password (Leave blank to keep current)
            </label>
            <input type="password" name="password" id="edit-password" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" autocomplete="new-password">
        </div>

        <div class="mb-4">
            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" name="status" id="edit-status" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" value="1">
                <span class="text-sm font-medium text-gray-700">Active Status</span>
            </label>
        </div>

        <div class="flex justify-end gap-3">
            <button type="button" onclick="window['editUserModal'].close()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-lg transition-colors duration-150">Cancel</button>
            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors duration-150">Update User</button>
        </div>
    </form>
</x-modal>

<script>
let currentResendUserId = null;

function openCreateModal() {
    document.getElementById('createUserModal').showModal();
}

function openResendConfirmModal(userId, userName, userEmail) {
    currentResendUserId = userId;
    document.getElementById('confirm-user-name').textContent = userName;
    document.getElementById('confirm-user-email').textContent = userEmail;
    window['resendConfirmModal'].showModal();
}

function confirmResendVerification() {
    if (!currentResendUserId) return;

    window['resendConfirmModal'].close();

    fetch(`/admin/users/${currentResendUserId}/resend-verification`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        showResultModal(data.success, data.message);
    })
    .catch(error => {
        console.error('Error:', error);
        showResultModal(false, 'An error occurred. Please try again.');
    });
}

function showResultModal(success, message) {
    const iconDiv = document.getElementById('result-icon');
    const messageDiv = document.getElementById('result-message');

    if (success) {
        iconDiv.innerHTML = '<div class="w-16 h-16 mx-auto bg-green-100 rounded-full flex items-center justify-center"><i data-lucide="check" class="w-8 h-8 text-green-600"></i></div>';
        messageDiv.textContent = message;
        if (typeof lucide !== 'undefined') lucide.createIcons();
    } else {
        iconDiv.innerHTML = '<div class="w-16 h-16 mx-auto bg-red-100 rounded-full flex items-center justify-center"><i data-lucide="x" class="w-8 h-8 text-red-600"></i></div>';
        messageDiv.textContent = message;
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    window['resultModal'].showModal();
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
                ? '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">Head</span>'
                : '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">' + data.type + '</span>';
            document.getElementById('show-department').textContent = data.department_name || 'N/A';
            document.getElementById('show-status').innerHTML = data.status
                ? '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Active</span>'
                : '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Inactive</span>';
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

// Filter functions for the filter component
function applyUserFilters() {
    const sort = document.getElementById('filter-sort')?.value || '';
    const direction = document.getElementById('filter-direction')?.value || '';
    const type = document.getElementById('filter-type')?.value || '';
    const verification = document.getElementById('filter-verification')?.value || '';
    const online = document.getElementById('filter-online')?.value || '';

    const params = new URLSearchParams();
    if (sort) params.append('sort', sort);
    if (direction) params.append('direction', direction);
    if (type) params.append('type', type);
    if (verification) params.append('verification_status', verification);
    if (online) params.append('online_status', online);

    window.location.href = `{{ route('admin.users.index') }}?${params.toString()}`;
}

function clearFilters() {
    window.location.href = '{{ route('admin.users.index') }}';
}

// Set initial filter values from URL parameters
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);

    if (urlParams.has('sort')) {
        const sortSelect = document.getElementById('filter-sort');
        if (sortSelect) sortSelect.value = urlParams.get('sort');
    }
    if (urlParams.has('direction')) {
        const directionSelect = document.getElementById('filter-direction');
        if (directionSelect) directionSelect.value = urlParams.get('direction');
    }
    if (urlParams.has('type')) {
        const typeSelect = document.getElementById('filter-type');
        if (typeSelect) typeSelect.value = urlParams.get('type');
    }
    if (urlParams.has('verification_status')) {
        const verificationSelect = document.getElementById('filter-verification');
        if (verificationSelect) verificationSelect.value = urlParams.get('verification_status');
    }
    if (urlParams.has('online_status')) {
        const onlineSelect = document.getElementById('filter-online');
        if (onlineSelect) onlineSelect.value = urlParams.get('online_status');
    }

    // Initialize Lucide icons for the current DOM
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
});
</script>
@endsection
