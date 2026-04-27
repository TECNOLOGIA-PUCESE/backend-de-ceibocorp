<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Headquarter extends Model
{
    use HasFactory;

    protected $table = 'headquarters';

    protected $fillable = [
        'name',
        'address',
        'phone',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }
    
    public function transfersOut()
    {
        return $this->hasMany(Transfer::class, 'from_headquarter_id');
    }

    public function transfersIn()
    {
        return $this->hasMany(Transfer::class, 'to_headquarter_id');
    }
}
