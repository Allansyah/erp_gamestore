<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AksesRole extends Model
{
    use HasFactory;
    protected $table = 'roles';
    protected $primaryKey = 'id';

    function CheckData($roleId = "", $permitId = "")
    {
       $query =  DB::table('role_has_permissions')
            ->where("role_id", '=', $roleId)
            ->where("permission_id", $permitId)
            ->get();
        return $query->count();
    }

    public function getRoleId()
    {
        // Get the authenticated user
        $user = Auth::user();

        // Check if the user is authenticated
        if ($user) {
            // Assuming there's a 'roles' relationship defined on the User model
            // and 'id' is the primary key column for the roles table
            $roleId = $user->roles()->pluck('id')->first();

            // $roleId now contains the ID of the role associated with the authenticated user
            return $roleId;
        }

        return null; // User is not authenticated
    }
}
