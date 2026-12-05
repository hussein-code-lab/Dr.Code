<?php

namespace App\Http\Controllers;

use App\Actions\Queue\GetLiveWaitingRoomStateAction;
use App\Models\Admin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WaitingRoomController extends Controller
{
    public function display(Request $request, GetLiveWaitingRoomStateAction $action): View
    {
        $this->authorizeAccess($request);

        $doctorId = $request->filled('doctor_id') ? (int) $request->query('doctor_id') : null;
        $initialState = $action->execute($doctorId);

        return view('waiting-room.display', [
            'initialState' => $initialState,
            'token' => (string) $request->query('token', ''),
            'doctorId' => $doctorId,
        ]);
    }

    public function state(Request $request, GetLiveWaitingRoomStateAction $action): JsonResponse
    {
        $this->authorizeAccess($request);

        $doctorId = $request->filled('doctor_id') ? (int) $request->query('doctor_id') : null;

        return response()->json($action->execute($doctorId));
    }

    private function authorizeAccess(Request $request): void
    {
        $user = auth('admin')->user();

        if ($user instanceof Admin && ($user->hasRole('super_admin') || $user->can('manage_waiting_room'))) {
            return;
        }

        $expectedToken = (string) config('services.waiting_room.token', '');

        if ($expectedToken === '') {
            abort(403, 'لم يتم ضبط رمز الوصول لشاشة الانتظار أو تسجيل الدخول بحساب مصرح.');
        }

        $providedToken = (string) ($request->query('token') ?? $request->header('X-Waiting-Room-Token') ?? '');

        if ($providedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
            abort(403, 'رمز الوصول لشاشة الانتظار غير صحيح.');
        }
    }
}
