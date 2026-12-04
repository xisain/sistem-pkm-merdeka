<?php

namespace App\Http\Controllers\Spm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Spm\UpdateSpmIndikatorRequest;
use App\Models\Spm\SpmIndikator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SpmMasterController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->hasRole('admin', 'programmer'), 403);

        return response('OK', 200);
    }

    public function updateIndikator(UpdateSpmIndikatorRequest $request, SpmIndikator $indikator): Response
    {
        abort_unless($request->user()?->hasRole('admin', 'programmer'), 403);

        return response('OK', 200);
    }
}
