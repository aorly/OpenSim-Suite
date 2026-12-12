<?php
namespace Modules\OpenSimCharter\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RunwayCsv
{
    private const HEADER=['airport_id','designator','length_m','width_m','tora_m','lda_m'];

    public function __construct(private CharterPolicyService $policies) {}

    /** A six-column file alone cannot establish surface or operational status. */
    public function import(string $path, int $actor, array $verifiedPaved=[]): array
    {
        $file=fopen($path,'rb');
        if (!$file) $this->invalid('Could not read the file.');
        try {
            $header=fgetcsv($file,0,',','"','');
            if ($header) $header[0]=preg_replace('/^\xEF\xBB\xBF/','',(string)$header[0]);
            if ($header!==self::HEADER) $this->invalid('Expected header '.implode(',',self::HEADER));
            $airports=DB::table('airports')->whereNull('deleted_at')->pluck('id')->flip();
            $existing=[];
            foreach (DB::table('opensim_charter_runways')->select('airport_id','designator')->cursor() as $row) {
                $existing[$row->airport_id.'/'.$row->designator]=true;
            }
            $stats=['added'=>0,'existing'=>0,'unmatched'=>0,'invalid'=>0,'review'=>0];
            $hash=hash_file('sha256',$path);
            return DB::transaction(function () use ($file,$actor,$airports,$existing,$stats,$hash,$verifiedPaved) {
                $batch=[];
                $time=now('UTC');
                while (($row=fgetcsv($file,0,',','"',''))!==false) {
                    if ($row===[null]) continue;
                    if (count($row)!==6) $this->invalid('Each runway must have six columns.');
                    [$airport,$direction,$length,$width,$tora,$lda]=array_map('trim',$row);
                    $airport=strtoupper($airport);
                    $direction=strtoupper($direction);
                    if (!preg_match('/^[A-Z0-9]{4}$/D',$airport) || !preg_match('/^[A-Z0-9]{1,8}$/D',$direction)
                        || !$this->number($length,1,10000) || !$this->number($width,1,300)
                        || ($tora!=='' && !$this->number($tora,0,(int)$length))
                        || ($lda!=='' && !$this->number($lda,0,(int)$length))) {
                        $stats['invalid']++;
                        continue;
                    }
                    if (!$airports->has($airport)) {
                        $stats['unmatched']++;
                        continue;
                    }
                    $key=$airport.'/'.$direction;
                    if (isset($existing[$key])) {
                        $stats['existing']++;
                        continue;
                    }
                    $existing[$key]=true;
                    $verified=($verifiedPaved[$key]??false)===true;
                    if (!$verified) $stats['review']++;
                    $batch[]=['airport_id'=>$airport,'designator'=>$direction,'length_m'=>(int)$length,'width_m'=>(int)$width,
                        'tora_m'=>$tora===''?null:(int)$tora,'lda_m'=>$lda===''?null:(int)$lda,
                        'surface'=>$verified?'PAVED':'UNKNOWN','closed'=>!$verified,'created_at'=>$time,'updated_at'=>$time];
                    $stats['added']++;
                    if (count($batch)>=250) {
                        DB::table('opensim_charter_runways')->insert($batch);
                        $batch=[];
                    }
                }
                if (!feof($file)) $this->invalid('Runway data could not be read completely.');
                if ($batch) DB::table('opensim_charter_runways')->insert($batch);
                $this->policies->audit($actor,'runways.imported',$hash,null,$stats);
                return $stats;
            });
        } finally {
            fclose($file);
        }
    }

    private function number(string $value,int $min,int $max): bool
    {
        return ctype_digit($value) && (int)$value>=$min && (int)$value<=$max;
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['runways'=>$message]);
    }
}
