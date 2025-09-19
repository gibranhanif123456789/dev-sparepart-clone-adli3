@extends('layouts.superadmin')

@section('title', 'Request Barang - Superadmin')

@section('content')
    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold mb-0"><i class="bi bi-cart-check me-2"></i>Daftar Request Barang</h4>
                <p class="text-muted mb-0">Kelola permintaan barang dari berbagai RO</p>
            </div>
            <div>
                <span class="badge bg-light text-dark me-2">
                    <i class="bi bi-calendar me-1"></i> {{ date('d F Y') }}
                </span>
                <a href="{{ route('superadmin.dashboard') }}" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                </a>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-card card p-3 mb-4">
        <h5 class="mb-4"><i class="bi bi-funnel me-2"></i>Filter Request</h5>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label for="statusFilter" class="form-label">Status Request</label>
                <select class="form-select" id="statusFilter">
                    <option value="">Semua Status</option>
                    <option value="menunggu">Menunggu Approval</option>
                    <option value="diproses">Diproses</option>
                    <option value="disetujui">Disetujui</option>
                    <option value="ditolak">Ditolak</option>
                    <option value="dikirim">Dikirim</option>
                </select>
            </div>
            <div class="col-md-4 mb-3">
                <label for="dateFilter" class="form-label">Tanggal Request</label>
                <input type="date" class="form-control" id="dateFilter">
            </div>
            <div class="col-md-4 mb-3">
                <label for="searchFilter" class="form-label">Cari Request</label>
                <div class="input-group">
                    <input type="text" class="form-control" placeholder="Cari ID atau nama barang..." id="searchFilter">
                    <button class="btn btn-primary">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </div>
        </div>
        <div class="d-flex justify-content-end">
            <button class="btn btn-light me-2">
                <i class="bi bi-arrow-clockwise me-1"></i> Reset
            </button>
            <button class="btn btn-primary">
                <i class="bi bi-filter me-1"></i> Terapkan Filter
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="dashboard-card p-3">
                <div class="d-flex align-items-center">
                    <div class="bg-warning bg-opacity-10 p-3 rounded me-3">
                        <i class="bi bi-clock-history text-warning fs-4"></i>
                    </div>
                    <div>
                        <h6 class="mb-0">Pending</h6>
                        <h4 class="mb-0 fw-bold text-warning">{{ $requests->count() }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="dashboard-card p-3">
                <div class="d-flex align-items-center">
                    <div class="bg-success bg-opacity-10 p-3 rounded me-3">
                        <i class="bi bi-check-circle text-success fs-4"></i>
                    </div>
                    <div>
                        <h6 class="mb-0">Disetujui</h6>
                        <h4 class="mb-0 fw-bold text-success">12</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="dashboard-card p-3">
                <div class="d-flex align-items-center">
                    <div class="bg-danger bg-opacity-10 p-3 rounded me-3">
                        <i class="bi bi-x-circle text-danger fs-4"></i>
                    </div>
                    <div>
                        <h6 class="mb-0">Ditolak</h6>
                        <h4 class="mb-0 fw-bold text-danger">2</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Table -->
    <table class="table">
        <thead>
            <tr>
                <th>ID Transaksi</th>
                <th>Tanggal</th>
                <th>Requester</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($requests as $req)
                <tr>
                    <td>{{ $req->tiket }}</td>
                    <td>{{ \Carbon\Carbon::parse($req->tanggal_permintaan)->translatedFormat('d M Y') }}</td>
                    <td>{{ $req->user->name ?? 'User' }}</td>
                    <td><span class="badge bg-warning">Menunggu</span></td>
                    <td>
                        <button class="btn btn-sm btn-primary" onclick="showRequestDetail('{{ $req->tiket }}')">
                            Detail
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center">Tidak ada permintaan menunggu approval.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Pagination -->
    <div class="pagination-container d-flex justify-content-between align-items-center mt-3">
        <div class="text-muted">
            Menampilkan {{ $requests->firstItem() ?? 0 }} hingga {{ $requests->lastItem() ?? 0 }} dari {{ $requests->total() }} entri
        </div>
        <nav aria-label="Page navigation">
            {{ $requests->links() }}
        </nav>
    </div>

    <!-- Modal -->
<div class="modal fade" id="requestDetailModal" tabindex="-1" aria-labelledby="requestDetailLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="requestDetailLabel">Detail Request Barang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <!-- Data Request (readonly) -->
                <div class="mb-4">
                    <h6 class="fw-bold text-primary mb-2"><i class="bi bi-cart-check"></i> Data Request (readonly)</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>No Tiket:</strong> <span id="detailReqId"></span></p>
                            <p><strong>Requester:</strong> <span id="detailRequester"></span></p>
                            <p><strong>Tanggal Request:</strong> <span id="detailTanggal"></span></p>
                            <p><strong>Status:</strong> <span class="badge bg-warning" id="detailStatus">Menunggu Approval</span></p>
                        </div>
                    </div>
                </div>

                <!-- Table Items Diminta -->
                <div class="table-responsive mb-4">
                    <table class="table table-bordered">
                        <thead class="table-primary">
                            <tr>
                                <th>No</th>
                                <th>Kategori</th>
                                <th>Nama Item</th>
                                <th>Deskripsi</th>
                                <th>Jumlah Diminta</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody id="detailItems">
                            <!-- Diisi oleh JS -->
                        </tbody>
                    </table>
                </div>

                <!-- Form Pengiriman (Readonly) -->
                <div id="section-pengiriman" style="display: none;">
                    <hr>
                    <h6 class="fw-bold text-success mb-3"><i class="bi bi-truck"></i> Form Pengiriman (readonly)</h6>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Tanggal Pengiriman</label>
                            <input type="text" class="form-control" id="detailTglKirim" readonly>
                        </div>
                    </div>

                    <div class="table-responsive mb-3">
                        <table class="table table-bordered">
                            <thead class="table-success">
                                <tr>
                                    <th>No</th>
                                    <th>Kategori</th>
                                    <th>Nama</th>
                                    <th>Tipe</th>
                                    <th>Merk</th>
                                    <th>Nomor Serial</th>
                                    <th>Jumlah</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody id="detailPengirimanItems">
                                <!-- Diisi oleh JS -->
                            </tbody>
                        </table>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Catatan</label>
                        <textarea class="form-control" id="detailCatatanKirim" rows="3" readonly></textarea>
                    </div>
                </div>
            </div>

           <div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>

    @if(Auth::id() === 13)
        <button type="button" class="btn btn-success" onclick="approveRequest()">Approve</button>
        <button type="button" class="btn btn-danger" onclick="rejectRequest()">Reject</button>
    @elseif(Auth::id() === 14)
        <button type="button" class="btn btn-success" onclick="approveRequest()">Final Approve</button>
        <button type="button" class="btn btn-danger" onclick="rejectRequest()">Reject</button>
    @endif
</div>


        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function showRequestDetail(tiket) {
    fetch(`/requestbarang/${tiket}`)
        .then(response => {
            if (!response.ok) throw new Error('Not Found');
            return response.json();
        })
        .then(data => {
            console.log("🔍 Data lengkap dari API:", data); // 🔥 DEBUG: cek isi data

            document.getElementById("detailReqId").innerText = data.tiket;
            document.getElementById("detailRequester").innerText = data.user?.name || 'User';
            document.getElementById("detailTanggal").innerText = new Date(data.tanggal_permintaan)
                .toLocaleDateString('id-ID', {
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                });

            const statusBadge = document.getElementById("detailStatus");
            if (statusBadge) {
                statusBadge.innerText = "Menunggu Approval";
                statusBadge.className = "badge bg-warning";
            }

            // Isi barang diminta
            let itemsHtml = "";
            data.details.forEach((item, index) => {
                itemsHtml += `
                    <tr>
                        <td>${index + 1}</td>
                        <td>${item.kategori || '-'}</td>
                        <td>${item.nama || '-'}</td>
                        <td>${item.deskripsi || '-'}</td>
                        <td>${item.jumlah}</td>
                        <td>${item.keterangan || '-'}</td>
                    </tr>
                `;
            });
            document.getElementById("detailItems").innerHTML = itemsHtml;

            // Tampilkan form pengiriman jika ada
            const sectionPengiriman = document.getElementById("section-pengiriman");
            if (data.pengiriman && sectionPengiriman) {
                sectionPengiriman.style.display = "block";

                const tglInput = document.getElementById("detailTglKirim");
                if (tglInput) {
                    tglInput.value = new Date(data.pengiriman.tanggal_pengiriman)
                        .toLocaleDateString('id-ID', {
                            day: 'numeric',
                            month: 'long',
                            year: 'numeric'
                        });
                }

                let kirimHtml = "";
                (data.pengiriman.items || []).forEach((item, index) => {
                    kirimHtml += `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${item.kategori || '-'}</td>
                            <td>${item.nama_item || '-'}</td>
                            <td>${item.tipe || '-'}</td>
                            <td>${item.merk || '-'}</td>
                            <td>${item.sn || '-'}</td>
                            <td>${item.jumlah || '-'}</td>
                            <td>${item.keterangan || '-'}</td>
                        </tr>
                    `;
                });
                document.getElementById("detailPengirimanItems").innerHTML = kirimHtml;

                const catatanInput = document.getElementById("detailCatatanKirim");
                if (catatanInput) {
                    catatanInput.value = data.pengiriman.catatan || '';
                }
            } else if (sectionPengiriman) {
                sectionPengiriman.style.display = "none";
            }

            window.currentTiket = data.tiket;
        })
        .catch(err => {
            console.error('❌ Gagal muat detail request:', err);
            alert('Gagal memuat detail request.');
        });

    let modal = new bootstrap.Modal(document.getElementById('requestDetailModal'));
    modal.show();
}

    function approveRequest() {
        const tiket = window.currentTiket;
        if (!tiket) return;

        fetch("{{ route('superadmin.approve') }}", {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ tiket })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById("detailStatus").innerText = "Disetujui";
                document.getElementById("detailStatus").className = "badge bg-success";
                alert(data.message);
                location.reload();
            } else {
                alert('Gagal: ' + data.message);
            }
        })
        .catch(err => {
            console.error('Error:', err);
            alert('Terjadi kesalahan teknis.');
        });
    }
    function finalApproveRequest() {
    const tiket = window.currentTiket;
    if (!tiket) return;

    fetch("{{ route('superadmin.final.approve') }}", {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ tiket })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById("detailStatus").innerText = "Disetujui Final";
            document.getElementById("detailStatus").className = "badge bg-success";
            alert(data.message);
            location.reload();
        } else {
            alert('Gagal: ' + data.message);
        }
    })
    .catch(err => {
        console.error('Error:', err);
        alert('Terjadi kesalahan teknis.');
    });
}

    function rejectRequest() {
    const tiket = $('#modalTiket').text(); 
    const catatan = $('#modalCatatan').val(); // kalau ada field catatan di modal

    $.ajax({
        url: "{{ route('superadmin.reject') }}",
        method: "POST",
        data: {
            tiket: tiket,
            catatan: catatan,
            _token: "{{ csrf_token() }}"
        },
        success: function(response) {
            alert(response.message);
            location.reload();
        },
        error: function(xhr) {
            alert(xhr.responseJSON.message);
        }
    });
}

</script>
@endpush