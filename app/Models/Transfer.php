<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transfer extends Model
{
    use HasFactory;

    protected $fillable = [
        'from_headquarter_id',
        'to_headquarter_id',
        'user_id',
        'status',
        'description',
    ];

    public function fromHeadquarter()
    {
        return $this->belongsTo(Headquarter::class, 'from_headquarter_id');
    }

    public function toHeadquarter()
    {
        return $this->belongsTo(Headquarter::class, 'to_headquarter_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function details()
    {
        return $this->hasMany(TransferDetail::class);
    }

    public function images()
    {
        return $this->hasMany(TransferImage::class);
    }
}
