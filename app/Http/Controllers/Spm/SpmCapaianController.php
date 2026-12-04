<?php

namespace App\Http\Controllers\Spm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Spm\ToggleSpmPeriodeRequest;
use App\Http\Requests\Spm\UpsertSpmCapaianRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SpmCapaianController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu'), 403);

        return response('OK', 200);
    }

    public function upsert(UpsertSpmCapaianRequest $request): Response
    {
        return response('OK', 200);
    }

    public function lockPeriode(ToggleSpmPeriodeRequest $request): Response
    {
        return response('OK', 200);
    }

    public function unlockPeriode(ToggleSpmPeriodeRequest $request): Response
    {
        return response('OK', 200);
    }
}
