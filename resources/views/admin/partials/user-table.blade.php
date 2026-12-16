<div class="relative overflow-x-auto">
    <table class="data-table">
        <thead>
            <tr>
                <th>{{ __('ui.admin_name') }}</th>
                <th>{{ __('ui.admin_role') }}</th>
                <th>{{ __('ui.admin_state') }}</th>
                <th>{{ __('ui.admin_joined') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($accounts as $account)
                <tr>
                    <td>
                        <a href="{{ route('admin.users.edit', $account) }}" class="font-medium text-slate-900 hover:underline">{{ $account->name }}</a>
                        <span class="block text-slate-500">{{ $account->email }}</span>
                    </td>
                    <td>
                        <div class="flex flex-wrap gap-1">
                            @foreach ($account->roles as $role)
                                <span class="badge">{{ $role->name }}</span>
                            @endforeach
                        </div>
                    </td>
                    <td>
                        <span @class(['rounded-md border px-2 py-0.5 text-xs font-medium', 'border-red-200 bg-red-50 text-red-700' => $account->blocked_at, 'border-emerald-200 bg-emerald-50 text-emerald-700' => ! $account->blocked_at])>{{ $account->blocked_at ? __('ui.admin_state_blocked') : __('ui.admin_state_active') }}</span>
                    </td>
                    <td class="whitespace-nowrap">{{ $account->created_at->format('d.m.Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="4">{{ __('ui.admin_empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
