@extends('layouts.utama')

@section('title', 'Bahan Baku Admin MYCI')
@section('meta_description', 'Pengelolaan bahan baku dan stok MYCI.')

@section('content')
<section class="section-padding reservation-section">
    <div class="container">

        <div class="reservation-form-card mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
                <div>
                    <span class="hero-badge mb-3">
                        <i class="bi bi-box-seam"></i>
                        Admin Bahan Baku
                    </span>

                    <h1 class="section-title mb-2">Kelola Bahan Baku</h1>

                    <p class="text-muted mb-0">
                        Kelola data, stok, dan harga bahan baku.
                    </p>
                </div>

                <div>
                    <button
                        type="button"
                        class="btn btn-myci-primary"
                        id="btnTambah">
                        <i class="bi bi-plus-circle me-1"></i>
                        Tambah Bahan
                    </button>
                </div>
            </div>
        </div>

        <div id="alertContainer"></div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="reservation-form-card h-100">
                    <small class="text-muted">Total Bahan</small>
                    <h3 class="mb-0" id="totalBahan">0</h3>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="reservation-form-card h-100">
                    <small class="text-muted">Bahan Aktif</small>
                    <h3 class="mb-0" id="totalAktif">0</h3>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="reservation-form-card h-100">
                    <small class="text-muted">Stok Menipis</small>
                    <h3 class="mb-0 text-danger" id="totalMenipis">0</h3>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="reservation-form-card h-100">
                    <small class="text-muted">Nilai Stok</small>
                    <h5 class="mb-0" id="nilaiStok">Rp 0</h5>
                </div>
            </div>
        </div>

        <div class="reservation-form-card mb-4">
            <div class="row g-3">
                <div class="col-md-8">
                    <input
                        type="search"
                        class="form-control"
                        id="search"
                        placeholder="Cari bahan baku...">
                </div>

                <div class="col-md-4">
                    <select class="form-select" id="status">
                        <option value="">Semua status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                        <option value="low_stock">Stok menipis</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="reservation-form-card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama Bahan</th>
                            <th>Stok</th>
                            <th>Minimum</th>
                            <th>Harga Rata-rata</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>

                    <tbody id="tableBody">
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                Memuat data...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</section>

{{-- Modal tambah dan edit --}}
<div class="modal fade" id="formModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="formBahan">
            <div class="modal-header">
                <h5 class="modal-title" id="formTitle">
                    Tambah Bahan Baku
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>
            </div>

            <div class="modal-body">
                <input type="hidden" id="bahanId">

                <div class="mb-3">
                    <label class="form-label">Nama bahan</label>

                    <input
                        type="text"
                        class="form-control"
                        name="name"
                        id="name"
                        required>

                    <small class="text-danger error" data-field="name"></small>
                </div>

                <div class="mb-3">
                    <label class="form-label">Satuan</label>

                    <select
                        class="form-select"
                        name="unit"
                        id="unit"
                        required>
                        <option value="">Pilih satuan</option>
                        <option value="kg">Kilogram (kg)</option>
                        <option value="gram">Gram</option>
                        <option value="liter">Liter</option>
                        <option value="ml">Mililiter (ml)</option>
                        <option value="pcs">Pcs</option>
                        <option value="pack">Pack</option>
                        <option value="botol">Botol</option>
                    </select>

                    <small class="text-danger error" data-field="unit"></small>
                </div>

                <div class="mb-3" id="stokAwalGroup">
                    <label class="form-label">Stok awal</label>

                    <input
                        type="number"
                        class="form-control"
                        name="current_stock"
                        id="current_stock"
                        min="0"
                        step="0.001"
                        value="0">

                    <small
                        class="text-danger error"
                        data-field="current_stock">
                    </small>
                </div>

                <div class="mb-3">
                    <label class="form-label">Stok minimum</label>

                    <input
                        type="number"
                        class="form-control"
                        name="minimum_stock"
                        id="minimum_stock"
                        min="0"
                        step="0.001"
                        value="0"
                        required>

                    <small
                        class="text-danger error"
                        data-field="minimum_stock">
                    </small>
                </div>

                <div>
                    <label class="form-label">Harga rata-rata</label>

                    <div class="input-group">
                        <span class="input-group-text">Rp</span>

                        <input
                            type="number"
                            class="form-control"
                            name="average_cost"
                            id="average_cost"
                            min="0"
                            value="0"
                            required>
                    </div>

                    <small
                        class="text-danger error"
                        data-field="average_cost">
                    </small>
                </div>
            </div>

            <div class="modal-footer">
                <button
                    type="button"
                    class="btn btn-outline-secondary"
                    data-bs-dismiss="modal">
                    Batal
                </button>

                <button
                    type="submit"
                    class="btn btn-myci-primary"
                    id="btnSimpan">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal stok --}}
<div class="modal fade" id="stokModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="formStok">
            <div class="modal-header">
                <h5 class="modal-title">Ubah Stok</h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>
            </div>

            <div class="modal-body">
                <input type="hidden" id="stokBahanId">

                <div class="alert alert-light border">
                    <strong id="stokBahanNama">-</strong>
                    <br>
                    <small id="stokSaatIni">Stok saat ini: 0</small>
                </div>

                <div class="mb-3">
                    <label class="form-label">Jenis perubahan</label>

                    <select
                        class="form-select"
                        name="movement_type"
                        id="movement_type">
                        <option value="purchase">Pembelian</option>
                        <option value="adjustment">Penyesuaian</option>
                        <option value="return">Pengembalian</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Jumlah perubahan</label>

                    <input
                        type="number"
                        class="form-control"
                        name="quantity_change"
                        id="quantity_change"
                        step="0.001"
                        required>

                    <small class="text-muted">
                        Gunakan angka negatif untuk mengurangi stok.
                    </small>

                    <div>
                        <small
                            class="text-danger error-stok"
                            data-field="quantity_change">
                        </small>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Harga satuan</label>

                    <div class="input-group">
                        <span class="input-group-text">Rp</span>

                        <input
                            type="number"
                            class="form-control"
                            name="unit_cost"
                            id="unit_cost"
                            min="0">
                    </div>
                </div>

                <div>
                    <label class="form-label">Catatan</label>

                    <textarea
                        class="form-control"
                        name="notes"
                        rows="2">
                    </textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button
                    type="button"
                    class="btn btn-outline-secondary"
                    data-bs-dismiss="modal">
                    Batal
                </button>

                <button
                    type="submit"
                    class="btn btn-myci-primary"
                    id="btnSimpanStok">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = @json(csrf_token());
    const baseUrl = @json(url('/admin/bahan-baku'));
    const dataUrl = @json(route('admin.bahan-baku.data'));

    const formModal = new bootstrap.Modal('#formModal');
    const stokModal = new bootstrap.Modal('#stokModal');

    const tableBody = document.getElementById('tableBody');
    const formBahan = document.getElementById('formBahan');
    const formStok = document.getElementById('formStok');

    let daftarBahan = [];
    let timer;

    const rupiah = nilai => new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    }).format(nilai || 0);

    const angka = nilai => new Intl.NumberFormat('id-ID', {
        maximumFractionDigits: 3
    }).format(nilai || 0);

    const aman = nilai => String(nilai ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    async function kirim(url, options = {}) {
        const response = await fetch(url, {
            ...options,
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                ...(options.headers || {})
            }
        });

        const hasil = await response.json();

        if (!response.ok) {
            const error = new Error(
                hasil.message || 'Terjadi kesalahan.'
            );

            error.status = response.status;
            error.errors = hasil.errors || {};

            throw error;
        }

        return hasil;
    }

    function alertPesan(pesan, tipe = 'success') {
        document.getElementById('alertContainer').innerHTML = `
            <div class="alert alert-${tipe} alert-dismissible">
                ${aman(pesan)}

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
                </button>
            </div>
        `;
    }

    function hapusError() {
        document.querySelectorAll('.error, .error-stok')
            .forEach(element => element.textContent = '');
    }

    function tampilkanError(errors, selector = '.error') {
        Object.entries(errors).forEach(([field, messages]) => {
            const element = document.querySelector(
                `${selector}[data-field="${field}"]`
            );

            if (element) {
                element.textContent = messages[0];
            }
        });
    }

    function tampilkanTabel() {
        if (!daftarBahan.length) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center py-4">
                        Belum ada data bahan baku.
                    </td>
                </tr>
            `;

            return;
        }

        tableBody.innerHTML = daftarBahan.map(item => `
            <tr>
                <td>
                    <strong>${aman(item.name)}</strong>
                    <br>
                    <small class="text-muted">${aman(item.unit)}</small>
                </td>

                <td>
                    ${angka(item.current_stock)} ${aman(item.unit)}
                </td>

                <td>
                    ${angka(item.minimum_stock)} ${aman(item.unit)}
                </td>

                <td>${rupiah(item.average_cost)}</td>

                <td>
                    <span class="badge ${item.low_stock
                        ? 'bg-danger'
                        : 'bg-success'}">
                        ${item.low_stock ? 'Menipis' : 'Aman'}
                    </span>

                    ${!item.is_active
                        ? '<span class="badge bg-secondary">Nonaktif</span>'
                        : ''}
                </td>

                <td class="text-end">
                    <button
                        class="btn btn-sm btn-myci-outline btn-edit"
                        data-id="${item.id}">
                        Edit
                    </button>

                    <button
                        class="btn btn-sm btn-outline-primary btn-stok"
                        data-id="${item.id}">
                        Stok
                    </button>

                    <button
                        class="btn btn-sm btn-outline-secondary btn-status"
                        data-id="${item.id}">
                        ${item.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                    </button>
                </td>
            </tr>
        `).join('');
    }

    async function muatData() {
        tableBody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center py-4">
                    Memuat data...
                </td>
            </tr>
        `;

        const params = new URLSearchParams({
            search: document.getElementById('search').value,
            status: document.getElementById('status').value
        });

        try {
            const hasil = await kirim(`${dataUrl}?${params}`);

            daftarBahan = hasil.data || [];

            document.getElementById('totalBahan').textContent =
                hasil.summary.total;

            document.getElementById('totalAktif').textContent =
                hasil.summary.active;

            document.getElementById('totalMenipis').textContent =
                hasil.summary.low_stock;

            document.getElementById('nilaiStok').textContent =
                rupiah(hasil.summary.stock_value);

            tampilkanTabel();
        } catch (error) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center text-danger py-4">
                        ${aman(error.message)}
                    </td>
                </tr>
            `;
        }
    }

    function cariBahan(id) {
        return daftarBahan.find(
            item => Number(item.id) === Number(id)
        );
    }

    document.getElementById('btnTambah').addEventListener('click', () => {
        formBahan.reset();
        hapusError();

        document.getElementById('bahanId').value = '';
        document.getElementById('formTitle').textContent =
            'Tambah Bahan Baku';

        document.getElementById('stokAwalGroup')
            .classList.remove('d-none');

        formModal.show();
    });

    tableBody.addEventListener('click', async event => {
        const tombol = event.target.closest('button');

        if (!tombol) return;

        const item = cariBahan(tombol.dataset.id);

        if (!item) return;

        if (tombol.classList.contains('btn-edit')) {
            formBahan.reset();
            hapusError();

            document.getElementById('bahanId').value = item.id;
            document.getElementById('name').value = item.name;
            document.getElementById('unit').value = item.unit;
            document.getElementById('minimum_stock').value =
                item.minimum_stock;

            document.getElementById('average_cost').value =
                item.average_cost;

            document.getElementById('formTitle').textContent =
                'Edit Bahan Baku';

            document.getElementById('stokAwalGroup')
                .classList.add('d-none');

            formModal.show();
        }

        if (tombol.classList.contains('btn-stok')) {
            formStok.reset();
            hapusError();

            document.getElementById('stokBahanId').value = item.id;
            document.getElementById('stokBahanNama').textContent =
                item.name;

            document.getElementById('stokSaatIni').textContent =
                `Stok saat ini: ${angka(item.current_stock)} ${item.unit}`;

            document.getElementById('unit_cost').value =
                item.average_cost;

            stokModal.show();
        }

        if (tombol.classList.contains('btn-status')) {
            if (!confirm(`Ubah status ${item.name}?`)) return;

            const data = new FormData();
            data.append('_method', 'PATCH');

            try {
                const hasil = await kirim(
                    `${baseUrl}/${item.id}/status`,
                    {
                        method: 'POST',
                        body: data
                    }
                );

                alertPesan(hasil.message);
                muatData();
            } catch (error) {
                alertPesan(error.message, 'danger');
            }
        }
    });

    formBahan.addEventListener('submit', async event => {
        event.preventDefault();
        hapusError();

        const id = document.getElementById('bahanId').value;
        const data = new FormData(formBahan);
        const tombol = document.getElementById('btnSimpan');

        let url = baseUrl;

        if (id) {
            url = `${baseUrl}/${id}`;
            data.append('_method', 'PUT');
            data.delete('current_stock');
        }

        tombol.disabled = true;

        try {
            const hasil = await kirim(url, {
                method: 'POST',
                body: data
            });

            formModal.hide();
            alertPesan(hasil.message);
            muatData();
        } catch (error) {
            if (error.status === 422) {
                tampilkanError(error.errors);
            } else {
                alertPesan(error.message, 'danger');
            }
        } finally {
            tombol.disabled = false;
        }
    });

    formStok.addEventListener('submit', async event => {
        event.preventDefault();
        hapusError();

        const id = document.getElementById('stokBahanId').value;
        const data = new FormData(formStok);
        const tombol = document.getElementById('btnSimpanStok');

        tombol.disabled = true;

        try {
            const hasil = await kirim(
                `${baseUrl}/${id}/stok`,
                {
                    method: 'POST',
                    body: data
                }
            );

            stokModal.hide();
            alertPesan(hasil.message);
            muatData();
        } catch (error) {
            if (error.status === 422) {
                tampilkanError(error.errors, '.error-stok');
            } else {
                alertPesan(error.message, 'danger');
            }
        } finally {
            tombol.disabled = false;
        }
    });

    document.getElementById('status')
        .addEventListener('change', muatData);

    document.getElementById('search')
        .addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(muatData, 400);
        });

    muatData();
});
</script>
@endpush