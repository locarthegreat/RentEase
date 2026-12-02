<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminRoomController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdmin($request);
        $validated = $this->validateRoom($request);

        $duplicateRoom = DB::table('rooms')
            ->where('room_number', $validated['room_number'])
            ->where('building_number', $validated['building_number'])
            ->where('building_address', $validated['building_address'])
            ->when(
                $validated['gender_allowed'] === null,
                fn ($query) => $query->whereNull('gender_allowed'),
                fn ($query) => $query->where('gender_allowed', $validated['gender_allowed']),
            )
            ->exists();

        if ($duplicateRoom) {
            return redirect()->route('admin.dashboard')
                ->withFragment('rooms')
                ->with('error', 'This room already exists with the same room number, building number, address, and gender restriction.');
        }

        DB::table('rooms')->insert([
            ...$validated,
            'availability_status' => 'VACANT',
            'tenants_count' => 0,
        ]);

        return redirect()->route('admin.dashboard')->withFragment('rooms')->with('success', 'Room added successfully.');
    }

    public function update(Request $request, int $roomId): RedirectResponse
    {
        $this->ensureAdmin($request);
        $room = DB::table('rooms')->where('room_id', $roomId)->first();
        abort_unless($room, 404);
        $validated = $this->validateRoom($request, $roomId);

        $activeTenantCount = DB::table('tenants')
            ->where('room_id', $roomId)
            ->whereRaw('LOWER(status) = ?', ['active'])
            ->count();
        if ($validated['maximum_tenants'] < $activeTenantCount) {
            return back()->withInput()->withErrors(['maximum_tenants' => 'Capacity cannot be lower than the current tenant count.']);
        }

        DB::table('rooms')->where('room_id', $roomId)->update($validated);

        return redirect()->route('admin.dashboard')->withFragment('rooms')->with('success', 'Room details updated.');
    }

    public function destroy(Request $request, int $roomId): RedirectResponse
    {
        $this->ensureAdmin($request);
        $room = DB::table('rooms')->where('room_id', $roomId)->first();
        abort_unless($room, 404);

        $activeTenantCount = DB::table('tenants')
            ->where('room_id', $roomId)
            ->whereRaw('LOWER(status) = ?', ['active'])
            ->count();
        if ($activeTenantCount > 0) {
            return redirect()->route('admin.dashboard')->withFragment('rooms')->with('error', 'Only empty rooms can be deleted.');
        }

        DB::table('rooms')->where('room_id', $roomId)->delete();

        return redirect()->route('admin.dashboard')->withFragment('rooms')->with('success', 'Room deleted.');
    }

    private function validateRoom(Request $request, ?int $roomId = null): array
    {
        $rules = [
            'room_number' => ['required', 'string', 'max:20'],
            'building_number' => ['required', 'string', 'max:20'],
            'building_address' => ['required', 'string', 'max:255'],
            'rent_price' => ['required', 'numeric', 'min:0'],
            'maximum_tenants' => ['required', 'integer', 'min:1', 'max:100'],
            'gender_allowed' => ['nullable', 'in:Male,Female,Any,All,All residents'],
        ];

        if ($roomId !== null) {
            $rules['room_number'][] = 'unique:rooms,room_number,'.$roomId.',room_id';
            $rules['availability_status'] = ['required', 'in:VACANT,OCCUPIED,FULL'];
        }

        return $request->validate($rules);
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless(in_array($request->user()?->role, ['admin', 'owner'], true), 403);
    }
}
