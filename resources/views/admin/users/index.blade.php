@extends('layouts.admin')

@section('title', 'Users — Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Users</h1>
            <p class="mt-1 text-sm text-muted">Admin users can open this panel and change all settings.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="rounded-lg bg-accent-bg px-4 py-2 text-sm font-semibold text-on-accent hover:bg-accent-bg-hover">
            New admin
        </a>
    </div>

    <div class="mt-6 overflow-x-auto rounded-xl border border-line bg-surface">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Created</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($users as $user)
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
                        <td class="px-4 py-3 text-muted">{{ $user->created_at?->format('Y-m-d') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.users.edit', $user) }}" class="text-accent hover:underline">Edit</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection
