<?php
namespace Modules\OpenSimHangar\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class AircraftPhotoService
{
    private static ?array $managedPhotos = null;

    private function managedPath(string $type, int $id): ?string
    {
        if (self::$managedPhotos === null) {
            self::$managedPhotos = [];
            if (Schema::hasTable('jetsgo_fleet_photos')) {
                foreach (DB::table('jetsgo_fleet_photos')->get(['target_type', 'target_id', 'path']) as $photo) {
                    self::$managedPhotos[$photo->target_type.':'.$photo->target_id] = $photo->path;
                }
            }
        }
        $path = self::$managedPhotos[$type.':'.$id] ?? null;
        return $path && preg_match('~^image/(?:jetsgo-fleet|opensim-hangar)/[a-zA-Z0-9._-]+\.(?:jpg|jpeg|webp|png)$~iD', $path) && is_file(public_path($path)) ? $path : null;
    }

    public function url($aircraft): ?string
    {
        $managed = $this->managedPath('aircraft', (int) $aircraft->id);
        if (!$managed && $aircraft->subfleet) {
            $managed = $this->managedPath('subfleet', (int) $aircraft->subfleet->id);
        }
        if ($managed) {
            return public_asset($managed).'?v='.filemtime(public_path($managed));
        }
        $registration=strtolower($aircraft->registration);
        if (!preg_match('/^[a-z0-9-]+$/D',$registration)) { return null; }
        $matches=[];
        foreach (['png','webp','jpg','jpeg'] as $extension) {
            $path='image/aircraft/'.$registration.'.'.$extension;
            if (is_file(public_path($path))) { $matches[$path]=filemtime(public_path($path)); }
        }
        if ($matches) { arsort($matches); $path=array_key_first($matches); return public_asset($path).'?v='.$matches[$path]; }
        $type=strtolower(optional($aircraft->subfleet)->type ?? '');
        if (preg_match('/^[a-z0-9_-]+$/D',$type) && is_file(public_path('image/subfleet/'.$type.'.jpg'))) { return public_asset('image/subfleet/'.$type.'.jpg'); }
        return null;
    }
}
