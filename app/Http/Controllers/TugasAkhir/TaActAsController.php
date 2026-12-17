<?php

namespace App\Http\Controllers\TugasAkhir;

use App\Http\Controllers\Controller;
use App\Services\TugasAkhir\TaContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TaActAsController extends Controller
{
    public function __construct(private readonly TaContextService $context)
    {
    }

    public function switch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mahasiswa_registrasi_id' => ['required', 'string', 'max:36'],
        ]);

        $semester = $this->context->activeSemester();
        $user = $request->user();

        if (! $this->context->canActAsStudent($user, $validated['mahasiswa_registrasi_id'], $semester)) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk bertindak sebagai mahasiswa tersebut.');
        }

        $request->session()->put(TaContextService::SESSION_ACT_AS_KEY, $validated['mahasiswa_registrasi_id']);

        return back()->with('success', 'Berhasil beralih ke mode "Bertindak sebagai Mahasiswa".');
    }

    public function clear(Request $request): RedirectResponse
    {
        $request->session()->forget(TaContextService::SESSION_ACT_AS_KEY);

        return back()->with('success', 'Kembali ke tampilan normal.');
    }
}
