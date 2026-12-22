<?php

namespace App\Http\Controllers;

use App\Enums\Uf;
use App\Http\Requests\SaveAlertRequest;
use App\Http\Resources\AlertResource;
use App\Models\Alert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AlertController extends Controller
{
    public function index(Request $request): Response
    {
        $alerts = $request->user()
            ->alerts()
            ->withCount('licitacoesEntregues')
            ->latest()
            ->get();

        return Inertia::render('alertas/index', [
            'alerts' => AlertResource::collection($alerts)->resolve(),
            'ufs' => Uf::values(),
            'limite' => Alert::MAX_PER_USER,
        ]);
    }

    public function store(SaveAlertRequest $request): RedirectResponse
    {
        Gate::authorize('create', Alert::class);

        $request->user()->alerts()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Alert created. The next digest arrives at 7 a.m.')]);

        return back();
    }

    public function update(SaveAlertRequest $request, Alert $alert): RedirectResponse
    {
        Gate::authorize('update', $alert);

        $alert->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Alert updated.')]);

        return back();
    }

    public function destroy(Alert $alert): RedirectResponse
    {
        Gate::authorize('delete', $alert);

        $alert->delete();

        Inertia::flash('toast', ['type' => 'info', 'message' => __('Alert deleted.')]);

        return back();
    }
}
