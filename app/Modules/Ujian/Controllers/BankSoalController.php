<?php

namespace App\Modules\Ujian\Controllers;

use App\Exceptions\PesanPenggunaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ujian\PerbaruiBankSoalRequest;
use App\Http\Requests\Ujian\SimpanBankSoalRequest;
use App\Models\BankSoal;
use App\Models\ProgramTes;
use App\Modules\Ujian\Services\LayananBankSoal;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BankSoalController extends Controller
{
    public function __construct(
        private LayananBankSoal $layananBank,
    ) {}

    public function daftar(): Response
    {
        return Inertia::render('BankSoal/KelolaBankSoal/index', $this->layananBank->dataDaftar());
    }

    public function daftarProgramTes(ProgramTes $programTes): Response
    {
        return Inertia::render('BankSoal/KelolaBankSoal/index', $this->layananBank->dataDaftar($programTes->id) + [
            'programTesTerpilih' => $programTes,
        ]);
    }

    public function simpan(SimpanBankSoalRequest $request): RedirectResponse
    {
        $this->layananBank->simpan($request->validated());

        return back()->with('success', 'Bank soal berhasil dibuat.');
    }

    public function perbarui(PerbaruiBankSoalRequest $request, BankSoal $bankSoal): RedirectResponse
    {
        $this->layananBank->perbarui($bankSoal, $request->validated());

        return back()->with('success', 'Bank soal berhasil diperbarui.');
    }

    public function hapus(BankSoal $bankSoal): RedirectResponse
    {
        try {
            $this->layananBank->hapus($bankSoal);
        } catch (PesanPenggunaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Bank soal berhasil dihapus.');
    }
}
