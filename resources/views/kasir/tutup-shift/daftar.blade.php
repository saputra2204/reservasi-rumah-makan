@extends('layouts.utama')

@section('title', 'Tutup Shift Kasir MYCI')
@section('meta_description', 'Tutup shift dan input stok akhir aktual bahan baku.')

@section('content')

<section class="section-padding reservation-section">
    <div class="container">

        <div class="reservation-form-card mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">

                <div>
                    <span class="hero-badge mb-3">
                        <i class="bi bi-clock-history"></i>
                        Tutup Shift Kasir
                    </span>

                    <h1 class="section-title mb-2">
                        Stok Akhir Shift
                    </h1>
                </div>

                <div class="text-md-end">
                    <small class="text-muted d-block">
                        Tanggal Operasional
                    </small>

                    <strong>
                        {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y') }}
                    </strong>
                </div>

            </div>
        </div>


        @if ($shift && $shift->status === 'closed')

            <div class="alert alert-success mb-4">
                <strong>Shift sudah ditutup.</strong><br>

                Shift tanggal
                {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y') }}
                sudah ditutup

                @if ($shift->closed_at)
                    pada {{ $shift->closed_at->format('d/m/Y H:i') }} WIB.
                @endif
            </div>

        @else

            <div class="alert alert-warning mb-4">
                <strong>Periksa stok fisik terlebih dahulu.</strong><br>
                Masukkan jumlah stok yang benar-benar tersisa di dapur atau gudang.
                Nilai stok akhir ini akan digunakan untuk menghitung pemakaian aktual bahan baku.
            </div>

        @endif


        <div class="reservation-form-card">

            <div class="mb-4">
                <h4 class="reservation-group-title mb-1">
                    Bahan Baku
                </h4>

                <p class="text-muted mb-0">
                    Masukkan stok akhir aktual untuk setiap bahan baku.
                </p>
            </div>


            @if ($bahanBaku->isEmpty())

                <div class="alert alert-warning mb-0">
                    Belum ada data bahan baku.
                </div>

            @else

                <form id="formTutupShift">
                    @csrf

                    <input
                        type="hidden"
                        name="tanggal"
                        value="{{ $tanggal }}"
                    >

                    <div class="table-responsive">
                        <table class="table align-middle">

                            <thead>
                                <tr>
                                    <th style="min-width: 220px;">
                                        Bahan Baku
                                    </th>

                                    <th style="width: 160px;">
                                        Satuan
                                    </th>

                                    <th style="min-width: 200px;">
                                        Stok Akhir Aktual
                                    </th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($bahanBaku as $bahan)

                                    @php
                                        $stokHarian = $shift
                                            ? $shift->stokHarian
                                                ->firstWhere('bahan_baku_id', $bahan->id)
                                            : null;
                                    @endphp

                                    <tr>
                                        <td>
                                            <strong>
                                                {{ $bahan->name }}
                                            </strong>

                                            <input
                                                type="hidden"
                                                name="stok[{{ $loop->index }}][bahan_baku_id]"
                                                value="{{ $bahan->id }}"
                                            >
                                        </td>

                                        <td>
                                            {{ $bahan->unit ?? '-' }}
                                        </td>

                                        <td>
                                            <div class="input-group">
                                                <input
                                                    type="number"
                                                    class="form-control"
                                                    name="stok[{{ $loop->index }}][stok_akhir]"
                                                    value="{{ $stokHarian?->stok_akhir }}"
                                                    min="0"
                                                    step="0.001"
                                                    placeholder="0"
                                                    required
                                                    {{ $shift && $shift->status === 'closed' ? 'disabled' : '' }} >

                                                @if (!empty($bahan->unit))
                                                    <span class="input-group-text">
                                                        {{ $bahan->unit }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>

                                @endforeach
                            </tbody>

                        </table>
                    </div>


                    @if (!$shift || $shift->status !== 'closed')

                        <div class="reservation-disclaimer mt-4">
                            <strong>Perhatian</strong><br>
                            Setelah shift ditutup, stok akhir akan disimpan sebagai data harian
                            dan menjadi dasar stok awal pada hari berikutnya.
                        </div>


                        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">

                            <a
                                href="{{ url('/kasir') }}"
                                class="btn btn-myci-outline"
                            >
                                Kembali
                            </a>

                            <button
                                type="submit"
                                class="btn btn-myci"
                                id="btnTutupShift"
                            >
                                <i class="bi bi-check-circle me-1"></i>
                                Tutup Shift
                            </button>

                        </div>

                    @endif
                </form>

            @endif

        </div>

    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formTutupShift');
    const button = document.getElementById('btnTutupShift');

    if (!form || !button) {
        return;
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        const setuju = confirm(
            'Yakin ingin menutup shift hari ini?\n\n' +
            'Pastikan semua stok akhir sudah sesuai dengan stok fisik.'
        );

        if (!setuju) {
            return;
        }

        const teksAwal = button.innerHTML;

        button.disabled = true;
        button.innerHTML = `
            <span class="spinner-border spinner-border-sm me-1"></span>
            Menutup Shift...
        `;

        try {
            const response = await fetch(
                @json(route('kasir.tutup-shift.store')),
                {
                    method: 'POST',

                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },

                    body: new FormData(form)
                }
            );

            const result = await response.json();

            if (!response.ok) {
                let message = result.message || 'Gagal menutup shift.';

                if (result.errors) {
                    message = Object.values(result.errors)
                        .flat()
                        .join('\n');
                }

                throw new Error(message);
            }

            alert(result.message || 'Shift berhasil ditutup.');

            window.location.reload();

        } catch (error) {
            alert(error.message);

            button.disabled = false;
            button.innerHTML = teksAwal;
        }
    });
});
</script>

@endsection