<?php

namespace App\Http\Controllers\sales;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AnteriorController extends Controller
{
    //
    public function index()
    {
        return view('sale.anterior');
    }
}
