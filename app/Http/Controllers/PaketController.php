<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use Illuminate\Http\Request;

class PaketController extends Controller
{
    // Menampilkan form input paket.
    public function create()
    {
        $pelanggan = Pelanggan::oldest('id')->get();

        return view('paket.create', compact('pelanggan'));
    }
}