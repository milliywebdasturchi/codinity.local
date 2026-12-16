<div class="panel mt-4 p-5">
    <h2 class="font-semibold text-slate-800">{{ __('ui.certificates') }}</h2>
    <ul class="mt-4 space-y-3">
        @foreach ($user->certificates as $certificate)
            <li class="flex flex-wrap items-center justify-between gap-3 text-sm text-slate-700">
                <span class="break-all">{{ $certificate->title }} · {{ $certificate->issued_on->format('d.m.Y') }}</span>
                <form method="POST" action="{{ route('admin.certificates.destroy', $certificate) }}" onsubmit="return confirm(@js(__('ui.admin_confirm')))">
                    @csrf
                    @method('DELETE')
                    <button class="btn-small">{{ __('ui.forum_delete') }}</button>
                </form>
            </li>
        @endforeach
    </ul>
    <form method="POST" action="{{ route('admin.certificates.store', $user) }}" class="mt-4 grid gap-3 md:grid-cols-2">
        @csrf
        <input name="title" required maxlength="180" placeholder="{{ __('ui.certificate_title') }}" aria-label="{{ __('ui.certificate_title') }}" class="field">
        <input type="url" name="url" maxlength="2048" placeholder="https://" aria-label="URL" class="field">
        <input type="date" name="issued_on" required value="{{ now()->toDateString() }}" aria-label="{{ __('ui.certificate_date') }}" class="field">
        <button class="btn-primary">{{ __('ui.admin_add') }}</button>
    </form>
</div>
