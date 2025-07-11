@extends('layouts.app')

{{-- Set the page title --}}
@section('content_header_title', 'Manajemen Jemaat')
{{-- Define the header action --}}
@section('header_action')
    <div class="col-sm-6">
        <a href="{{ route('admin.sermons.create') }}" class="btn btn-primary float-right">
            <i class="fas fa-plus"></i> Tambah Ibadah
        </a>
    </div>
@endsection

{{-- Main content body --}}
@section('content_body')
    {{-- Flash Messages --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-2"></i>
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            {{ session('warning') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-times-circle mr-2"></i>
            {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Daftar Ibadah</h3>
                    <div class="card-tools">
                        <form method="GET" class="form-inline">
                            <div class="input-group input-group-sm" style="width: 250px;">
                                <input type="text" name="search" class="form-control" placeholder="Cari judul ibadah..."
                                    value="{{ request('search') }}">
                                <div class="input-group-append">
                                    <button type="submit" class="btn btn-default">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    @if ($sermons->isEmpty())
                        <div class="empty-state text-center py-5">
                            <div class="mb-4">
                                <i class="fas fa-users fa-4x text-muted"></i>
                            </div>
                            <h4 class="text-muted mb-3">Belum Ada Data Ibadah</h4>
                            <p class="text-muted mb-4">Mulai tambahkan jadwal ibadah
                            </p>
                            <a href="{{ route('admin.sermons.create') }}" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Tambah Ibadah Baru
                            </a>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Judul</th>
                                        <th>Tanggal</th>
                                        <th width="150">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($sermons as $sermon)
                                        <tr>
                                            <td>
                                                <strong>{{ $sermon->title }}</strong>
                                            </td>
                                            <td>
                                                @if ($sermon->date)
                                                    <span class="text-success">
                                                        <i class="fas fa-calendar-check me-1"></i>
                                                        {{ $sermon->date->format('d M Y') }}
                                                    </span>
                                                @else
                                                    <span class="text-warning">
                                                        <i class="fas fa-calendar-times me-1"></i>
                                                        Tanggal belum ditentukan
                                                    </span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('admin.sermons.show', $sermon) }}"
                                                        class="btn btn-info btn-sm" title="Lihat Detail">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="{{ route('admin.sermons.edit', $sermon) }}"
                                                        class="btn btn-warning btn-sm" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button class="btn btn-danger btn-sm" title="Hapus"
                                                        onclick="confirmDelete('{{ $sermon->id }}', '{{ $sermon->name }}')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>

                                                <!-- Hidden form for deletion -->
                                                <form id="delete-form-{{ $sermon->id }}"
                                                    action="{{ route('admin.sermons.destroy', $sermon) }}" method="POST"
                                                    style="display: none;">
                                                    @csrf
                                                    @method('DELETE')
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-center mt-4">
                            {{ $sermons->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <!-- Custom Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteModalLabel">
                        <i class="fas fa-exclamation-triangle me-2"></i>Konfirmasi Hapus
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <i class="fas fa-user-times fa-3x text-danger mb-3"></i>
                        <h6>Apakah Anda yakin ingin menghapus jadwal ibadah ini?</h6>
                        <p class="text-muted mb-0">
                            <strong id="sermonName"></strong>
                        </p>
                        <small class="text-danger">Tindakan ini tidak dapat dibatalkan!</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Batal
                    </button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
                        <i class="fas fa-trash me-1"></i>Ya, Hapus
                    </button>
                </div>
            </div>
        </div>
    </div>
@stop

{{-- Add custom styles --}}
@section('css')
    <style>
        .empty-state {
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            margin: 20px 0;
            padding: 40px 20px;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.03);
        }

        .btn-group .btn {
            margin-right: 2px;
        }

        .btn-group .btn:last-child {
            margin-right: 0;
        }

        .badge {
            font-size: 0.75em;
        }

        .modal-content {
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .modal-header.bg-danger {
            border-bottom: none;
        }

        .modal-footer {
            border-top: 1px solid #dee2e6;
            background-color: #f8f9fa;
        }

        @media (max-width: 768px) {
            .btn-group {
                flex-direction: column;
            }

            .btn-group .btn {
                margin-bottom: 2px;
                margin-right: 0;
            }

            .table-responsive {
                font-size: 0.875rem;
            }
        }
    </style>
@endsection

{{-- Add custom JavaScript --}}
@section('js')
    <script>
        let sermonIdToDelete = null;

        function confirmDelete(sermonId, sermonName) {
            sermonIdToDelete = sermonId;
            document.getElementById('sermonName').textContent = sermonName;

            // Show modal using Bootstrap 5
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
            deleteModal.show();
        }

        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (sermonIdToDelete) {
                // Submit the hidden form
                document.getElementById('delete-form-' + sermonIdToDelete).submit();
            }
        });

        // Reset sermon ID when modal is closed
        document.getElementById('deleteModal').addEventListener('hidden.bs.modal', function() {
            sermonIdToDelete = null;
        });
    </script>
@endsection
