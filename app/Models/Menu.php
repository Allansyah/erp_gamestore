<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;


class Menu extends Model
{
    use HasFactory, LogsActivity;


    protected $table = 'navigations';

    protected $fillable = [
        'name',
        'url',
        'icon',
        'main_menu',
        'sort',
        'heading_menu',
    ];

    public function getActivitylogOptions(): LogOptions
    {

        return LogOptions::defaults()
            ->logFillable('*');
        // Chain fluent methods for configuration options
    }
}
