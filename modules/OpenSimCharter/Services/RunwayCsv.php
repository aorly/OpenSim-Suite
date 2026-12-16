<?php
namespace Modules\OpenSimCharter\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RunwayCsv
{
    private const HEADER=['airport_id','designator','length_m','width_m','tora_m','lda_m'];

    public function __construct(private CharterPolicyService $policies) {}

    /** A six-column file alone cannot establish surface or operational status. */
    public function import(string $path, int $actor, array $verifiedPaved=[], bool $directory=false): array
    {
        $file=fopen($path,'rb');
        if (!$file) $this->invalid('Could not read the file.');
        try {
            $header=fgetcsv($file,0,',','"','');
            if ($header) $header[0]=preg_replace('/^\xEF\xBB\xBF/','',(string)$header[0]);
            $geo=$header===[...self::HEADER,'lat','lon'];
            if (!$geo && $header!==self::HEADER) $this->invalid('Expected '.implode(',',self::HEADER).' with optional lat,lon columns.');
            if ($geo && !\Illuminate\Support\Facades\Schema::hasTable('opensim_charter_coordinates')) {
                $this->invalid('Run the OpenSimCharter database migrations before importing coordinates.');
            }
            $airports=DB::table('airports')->whereNull('deleted_at')->pluck('id')->flip();
            $existing=[];
            foreach (DB::table('opensim_charter_runways')->select('airport_id','designator')->cursor() as $row) {
                $existing[$row->airport_id.'/'.$row->designator]=true;
            }
            $stats=['added'=>0,'existing'=>0,'unmatched'=>0,'invalid'=>0,'review'=>0];
            $hash=hash_file('sha256',$path);
            return DB::transaction(function () use ($file,$actor,$airports,$existing,$stats,$hash,$verifiedPaved,$directory,$geo) {
                $coordinates=[];
                $batch=[];
                $time=now('UTC');
                while (($row=fgetcsv($file,0,',','"',''))!==false) {
                    if ($row===[null]) continue;
                    if (count($row)!==($geo ? 8 : 6)) $this->invalid('Column count must match the header.');
                    [$airport,$direction,$length,$width,$tora,$lda]=array_map('trim',$row);
                    $airport=strtoupper($airport);
                    $direction=strtoupper($direction);
                    if (!preg_match('/^[A-Z0-9]{4}$/D',$airport) || !preg_match('/^[A-Z0-9]{1,8}$/D',$direction)
                        || !$this->number($length,1,$directory ? 12000 : 10000) || !$this->number($width,1,$directory ? 400 : 300)
                        || ($tora!=='' && !$this->number($tora,0,(int)$length))
                        || ($lda!=='' && !$this->number($lda,0,(int)$length))) {
                        $stats['invalid']++;
                        continue;
                    }
                    if (!$directory && !$airports->has($airport)) {
                        $stats['unmatched']++;
                        continue;
                    }
                    // Refresh airport metadata even when the runway itself is already reviewed.
                    if ($geo) {
                        $lat=trim($row[6]);
                        $lon=trim($row[7]);
                        if (!is_numeric($lat) || !is_numeric($lon) || abs((float)$lat)>90 || abs((float)$lon)>180) {
                            $this->invalid("Invalid latitude or longitude for $airport.");
                        }
                        $point=['airport_id'=>$airport,'lat'=>round((float)$lat,7),'lon'=>round((float)$lon,7)];
                        if (isset($coordinates[$airport]) && $coordinates[$airport]!==$point) {
                            $this->invalid("Conflicting airport coordinates for $airport.");
                        }
                        $coordinates[$airport]=$point;
                    }
                    $key=$airport.'/'.$direction;
                    if (isset($existing[$key])) {
                        $stats['existing']++;
                        continue;
                    }
                    $existing[$key]=true;
                    // Keep oversized reference records disabled until dimensions pass the operational limits.
                    $verified=(int)$length<=10000 && (int)$width<=300 && $airports->has($airport) && ($verifiedPaved[$key]??false)===true;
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
                foreach (array_chunk($coordinates,250) as $points) {
                    DB::table('opensim_charter_coordinates')->upsert($points,['airport_id'],['lat','lon']);
                }
                $stats['coordinates']=count($coordinates);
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
