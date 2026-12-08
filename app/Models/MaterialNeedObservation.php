<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaterialNeedObservation extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['observed_at' => 'date'];

    public function controlSheet()
    {
        return $this->belongsTo(VehicleControlSheet::class);
    }
}
