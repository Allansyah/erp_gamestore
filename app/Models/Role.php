<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Models\Role as RoleSpatie;


class Role extends RoleSpatie
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {

        return LogOptions::defaults()
            ->logFillable('*');
        // Chain fluent methods for configuration options
    }
}
