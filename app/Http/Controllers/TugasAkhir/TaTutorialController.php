<?php

namespace App\Http\Controllers\TugasAkhir;

use App\Http\Controllers\Controller;
use App\Services\TugasAkhir\TaContextService;
use Illuminate\Http\Request;

class TaTutorialController extends Controller
{
    public function __construct(private readonly TaContextService $context)
    {
    }

    public function index(Request $request)
    {
        $ctx = $this->context->resolve($request);

        return view('tugas_akhir.tutorial', [
            'ctx' => $ctx,
        ]);
    }
}
