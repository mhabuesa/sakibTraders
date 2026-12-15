<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class CommissionReceipt extends Model
{
    public const VISIBLE_AMOUNT = 'ROUND(commission_receipts.amount - COALESCE((SELECT SUM(cp.amount) FROM commission_payouts cp INNER JOIN purchase_invoices pi ON pi.id = cp.purchase_invoice_id WHERE cp.commission_receipt_id = commission_receipts.id AND pi.deleted_at IS NOT NULL), 0), 2)';

    protected $fillable = ['company_id', 'amount', 'received_date', 'payment_method', 'note'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'received_date' => 'date'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(CommissionPayout::class);
    }

    public function scopeVisible(Builder $query): void
    {
        $query->whereRaw(self::VISIBLE_AMOUNT.' > 0');
    }

    public function scopeWithVisibleAmount(Builder $query): void
    {
        $query->select('commission_receipts.*')->selectRaw(self::VISIBLE_AMOUNT.' AS visible_amount');
    }

    public function activeAllocations(): HasMany
    {
        return $this->allocations()->whereHas('invoice');
    }
}
