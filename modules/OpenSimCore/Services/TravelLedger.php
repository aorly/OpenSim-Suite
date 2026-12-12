<?php
namespace Modules\OpenSimCore\Services;

use App\Models\{Journal, JournalTransaction, User};
use App\Services\FinanceService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class TravelLedger
{
    /** Caller locks the quote and pilot, then saves the receipt and movement in the same transaction. */
    public function charge(User $pilot, $airline, $receipt, string $label, string $tag): void
    {
        if (!DB::transactionLevel()) throw new \LogicException('A travel transaction is required.');
        $minor = (int)$receipt->amount_minor;
        if ($minor < 0 || $receipt->currency !== setting('units.currency','USD')) {
            $this->fail('The fare or currency is invalid. Request a new quote.');
        }
        if (!$minor) return;

        $from = $pilot->journal()->value('id');
        $to = $airline?->journal()->value('id');
        if (!$from || !$to || $from == $to) $this->fail('Separate pilot and airline journals are required.');
        $journals = Journal::whereIn('id',[$from,$to])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $payer = $journals->get($from);
        $payee = $journals->get($to);
        if ($payer?->currency !== $receipt->currency || $payee?->currency !== $receipt->currency) {
            $this->fail('Both journals must use the airline currency.');
        }
        if ($this->balance($payer,true) < $minor) $this->fail('Insufficient available funds for this fare.');
        $finance = app(FinanceService::class);
        $money = new Money($minor);
        $memo = $label.' #'.$receipt->id.' · '.$receipt->origin.' to '.$receipt->destination;
        $tags = [$tag,$tag.'-'.$receipt->id];
        $receipt->debit_id = $finance->debitFromJournal($payer,$money,$receipt,$memo,$label,$tags)->id;
        $receipt->credit_id = $finance->creditToJournal($payee,$money,$receipt,$memo,$label,$tags)->id;
        foreach ([$payer,$payee] as $journal) {
            $journal->balance = $this->balance($journal,false);
            $journal->saveOrFail();
        }
    }

    private function balance(Journal $journal, bool $available): int
    {
        $query = JournalTransaction::where('journal_id',$journal->id);
        if ($available) $query->where('post_date','<=',now('UTC'));
        $rows = $query->orderBy('id')->lockForUpdate()->get(['credit','debit']);
        return (int)$rows->sum('credit') - (int)$rows->sum('debit');
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['travel'=>$message]);
    }
}
