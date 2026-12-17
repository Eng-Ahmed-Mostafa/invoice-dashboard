<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use SoftDeletes, HasFactory;
    protected $fillable = [
        'username',
        'email',
        'phone',
        'address',
        'note',
        'payment_terms',
        'user_id'
    ];

    /**
     * How many days this client gets to pay; the invoice form starts from it.
     */
    protected $casts = [
        'payment_terms' => 'integer',
    ];

    public function user(){
        return $this->belongsTo(User::class);
    }
    

    public function invoices() {
        return $this->hasMany(Invoice::class);
    }

}
