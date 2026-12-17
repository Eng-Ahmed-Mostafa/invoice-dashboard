<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use SoftDeletes, HasFactory;
    protected $fillable = [
        'user_id',
        'invoice_number',
        'invoice_date',
        'due_date',
        'total_amount',
        'status',
        'client_id',
    ];

    /**
     * An invoice always belongs to the owner of its client.
     */
    protected static function booted(): void
    {
        static::saving(function (Invoice $invoice) {
            if (! $invoice->user_id && $invoice->client_id) {
                $invoice->user_id = Client::whereKey($invoice->client_id)->value('user_id');
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
    ];


    // public function cart() {
    //     return $this->belongsTo(Cart::class);
    // }

    // Calculate due date based on invoice date and due time
    // public function dueDate($invoice_date,$days = 7) {
    //     if (!$this->due_date) {
    //         $this->due_date = Carbon::parse($invoice_date)
    //             ->addDays((int)$days);
    //     }
    //     return $this->due_date ?? Carbon::parse($invoice_date)->addDays(7);
    // }

    // Calculate total amount based on associated products
    // public function calcTotalAmount($products)
    // {
    //     $total = 0;

    //     foreach ($products as $product) {
    //         $total += $product->price * $product->pivot->quantity;
    //     }

    //     $this->total_amount = $total;

    //     return $this->total_amount;
    // }

    /**
     * An invoice is overdue once it is unpaid and its due date has gone by.
     */
    public function isOverdue(): bool
    {
        return $this->status !== 'paid'
            && $this->due_date !== null
            && $this->due_date->lt(today());
    }

    /**
     * The word to print for the status: paid, overdue or unpaid.
     */
    public function statusLabel(): string
    {
        if ($this->status === 'paid') {
            return 'paid';
        }

        return $this->isOverdue() ? 'overdue' : 'unpaid';
    }

    public function invoiceItems()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
