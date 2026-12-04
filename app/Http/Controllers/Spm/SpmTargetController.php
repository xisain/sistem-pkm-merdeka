<?php

namespace App\Http\Controllers\Spm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Spm\CopySpmTargetRequest;
use App\Http\Requests\Spm\StoreSpmTargetRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SpmTargetController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu'), 403);

        return response('OK', 200);
    }

    public function upsert(StoreSpmTargetRequest $request): Response
    {
        return response('OK', 200);
    }

    public function copyFromYear(CopySpmTargetRequest $request): Response
    {
        return response('OK', 200);
    }
}
