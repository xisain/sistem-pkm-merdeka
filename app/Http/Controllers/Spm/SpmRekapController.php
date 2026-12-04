<?php

namespace App\Http\Controllers\Spm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SpmRekapController extends Controller
{
    public function index(Request $request): Response
    {
        return response('OK', 200);
    }

    public function export(Request $request): Response
    {
        return response('OK', 200);
    }
}
