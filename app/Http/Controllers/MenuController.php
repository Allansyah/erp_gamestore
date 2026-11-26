<?php

namespace App\Http\Controllers;

use App\DataTables\MenuDataTable;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MenuController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(MenuDataTable $datatable)
    {

        Gate::authorize('read konfigurasi/menu');
        $title = "List Menu";
        $parent = Menu::where('main_menu', NULL)->orderBy('sort')->get();

        return $datatable->render('konfigurasi.menu', compact('title', 'parent'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        Gate::authorize('create konfigurasi/menu');

        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize(($request->mode_form === 'Ubah' ? 'update ' : 'create ') . 'konfigurasi/menu');

        $error = "";
        $data['name'] = ($_POST["nama"] != "") ? $_POST["nama"] : "";
        $data['url'] = ($_POST["urlMenu"] != "") ? $_POST["urlMenu"] : "";
        $data['icon'] = ($_POST["iconMenu"] != "") ? $_POST["iconMenu"] : "";
        $data['main_menu'] = ($_POST["parentMenu"] != NULL) ? $_POST["parentMenu"] : NULL;
        $data['sort'] = ($_POST["indexMenu"] != "") ? $_POST["indexMenu"] : "";
        $data['menu_heading'] = ($_POST["headingMenu"] != "") ? $_POST["headingMenu"] : "";
        $id_menu = $_POST['id_menu'];
        $mode_form = ($_POST["mode_form"] != "") ? $_POST["mode_form"] : "";

        if ($mode_form == "Tambah") {
            if (Menu::where('name', '=', $data['name'])->count() == 0) {
                Menu::Create($data);
            } else {
                $error = "Maaf, Menu Sudah Digunakan. !!!";
            }
        } else if ($mode_form == "Ubah") {
            if (Menu::where('id', '=', $id_menu)->count() > 0) {
                $data['updated_at'] = date("Y-m-d H:i:s");
                Menu::find($id_menu)->update($data);;
            } else {
                $error = "Maaf, Menu Tidak ditemukan. !!!";
            }
        }
        if (response() === FALSE) {
            $return["msgServer"] = "Simpan Data Menu Gagal. !!!";
            $return["success"] = FALSE;
        } else {
            if ($error != "") {
                $return["msgServer"] = $error;
                $return["success"] = FALSE;
            } else {
                $return["msgServer"] = "Simpan Data Menu Berhasil.";
                $return["success"] = TRUE;
            }
        }
        echo json_encode($return);
    }

    /**
     * Display the specified resource.
     */
    public function show(Menu $menu)
    {
        Gate::authorize('read konfigurasi/menu');

        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        Gate::authorize('update konfigurasi/menu');

        $role = menu::find($id);
        return response()->json($role);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Menu $menu)
    {
        Gate::authorize('update konfigurasi/menu');

        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        Gate::authorize('delete konfigurasi/menu');

        Menu::find($id)->delete();
        if (response() === false) {
            $return["msgServer"] = "Hapus Data Menu Gagal.";
            $return["success"] = false;
        } else {
            $return["msgServer"] = "Hapus Data Menu Berhasil.";
            $return["success"] = true;
        }
        echo json_encode($return);
    }
}
