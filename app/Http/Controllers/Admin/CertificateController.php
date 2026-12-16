<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    public function store(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'url' => ['nullable', 'url:http,https', 'max:2048'],
            'issued_on' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $certificate = $user->certificates()->create($data + ['granted_by' => $request->user()->id]);
        AuditLog::record($request->user(), 'certificate.grant', $certificate);

        return back()->with('status', __('ui.admin_saved'));
    }

    public function destroy(Request $request, Certificate $certificate): RedirectResponse
    {
        $certificate->delete();
        AuditLog::record($request->user(), 'certificate.revoke', $certificate);

        return back()->with('status', __('ui.admin_saved'));
    }
}
