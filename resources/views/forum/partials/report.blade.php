<details class="group text-xs text-slate-500">
    <summary class="btn-small cursor-pointer text-slate-500 hover:text-red-700">⚑ {{ __('ui.forum_report') }}</summary>
    <form method="POST" action="{{ $action }}" class="mt-3 w-full max-w-md space-y-3">
        @csrf
        <textarea name="reason" rows="2" required minlength="5" maxlength="1000" aria-label="{{ __('ui.forum_report_reason') }}" placeholder="{{ __('ui.forum_report_reason') }}" class="form-input text-sm"></textarea>
        <button type="submit" class="btn-small text-red-700">{{ __('ui.forum_report_submit') }}</button>
    </form>
</details>
