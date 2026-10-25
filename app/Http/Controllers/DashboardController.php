<?php

namespace App\Http\Controllers;

class DashboardController extends Controller
{
    public function warga()
    {
        return view('warga.beranda');
    }

    public function operator()
    {
        return view('operator.beranda');
    }
}