<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        return view('admin.plans', ['plans' => Plan::orderBy('id')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules() + [
            'slug' => ['required', 'string', 'alpha_dash', 'max:100', 'unique:plans,slug'],
        ]);
        $plan = Plan::create($data);
        AuditLog::record($request->user(), 'plan.create', $plan);

        return back()->with('status', __('ui.admin_saved'));
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $data = $request->validate($this->rules());

        // The free plan is the fallback for everyone, so it is always on and never premium.
        if ($plan->slug === Plan::FREE) {
            $data = array_merge($data, ['is_active' => true, 'grants_premium' => false, 'price' => 0]);
        }

        $plan->update($data);
        AuditLog::record($request->user(), 'plan.update', $plan);

        return back()->with('status', __('ui.admin_saved'));
    }

    public function grant(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)->whereNot('slug', Plan::FREE)],
            'ends_on' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        DB::transaction(function () use ($request, $user, $data) {
            $user->subscriptions()->active()->update(['cancelled_at' => now()]);
            $subscription = $user->subscriptions()->create([
                'plan_id' => $data['plan_id'],
                'starts_at' => now(),
                'ends_at' => empty($data['ends_on']) ? null : Carbon::parse($data['ends_on'])->endOfDay(),
                'granted_by' => $request->user()->id,
            ]);
            AuditLog::record($request->user(), 'subscription.grant', $subscription);
        });

        return back()->with('status', __('ui.admin_saved'));
    }

    public function cancel(Request $request, User $user): RedirectResponse
    {
        $subscription = $user->activeSubscription();
        abort_if($subscription === null, 409);

        $subscription->update(['cancelled_at' => now()]);
        AuditLog::record($request->user(), 'subscription.cancel', $subscription);

        return back()->with('status', __('ui.admin_saved'));
    }

    private function rules(): array
    {
        return [
            'name_uz' => ['required', 'string', 'max:100'],
            'name_ru' => ['required', 'string', 'max:100'],
            'features_uz' => ['nullable', 'string', 'max:3000'],
            'features_ru' => ['nullable', 'string', 'max:3000'],
            'price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'active_challenge_limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'grants_premium' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
