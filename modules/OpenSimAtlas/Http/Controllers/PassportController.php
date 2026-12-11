<?php

namespace Modules\OpenSimAtlas\Http\Controllers;

use App\Contracts\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\OpenSimAtlas\Services\PassportService;

class PassportController extends Controller
{
    /**
     * Display the authenticated pilot's passport
     */
    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        if (!$user) {
            if ($request->wantsJson() || $request->boolean('preview_data')) {
                return response()->json(['error' => 'Unauthenticated'], 401);
            }
            return redirect()->route('login');
        }

        $data = PassportService::getPassportData($user);
        $data['is_viewing_other'] = false;

        if ($request->wantsJson() || $request->boolean('preview_data')) {
            return $this->formatPassportResponse($data, false);
        }

        $viewName = 'pilotpassport::index';

        return view($viewName, $data);
    }

    /**
     * Display a specific pilot's passport (by user ID)
     */
    public function show($id)
    {
        $user = User::find($id);
        if (!$user) {
            if (request()->wantsJson() || request()->boolean('preview_data')) {
                return response()->json(['error' => 'Pilot not found'], 404);
            }
            flash()->error('Pilot not found.');
            return redirect()->to('/passport');
        }

        $isViewingOther = Auth::check() && ((int)Auth::id() !== (int)$user->id);
        $data = PassportService::getPassportData($user);
        $data['is_viewing_other'] = $isViewingOther;

        if (request()->wantsJson() || request()->boolean('preview_data')) {
            return $this->formatPassportResponse($data, $isViewingOther);
        }

        $viewName = 'pilotpassport::index';

        return view($viewName, $data);
    }

    /**
     * Return JSON telemetry for dynamic map rendering
     */
    public function data($id = null)
    {
        $user = $id ? User::find($id) : Auth::user();
        if (!$user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        $isViewingOther = Auth::check() && ((int)Auth::id() !== (int)$user->id);
        $data = PassportService::getPassportData($user);
        $data['is_viewing_other'] = $isViewingOther;

        return $this->formatPassportResponse($data, $isViewingOther);
    }

    /**
     * Format passport data for JSON consumers with safe privacy protection
     */
    protected function formatPassportResponse(array $data, bool $isViewingOther)
    {
        /** @var User|null $user */
        $user = $data['pilot'] ?? null;
        if ($user) {
            $data['pilot'] = [
                'id' => $user->id,
                'name' => $isViewingOther ? ($user->name_private ?? $user->name) : $user->name,
                'name_private' => $user->name_private ?? $user->name,
                'ident' => $user->ident ?? (string)$user->id,
                'callsign' => $user->ident ?? (string)$user->id,
                'avatar' => optional($user->avatar)->url ?? (method_exists($user, 'gravatar') ? $user->gravatar(96) : null),
                'rank' => optional($user->rank)->name,
                'rank_image' => optional($user->rank)->image_url,
                'home_airport_id' => $user->home_airport_id,
                'curr_airport_id' => $user->curr_airport_id,
            ];
        }

        return response()->json($data);
    }
}
