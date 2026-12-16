<?php
namespace Modules\OpenSimThemes\Http\Controllers;

use App\Models\Setting;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Modules\OpenSimThemes\Services\Library;

use Modules\OpenSimThemes\Services\Dashboard;

final class ThemeController
{
    public function dashboard(Dashboard $dashboard)
    {
        $state=$dashboard->state();
        return view('opensimthemes::dashboard',[
            'layout'=>$state['draft']??$state['published'],'draft'=>isset($state['draft']),
            'areas'=>Dashboard::AREAS,'catalog'=>Dashboard::CATALOG,
        ]);
    }

    public function saveDashboard(Request $request,Dashboard $dashboard)
    {
        $dashboard->save($request);
        return redirect()->route('opensimthemes.admin.dashboard')->with('theme_result',match($request->operation){
            'publish'=>'Dashboard published to Horizon pilots.',
            'draft'=>'Draft saved. Only administrators can preview it.',
            'discard'=>'Draft discarded.',
        });
    }

    public function navigation()
    {
        return view('opensimthemes::navigation',['hzNav'=>app('horizon.navigation')->display()]);
    }

    public function saveNavigation(Request $request)
    {
        try {
            app('horizon.navigation')->save($request);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['navigation'=>'Could not save Horizon settings. Check the application log.']);
        }
        return redirect()->route('opensimthemes.admin.navigation')->with('theme_result','Horizon navigation updated.');
    }

    public function index(Library $library)
    {
        $state=$library->state();
        return view('opensimthemes::index',[
            'horizon'=>$library->horizonStatus(),
            'packages'=>array_keys($library->packages()),
            'current'=>setting('general.theme','seven'),
            'installed'=>collect(Theme::all())->pluck('name')->filter(fn($name)=>$name && $name!=='false'),
            'styles'=>Library::PRESETS+$state['custom'],
            'selected'=>$state['selected'],'active'=>$library->active(),
        ]);
    }

    public function save(Request $request, Library $library)
    {
        $request->validate(['operation'=>'required|in:install,repair,activate,save,select,import,remove','style'=>'nullable|string']);
        $action=$request->input('operation');
        try {
            if ($action==='repair') {
                $library->repair();
            } elseif ($action==='install') {
                $library->install($request->validate(['theme'=>'required|string'])['theme']);
            } elseif ($action==='activate') {
                $name=$request->validate(['theme'=>['required','string','regex:/^[a-zA-Z0-9_-]+$/D']])['theme'];
                if ($name==='horizon') {
                    $status=$library->horizonStatus();
                    if (!$status['parent'] || $status['missing']) {
                        throw ValidationException::withMessages(['theme'=>'Restore Seven and missing Horizon templates before activation.']);
                    }
                }
                if (!Theme::exists($name) || !is_file(resource_path('views/layouts/'.$name.'/app.blade.php'))) {
                    throw ValidationException::withMessages(['theme'=>'Choose an installed layout.']);
                }
                $setting=Setting::findOrFail(Setting::formatKey('general.theme'));
                $setting->value=$name;
                $setting->saveOrFail();
                Cache::forget(config('cache.keys.SETTINGS.key').'general.theme');
            } else {
                $data=$request->all();
                if ($action==='import') {
                    $request->validate(['file'=>'required|file|max:8']);
                    $data=json_decode($request->file('file')->get(),true,8);
                    if (!is_array($data) || array_diff_key($data,Library::DEFAULTS)) {
                        throw ValidationException::withMessages(['file'=>'Upload a Horizon style JSON file with only the supported fields.']);
                    }
                }
                $library->change($action,(string)$request->input('style'),$data);
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['theme'=>'Could not complete the change. Check file permissions and the application log.']);
        }
        return redirect()->route('opensimthemes.admin.index')->with('theme_result',match($action) {
            'repair'=>'Missing Horizon templates restored. Existing files were preserved.',
            'install'=>'Layout installed. Select it to change the pilot site.',
            'activate'=>'Pilot theme changed.',
            'select'=>'Horizon style applied.',
            'remove'=>'Style removed.',
            default=>'Style added. Apply it when ready.',
        });
    }

    public function export(Library $library)
    {
        return response()->json($library->active(),200,['Content-Disposition'=>'attachment; filename="horizon.json"']);
    }
}
