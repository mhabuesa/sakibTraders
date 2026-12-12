<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompanyPayment extends Model
{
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
}
