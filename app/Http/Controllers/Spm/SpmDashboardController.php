<?php

namespace App\Http\Controllers\Spm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SpmDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        return response('OK', 200);
    }
}
