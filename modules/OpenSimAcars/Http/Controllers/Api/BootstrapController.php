<?php

namespace Modules\OpenSimAcars\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\OpenSimAcars\Services\AcarsAiracPackService;
use Modules\OpenSimAcars\Services\AcarsNavigraphService;
use Modules\OpenSimAcars\Services\AcarsRuleService;

class BootstrapController extends Controller
{
    public function __construct(
        private readonly AcarsRuleService $ruleService,
        private readonly AcarsAiracPackService $airacPackService,
        private readonly AcarsNavigraphService $navigraphService,
    ) {
    }

    public function bootstrap(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $rules = $this->ruleService->getRuleManifest();
        $airac = $this->airacPackService->getManifest();

        $cartoKey = trim((string) config('opensimacars.public_map_key',''));

        return response()->json([
            'branding' => (object) app(\Modules\OpenSimAcars\Services\AcarsBranding::class)->read(),
            'pilot' => [
                'id' => $user->id,
                'pilot_id' => $user->ident ?? (string) $user->pilot_id,
                'name' => $user->name,
                'rank' => $user->rank->name ?? null,
                'avatar_url' => $user->avatar ?? null,
            ],
            'rules' => [
                'version' => $rules['version'],
                'hash' => $rules['hash'],
            ],
            'airac' => $airac,
            'basemap' => [
                'version' => config('opensimacars.basemap.version'),
                'pmtiles_url' => config('opensimacars.basemap.pmtiles_url'),
                'pmtiles_sha256' => config('opensimacars.basemap.pmtiles_sha256'),
                'carto_key' => $cartoKey !== '' ? $cartoKey : null,
            ],
            'features' => config('opensimacars.features', [
                'discord_rpc_enabled' => true,
                'scenery_scanner_enabled' => true,
                'position_interval_sec' => 15,
            ]),
            'navigraph' => [
                'enabled' => $this->navigraphService->isConfigured(),
                'linked' => $this->navigraphService->isLinked($user),
                'connect_url' => url('/acars/navigraph'),
            ],
        ]);
    }

    public function rules(Request $request): JsonResponse
    {
        $manifest = $this->ruleService->getRuleManifest();
        $etag = '"'.$manifest['hash'].'"';

        if ($request->headers->get('If-None-Match') === $etag) {
            return response()->json(null, 304)->header('ETag', $etag);
        }

        return response()->json($manifest)->header('ETag', $etag);
    }

    public function airacManifest(): JsonResponse
    {
        return response()->json([
            'airac' => $this->airacPackService->getManifest(),
            'basemap' => [
                'version' => config('opensimacars.basemap.version'),
                'pmtiles_url' => config('opensimacars.basemap.pmtiles_url'),
                'pmtiles_sha256' => config('opensimacars.basemap.pmtiles_sha256'),
            ],
        ]);
    }

    public function airacPack(Request $request): Response
    {
        $pack = $this->airacPackService->getPackContents();
        $etag = '"'.$pack['sha256'].'"';

        if ($request->headers->get('If-None-Match') === $etag) {
            return response('', 304)->header('ETag', $etag);
        }

        return response($pack['bytes'], 200, [
            'Content-Type' => 'application/gzip',
            'Content-Disposition' => 'attachment; filename="'.$pack['filename'].'"',
            'ETag' => $etag,
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
