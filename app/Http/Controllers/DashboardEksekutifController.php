<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardEksekutifController extends Controller
{
    public function ringkasan()
    {
        return view('operator.eksekutif.ringkasan');
    }

    public function peta()
    {
        return view('operator.eksekutif.peta');
    }

    public function sla()
    {
        return view('operator.eksekutif.sla');
    }

    public function analisis()
    {
        return view('operator.eksekutif.analisis');
    }
}