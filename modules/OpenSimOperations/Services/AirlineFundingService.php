<?php
namespace Modules\OpenSimOperations\Services;

use App\Models\Airline;
use App\Services\FinanceService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\OpenSimOperations\Models\AirlineCapital;

class AirlineFundingService
{
    public function ensure(): void
    {
        if (Schema::hasTable('jetsgo_airline_capital')) { return; }
        try { Schema::create('jetsgo_airline_capital',function ($t) {
            $t->bigIncrements('id'); $t->unsignedBigInteger('airline_id')->index();
            $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('journal_id');
            $t->decimal('amount',16,2); $t->string('currency',3);
            $t->string('credit_id',100)->nullable()->unique(); $t->text('reason');
            $t->uuid('request_key'); $t->timestamps();
            $t->unique(['user_id','request_key'],'jetsgo_capital_request');
        }); } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasTable('jetsgo_airline_capital')) { throw $e; } }
    }

    public function fund(int $airlineId,int $userId,string $value,string $reason,string $requestKey): AirlineCapital
    {
        $this->ensure();
        return DB::transaction(function () use ($airlineId,$userId,$value,$reason,$requestKey) {
            $airline=Airline::findOrFail($airlineId);
            $journal=$airline->journal()->lockForUpdate()->first();
            if (!$journal || $journal->currency!==setting('units.currency','USD')) {
                throw ValidationException::withMessages(['capital'=>'An airline journal matching the finance currency is required.']);
            }
            $existing=AirlineCapital::where('user_id',$userId)->where('request_key',$requestKey)->first();
            if ($existing) {
                if ((int)$existing->airline_id !== $airlineId || (float)$existing->amount !== (float)$value || $existing->reason !== $reason) {
                    throw ValidationException::withMessages(['amount'=>'This funding request was already used with different details. Reload before continuing.']);
                }
                return $existing;
            }
            $amount=new Money((int)round((float)$value*pow(10,(new Money(0))->getPrecision())));
            if ((float)$amount->getAmount()<=0) { throw ValidationException::withMessages(['amount'=>'Enter a positive capital amount.']); }
            $funding=AirlineCapital::create(['airline_id'=>$airlineId,'user_id'=>$userId,'journal_id'=>$journal->id,
                'amount'=>$amount->getValue(),'currency'=>$journal->currency,'reason'=>$reason,'request_key'=>$requestKey]);
            $credit=app(FinanceService::class)->creditToJournal($journal,$amount,$funding,
                'Virtual capital injection #'.$funding->id.' authorized by admin #'.$userId.': '.$reason,
                'Virtual airline capital',['capital-injection','admin-funding']);
            $funding->credit_id=$credit->id; $funding->save(); $journal->resetCurrentBalances();
            return $funding;
        });
    }
}
