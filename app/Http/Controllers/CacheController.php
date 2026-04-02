<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class CacheController extends Controller
{
    public function index(){
        Artisan::call('cache:clear');
        return 'Application cache has clear successfully!';
    }
}
