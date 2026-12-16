<div class="rounded-lg border border-slate-200 bg-slate-50 p-3" data-test-row>
    <div class="mb-2 flex items-center justify-between gap-3">
        <span class="font-mono text-xs font-semibold text-slate-500">{{ __('ui.challenge_test_number', ['number' => '']) }}<span data-test-number>{{ $number }}</span></span>
        <div class="flex items-center gap-4">
            <input type="hidden" name="tests[{{ $index }}][is_sample]" value="0">
            <label class="flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" name="tests[{{ $index }}][is_sample]" value="1" @checked((bool) ($row['is_sample'] ?? false)) class="rounded border-slate-200 bg-white text-slate-900 focus:ring-slate-400">
                {{ __('ui.challenge_test_sample') }}
            </label>
            <button type="button" class="text-xs font-medium text-red-700 hover:underline" data-test-remove>{{ __('ui.challenge_test_remove') }}</button>
        </div>
    </div>
    <div class="grid gap-3 sm:grid-cols-2">
        <textarea name="tests[{{ $index }}][input]" rows="3" maxlength="20000" spellcheck="false" placeholder="{{ __('ui.challenge_test_input') }}" aria-label="{{ __('ui.challenge_test_input') }}" class="form-input bg-white font-mono text-xs">{{ $row['input'] ?? '' }}</textarea>
        <textarea name="tests[{{ $index }}][expected_output]" rows="3" maxlength="20000" spellcheck="false" placeholder="{{ __('ui.challenge_test_expected') }}" aria-label="{{ __('ui.challenge_test_expected') }}" class="form-input bg-white font-mono text-xs">{{ $row['expected_output'] ?? '' }}</textarea>
    </div>
</div>
