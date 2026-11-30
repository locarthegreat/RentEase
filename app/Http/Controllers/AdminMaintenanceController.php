<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminMaintenanceController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless(in_array($request->user()?->role, ['admin', 'owner'], true), 403);

        $validated = $request->validate($this->storeRules());
        $now = now();
        $complaintId = isset($validated['complaint_id']) && $validated['complaint_id'] !== ''
            ? (int) $validated['complaint_id']
            : null;

        DB::transaction(function () use ($validated, $complaintId, $now): void {
            DB::table('maintenance')->insert([
                ...$this->maintenanceValues($validated, null, $now),
                'complaint_id' => $complaintId,
                'created_at' => $now,
            ]);

            $this->syncComplaintStatus($complaintId, $validated['maintenance_status'], $now);
        });

        return redirect()->route('admin.dashboard')->withFragment('maintenance')->with('success', 'Maintenance record created.');
    }

    public function update(Request $request, int $maintenanceId): RedirectResponse
    {
        abort_unless(in_array($request->user()?->role, ['admin', 'owner'], true), 403);

        $existing = DB::table('maintenance')->where('maintenance_id', $maintenanceId)->first();
        abort_unless($existing, 404);

        $validated = $request->validate($this->rules());
        $now = now();

        DB::transaction(function () use ($validated, $existing, $maintenanceId, $now): void {
            DB::table('maintenance')->where('maintenance_id', $maintenanceId)->update(
                $this->maintenanceValues($validated, $existing, $now),
            );

            $this->syncComplaintStatus(
                $existing->complaint_id !== null ? (int) $existing->complaint_id : null,
                $validated['maintenance_status'],
                $now,
            );
        });

        return redirect()->route('admin.dashboard')->withFragment('maintenance')->with('success', 'Maintenance record saved.');
    }

    private function storeRules(): array
    {
        return [
            'complaint_id' => ['nullable', 'integer', 'exists:complaints,complaint_id', 'unique:maintenance,complaint_id'],
            ...$this->rules(),
        ];
    }

    private function rules(): array
    {
        return [
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'maintenance_status' => ['required', 'in:pending,scheduled,in progress,completed,cancelled'],
            'assigned_to' => ['nullable', 'string', 'max:100'],
            'scheduled_at' => ['nullable', 'date'],
            'estimated_cost' => ['required', 'numeric', 'min:0'],
            'actual_cost' => ['required', 'numeric', 'min:0'],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function maintenanceValues(array $validated, ?object $existing, Carbon $now): array
    {
        $maintenance = [
            'priority' => $validated['priority'],
            'maintenance_status' => $validated['maintenance_status'],
            'assigned_to' => blank($validated['assigned_to'] ?? null) ? null : $validated['assigned_to'],
            'scheduled_at' => blank($validated['scheduled_at'] ?? null) ? null : Carbon::parse($validated['scheduled_at'])->format('Y-m-d H:i:s'),
            'estimated_cost' => $validated['estimated_cost'],
            'actual_cost' => $validated['actual_cost'],
            'admin_notes' => blank($validated['admin_notes'] ?? null) ? null : $validated['admin_notes'],
            'updated_at' => $now,
        ];

        if ($validated['maintenance_status'] === 'in progress' && $existing?->started_at === null) {
            $maintenance['started_at'] = $now;
        }

        if ($validated['maintenance_status'] === 'completed') {
            $maintenance['completed_at'] = $existing?->completed_at ?? $now;
        } elseif ($existing?->completed_at !== null) {
            $maintenance['completed_at'] = null;
        }

        return $maintenance;
    }

    private function syncComplaintStatus(?int $complaintId, string $maintenanceStatus, Carbon $now): void
    {
        if ($complaintId === null || ! Schema::hasTable('complaints')) {
            return;
        }

        if ($maintenanceStatus === 'completed') {
            DB::table('complaints')
                ->where('complaint_id', $complaintId)
                ->whereNotIn('status', ['resolved', 'rejected'])
                ->update([
                    'status' => 'resolved',
                    'fixed_at' => $now,
                ]);

            return;
        }

        if (in_array($maintenanceStatus, ['scheduled', 'in progress'], true)) {
            DB::table('complaints')
                ->where('complaint_id', $complaintId)
                ->where('status', 'pending')
                ->update([
                    'status' => 'in progress',
                ]);
        }
    }
}
