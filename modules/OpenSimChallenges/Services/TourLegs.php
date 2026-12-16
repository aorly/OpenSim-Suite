<?php
namespace Modules\OpenSimChallenges\Services;

use App\Models\Airport;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TourLegs
{
    const FIELDS = ['dpt_airport_id','arr_airport_id','title','route','distance','flight_time','notes'];
    const HEADERS = ['departure','arrival','title','route','distance_nm','minutes','notes'];

    public function read(int $id): array
    {
        return DB::table('event_legs')->where('event_id',$id)->orderBy('leg_number')
            ->get(self::FIELDS)->map(fn($row)=>(array)$row)->all();
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['legs'=>$message]);
    }

    public function validate($rows, bool $group=false): array
    {
        if (!is_array($rows) || !array_is_list($rows) || !$rows || count($rows)>100)
            $this->fail('Provide 1 to 100 legs in flight order.');
        if ($group && count($rows)!==1) $this->fail('A group flight needs exactly one leg.');
        $clean=[];
        foreach ($rows as $i=>$row) {
            $label='Leg '.($i+1);
            if (!is_array($row)) $this->fail("$label is invalid.");
            $leg=[];
            foreach (self::FIELDS as $key) {
                $v=$row[$key]??'';
                if (!is_string($v) && !is_int($v)) $this->fail("$label has invalid data.");
                $v=trim((string)$v);
                if (in_array($key,['dpt_airport_id','arr_airport_id'],true)) {
                    $v=strtoupper($v);
                    if (!preg_match('/^[A-Z0-9]{3,4}$/D',$v)) $this->fail("$label needs two valid airport codes.");
                } elseif (in_array($key,['distance','flight_time'],true)) {
                    if ($v!=='' && (!ctype_digit($v) || (int)$v<1 || (int)$v>30000))
                        $this->fail("$label needs whole numbers from 1 to 30000 for NM and minutes, or leave them blank.");
                    $v=$v===''?null:(int)$v;
                } elseif (mb_strlen($v)>($key==='title'?120:2000)) {
                    $this->fail("$label has a $key value longer than allowed.");
                }
                $leg[$key]=$v===''?null:$v;
            }
            if ($leg['dpt_airport_id']===$leg['arr_airport_id']) $this->fail("$label must end at a different airport.");
            $clean[]=$leg;
        }
        $codes=array_merge(array_column($clean,'dpt_airport_id'),array_column($clean,'arr_airport_id'));
        $known=Airport::whereIn('id',array_unique($codes))->pluck('id')->all();
        foreach ($clean as $i=>$leg) {
            foreach ([$leg['dpt_airport_id'],$leg['arr_airport_id']] as $code)
                if (!in_array($code,$known,true)) $this->fail('Leg '.($i+1)." · $code is missing from the airport directory.");
        }
        return $clean;
    }

    public function parse($file): array
    {
        $header=fgetcsv($file,0,',','"','');
        if (!$header) $this->fail('The CSV is empty.');
        $header=array_map(fn($v)=>strtolower(trim((string)$v)),$header);
        $header[0]=preg_replace('/^\xEF\xBB\xBF/','',$header[0]);
        if (array_diff(['departure','arrival'],$header) || array_diff($header,self::HEADERS)
            || count(array_unique($header))!==count($header))
            $this->fail('Use the CSV template with departure and arrival columns. Other template columns are optional.');
        $rows=[];
        while (($cells=fgetcsv($file,0,',','"',''))!==false) {
            if ($cells===[null]) continue;
            if (count($cells)!==count($header)) $this->fail('Check the column count for leg '.(count($rows)+1).'.');
            if (count($rows)>=100) $this->fail('Import up to 100 legs.');
            $record=array_combine($header,$cells);
            $row=[];
            foreach(self::HEADERS as $i=>$key) {
                $value=$record[$key]??'';
                if (!mb_check_encoding($value,'UTF-8') || str_contains($value,"\0")) $this->fail('Save the file as UTF-8 CSV.');
                $row[self::FIELDS[$i]]=preg_replace("/^'(?='*\s*[=+@-])/u",'',$value);
            }
            $rows[]=$row;
        }
        return $this->validate($rows);
    }

    public function write($file,array $rows): void
    {
        fwrite($file,"\xEF\xBB\xBF");
        fputcsv($file,self::HEADERS,',','"','');
        foreach ($rows as $row) {
            $cells=[];
            foreach (self::FIELDS as $key) {
                $v=(string)($row[$key]??'');
                $cells[]=preg_match("/^'*\s*[=+@-]/u",$v)?"'".$v:$v;
            }
            fputcsv($file,$cells,',','"','');
        }
    }
}
