<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Country pickled per hashed IP so the external geolocation call happens at
 * most once a fortnight per visitor (1.10.6 + GDPR minimisation).
 */
class VisitGeoCache extends Model
{
    protected $table = 'visit_geo_cache';

    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'ip_hash';

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = ['ip_hash', 'country', 'checked_at'];

    protected $casts = [
        'checked_at' => 'datetime',
    ];
}