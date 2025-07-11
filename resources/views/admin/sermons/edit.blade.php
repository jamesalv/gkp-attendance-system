@extends('layouts.app')
{{-- Set the page title --}}
@section('content_header_title', 'Edit Khotbah')

{{-- Define the header action --}}
@section('header_action')
    <div class="col-sm-6">
        <a href="{{ route('admin.sermons.index') }}" class="btn btn-secondary float-right">
            <i class="fas fa-arrow-left"></i> Kembali ke Daftar
        </a>
    </div>
@endsection

{{-- Main content body --}}
@section('content_body')
    <section class="content">
        <div class="container-fluid">
            <form action="{{ route('admin.sermons.update', $sermon) }}" method="POST" id="sermonForm">
                @csrf
                @method('PUT')

                {{-- Alert for validation errors --}}
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                        <h5><i class="icon fas fa-ban"></i> Terjadi Kesalahan!</h5>
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row">
                    {{-- Left Column --}}
                    <div class="col-md-6">
                        {{-- Name Field --}}
                        <div class="form-group">
                            <label for="name" class="required">Judul</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">
                                        <i class="fas fa-bible"></i>
                                    </span>
                                </div>
                                <input type="text" class="form-control @error('title') is-invalid @enderror"
                                    id="title" name="title" value="{{ $sermon->title }}"
                                    placeholder="Masukkan judul khotbah" required
                                    >
                                @error('title')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Right Column --}}
                    <div class="col-md-6">
                        {{-- Birth Date Field --}}
                        <div class="form-group">
                            <label for="date">Tanggal</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">
                                        <i class="fas fa-calendar-alt"></i>
                                    </span>
                                </div>
                                <input type="date" class="form-control @error('date') is-invalid @enderror"
                                    id="date" name="date" value="{{ $sermon->date }}"
                                    max="{{ date('Y-m-d') }}" required>
                                @error('date')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="row">
                    <div class="col-md-6">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-save mr-2"></i>Update Khotbah
                        </button>
                    </div>
                    <div class="col-md-6">
                        <a href="{{ route('admin.sermons.index') }}" class="btn btn-secondary btn-block">
                            <i class="fas fa-times mr-2"></i>Batal
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </section>
@stop

{{-- Add custom styles --}}
@section('css')
    <style>
        .required::after {
            content: " *";
            color: red;
        }

        .input-group-text {
            background-color: #f8f9fa;
            border-right: none;
        }

        .form-control {
            border-left: none;
        }

        .form-control:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        .alert-info {
            background-color: #e3f2fd;
            border-color: #90caf9;
            color: #1976d2;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            transition: all 0.3s ease;
        }

        .form-group label {
            font-weight: 600;
            color: #495057;
        }

        #charCount {
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .col-md-6 .btn-block {
                margin-bottom: 10px;
            }
        }
    </style>
@endsection

{{-- Add custom JavaScript --}}
@section('js')
    <script>
        $(document).ready(function() {
            // Character counter for description
            $('#description').on('input', function() {
                var length = $(this).val().length;
                $('#charCount').text(length);

                // Change color based on character count
                if (length > 450) {
                    $('#charCount').removeClass('text-muted text-warning').addClass('text-danger');
                } else if (length > 400) {
                    $('#charCount').removeClass('text-muted text-danger').addClass('text-warning');
                } else {
                    $('#charCount').removeClass('text-warning text-danger').addClass('text-muted');
                }
            });

            // Phone number formatting
            $('#phone').on('input', function() {
                var value = $(this).val().replace(/\D/g, ''); // Remove non-digits

                // Add formatting for Indonesian phone numbers
                if (value.startsWith('62')) {
                    $(this).val('+' + value);
                } else if (value.startsWith('08')) {
                    $(this).val(value);
                }
            });

            // Form validation enhancement
            $('#sermonForm').on('submit', function(e) {
                var isValid = true;
                var firstError = null;

                // Check required fields
                $('input[required], select[required]').each(function() {
                    if (!$(this).val().trim()) {
                        $(this).addClass('is-invalid');
                        if (!firstError) {
                            firstError = $(this);
                        }
                        isValid = false;
                    } else {
                        $(this).removeClass('is-invalid');
                    }
                });

                // Phone validation
                var phone = $('#phone').val();
                if (phone && !phone.match(/^(\+62|62|0)8[1-9][0-9]{6,10}$/)) {
                    $('#phone').addClass('is-invalid');
                    if (!firstError) {
                        firstError = $('#phone');
                    }
                    isValid = false;
                }

                if (!isValid) {
                    e.preventDefault();
                    if (firstError) {
                        firstError.focus();
                        $('html, body').animate({
                            scrollTop: firstError.offset().top - 100
                        }, 500);
                    }
                }
            });

            // Real-time validation
            $('input, select, textarea').on('blur', function() {
                if ($(this).attr('required') && !$(this).val().trim()) {
                    $(this).addClass('is-invalid');
                } else {
                    $(this).removeClass('is-invalid');
                }
            });

            // Auto-focus first field
            $('#name').focus();
        });
    </script>
@endsection
