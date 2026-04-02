<?php

use App\Models\Navigation;
use Illuminate\Support\Facades\DB;

if (!function_exists('GetMainMenu')) {

    function getMenus()
    {
        return Navigation::with('subMenu')
            ->whereNull('main_menu')
            ->orderBy('main_menu', 'desc')
            ->orderBy('sort', 'asc')
            ->get();
    }


    function Getpermissions($filter)
    {
        $permit = DB::table('permissions')
            //            ->where('name', 'like', '%' . $filter . '%')
            ->where(DB::raw("SUBSTRING_INDEX(SUBSTRING_INDEX(name, ' ', 2), ' ', -1)"), "=", $filter)
            ->select("name", "id")
            ->orderBy('id', 'asc')
            ->get();

        return $permit;
    }

    function GetRoleAkses($roleId, $permitId)
    {
        // Get the name and id columns from the permissions table.
        $query = DB::table('role_has_permissions')
            // Order the results by the id column in ascending order.
            ->where("role_id", '=', $roleId)
            // Execute the query and return the results.
            ->where("permission_id", $permitId)
            ->get();
        return $query->count();
    }
}
