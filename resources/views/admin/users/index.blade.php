@extends('layouts.admin')

@section('title', 'Users — Admin')

@section('content')
    @php
        $roles = ['all' => 'All', 'admin' => 'Admins', 'user' => 'Users'];
        $activeRole = $role ?? 'all';
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Users</h1>
            <p class="mt-1 text-sm text-muted">Admin users can open this panel and change all settings.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="rounded-lg bg-accent-bg px-4 py-2 text-sm font-semibold text-on-accent hover:bg-accent-bg-hover">
            New admin
        </a>
    </div>

    <div class="mt-5 flex flex-wrap gap-2 text-sm">
        @foreach ($roles as $key => $label)
            <a href="{{ route('admin.users.index', array_filter(['role' => $key === 'all' ? null : $key, 'q' => $search])) }}"
               class="rounded-lg px-3 py-1.5 {{ $activeRole === $key ? 'bg-chip text-heading' : 'text-muted hover:text-heading' }}">
                {{ $label }} <span class="text-xs text-faint">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="mt-3 flex flex-wrap items-end gap-3 rounded-xl border border-line bg-surface p-4 text-sm">
        @if ($role)<input type="hidden" name="role" value="{{ $role }}">@endif
        <div class="min-w-52 flex-1">
            <label for="q" class="mb-1 block text-xs text-muted">Search</label>
            <input id="q" name="q" type="text" value="{{ $search }}" placeholder="Search name or email"
                   class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
        </div>
        <button type="submit" class="rounded-lg bg-accent-bg px-4 py-2 font-semibold text-on-accent hover:bg-accent-bg-hover">Apply</button>
        @if ($search !== '' || $role)
            <a href="{{ route('admin.users.index') }}" class="px-2 py-2 text-muted hover:text-heading">Clear</a>
        @endif
    </form>

    <div class="mt-6 overflow-x-auto rounded-xl border border-line bg-surface">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Last login</th>
                    <th class="px-4 py-3">Created</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($users as $user)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $user->name }} @if ($user->id === auth()->id()) <span class="text-xs text-faint">(you)</span> @endif</td>
                        <td class="px-4 py-3">{{ $user->email }}</td>
                        <td class="px-4 py-3">
                            @if ($user->is_admin)
                                <span class="rounded-full bg-accent/20 px-2.5 py-1 text-xs font-semibold text-accent">Admin</span>
                            @else
                                <span class="rounded-full bg-chip px-2.5 py-1 text-xs font-semibold text-body">User</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-muted">{{ $user->last_login_at?->format('Y-m-d H:i') ?? 'Never' }}</td>
                        <td class="px-4 py-3 text-muted">{{ $user->created_at?->format('Y-m-d') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.users.edit', $user) }}" class="text-accent hover:underline">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-muted">No users found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection
