<?php

namespace App\Observers;

use App\Models\Transaction;
use App\Models\Expense;

class TransactionObserver
{
    public function saving(Transaction $transaction)
    {
        // dd($transaction->toArray(), $transaction->relationshipsToSave['expenses'] ?? 'no...', $transaction);

        // Custom validation
        $validator = validator($transaction->toArray(), [
            'amount' => 'required|numeric',
            // Add your custom validation rules here
        ]);

        if ($validator->fails()) {
            throw new \Exception('Validation failed: ' . $validator->errors()->first());
        }

        $transaction->prepareRelationships();

        if (!$transaction->canUpdateRelationships()) {
            throw new \Exception('Relationships cannot be updated');
        }
        // dump('can update', $transaction, $transaction->toArray());
        // Fill relationship data if provided
        foreach ($transaction->getRelationshipsToSave() as $relationshipName => $relatedModels) {
            if ($transaction->doOverwriteRelationships($relationshipName)) {
                $transaction->$relationshipName()->delete();
            }
            if ($relatedModels[0] ?? false) {
                if (is_array($relatedModels[0])) {
                    dd($relatedModels, $transaction->toArray(), debug_backtrace());
                }
                // dump($relatedModels, $transaction->toArray());
            }
            $transaction->$relationshipName()->saveMany($relatedModels);
            // dump('saved?', $relatedModels);
        }
        $transaction->clearRelationshipsToSave();
    }
}
