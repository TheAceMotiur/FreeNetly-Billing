@extends('layouts.admin')

@section('title', 'Users — Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Users</h1>
            <p class="mt-1 text-sm text-slate-400">Admin users can open this panel and change all settings.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="rounded-lg bg-sky-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-sky-400">
            New admin
        </a>
    </div>

    <div class="mt-6 overflow-x-auto rounded-xl border border-slate-800 bg-slate-900">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-800 text-slate-400">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Created</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @foreach ($users as $user)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $user->name }} @if ($user->id === auth()->id()) <span class="text-xs text-slate-500">(you)</span> @endif</td>
                        <td class="px-4 py-3">{{ $user->email }}</td>
                        <td class="px-4 py-3">
                            @if ($user->is_admin)
                                <span class="rounded-full bg-sky-900 px-2.5 py-1 text-xs font-semibold text-sky-200">Admin</span>
                            @else
                                <span class="rounded-full bg-slate-800 px-2.5 py-1 text-xs font-semibold text-slate-300">User</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-400">{{ $user->created_at?->format('Y-m-d') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.users.edit', $user) }}" class="text-sky-400 hover:underline">Edit</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection
