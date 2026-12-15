<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class CompanyPayment extends Model
{
    public const VISIBLE_AMOUNT = 'ROUND(company_payments.amount - COALESCE((SELECT SUM(ip.amount) FROM invoice_payments ip INNER JOIN purchase_invoices pi ON pi.id = ip.purchase_invoice_id WHERE ip.company_payment_id = company_payments.id AND pi.deleted_at IS NOT NULL), 0), 2)';

    protected $fillable = ['company_id', 'amount', 'payment_date', 'payment_method', 'note'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'payment_date' => 'date'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public function scopeVisible(Builder $query): void
    {
        $query->whereRaw(self::VISIBLE_AMOUNT.' > 0');
    }

    public function scopeWithVisibleAmount(Builder $query): void
    {
        $query->select('company_payments.*')->selectRaw(self::VISIBLE_AMOUNT.' AS visible_amount');
    }

    public function activeAllocations(): HasMany
    {
        return $this->allocations()->whereHas('invoice');
    }
}
