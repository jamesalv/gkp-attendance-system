@extends('layouts.app')

{{-- Set the page title --}}
@section('content_header_title', 'Absensi Ibadah')

{{-- Main content body --}}
@section('content_body')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><strong>Ibadah:</strong> {{ $sermon->title }} ({{ $sermon->date->format('d F Y') }})</h3>
        </div>
        <div class="card-body">
            <div class="row">
                {{-- Column 1: QR Input Field --}}
                <div class="col-md-6">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Pindai Kode QR Absensi</h3>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label for="qr-input">Pindai Kode di Sini:</label>
                                <input type="text" id="qr-input" class="form-control form-control-lg" placeholder="Menunggu pemindaian..." autofocus>
                                <small class="form-text text-muted">Kursor harus berada di kotak ini. Pemindai akan mengetik ID dan menekan Enter.</small>
                            </div>
                            <div id="scan-feedback" style="margin-top: 1rem; font-size: 1.2rem; font-weight: bold;"></div>
                        </div>
                    </div>
                </div>

                {{-- Column 2: Attendance List --}}
                <div class="col-md-6">
                    <div class="card card-info card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Log Kehadiran (<span id="attendance-count">{{ $sermon->attendanceRecords->count() }}</span>)</h3>
                        </div>
                        <div class="card-body table-responsive p-0" style="max-height: 400px; overflow-y: auto;">
                            <table class="table table-head-fixed table-hover" id="attendance-table">
                                <thead>
                                    <tr>
                                        <th>Nama Jemaat</th>
                                        <th>Waktu Check-in</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($sermon->attendanceRecords->sortByDesc('checkin_time') as $record)
                                        <tr>
                                            <td>{{ $record->member->name ?? 'Jemaat Tidak Dikenal' }}</td>
                                            <td>{{ $record->checkin_time->format('H:i:s') }}</td>
                                        </tr>
                                    @empty
                                        <tr id="no-attendees-row">
                                            <td colspan="2" class="text-center">Belum ada yang check-in.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Welcome Modal -->
    <div class="modal fade" id="welcomeModal" tabindex="-1" aria-labelledby="welcomeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content text-center">
                <div class="modal-body" style="padding: 3rem;">
                    <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                    <h3 id="welcomeModalLabel" class="mb-2">Berhasil!</h3>
                    <p id="welcomeMessage" style="font-size: 1.5rem;"></p>
                </div>
            </div>
        </div>
    </div>
@stop

{{-- Add custom JavaScript --}}
@section('js')
    <script>
        // --- State and Configuration ---
        let isProcessing = false;
        const cooldownTime = 2500; // Cooldown period in milliseconds

        // --- Get references to our HTML elements ---
        const qrInput = document.getElementById('qr-input');
        const feedbackEl = document.getElementById('scan-feedback');
        const welcomeModalElement = document.getElementById('welcomeModal');
        const welcomeModal = new bootstrap.Modal(welcomeModalElement);
        const welcomeMessageEl = document.getElementById('welcomeMessage');
        const welcomeModalLabel = document.getElementById('welcomeModalLabel');


        // --- Main Event Listener ---
        qrInput.addEventListener('keydown', function(event) {
            if (event.key === 'Enter' || event.keyCode === 13) {
                event.preventDefault();
                const memberId = qrInput.value.trim();
                if (!memberId || isProcessing) {
                    return;
                }
                isProcessing = true;
                feedbackEl.textContent = 'Memproses...';
                feedbackEl.style.color = 'orange';
                submitAttendance(memberId);
                qrInput.value = '';
            }
        });

        function submitAttendance(memberId) {
            const sermonId = "{{ $sermon->id }}";

            fetch("{{ route('admin.attendance.store') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ member_id: memberId, sermon_id: sermonId })
            })
            .then(response => {
                if (!response.ok) {
                    // Handle non-2xx responses by parsing them as JSON
                    return response.json().then(errorData => Promise.reject(errorData));
                }
                return response.json();
            })
            .then(data => {
                // This block only runs for successful (2xx) responses
                addAttendeeToTable(data.data);
                showWelcomeModal(`Selamat Beribadah, ${data.data.member_name}!`, 'success');
            })
            .catch(errorData => {
                // This block catches fetch errors and non-2xx responses
                console.error('Error:', errorData);
                if (errorData && errorData.message) {
                    // Check if the error is "Member has already checked in."
                    if (errorData.message.includes('already checked in')) {
                        // We need the member's name for the modal
                        const memberName = errorData.data ? errorData.data.member_name : 'Jemaat';
                        showWelcomeModal(`${memberName} sudah check-in sebelumnya.`, 'warning');
                    } else {
                        showFeedback(`❌ ${errorData.message}`, 'error');
                    }
                } else {
                    showFeedback('❌ Terjadi kesalahan tak terduga.', 'error');
                }
            })
            .finally(() => {
                setTimeout(() => {
                    isProcessing = false;
                    feedbackEl.textContent = ''; // Clear the processing/error message
                    qrInput.focus();
                }, cooldownTime);
            });
        }

        function showWelcomeModal(message, type = 'success') {
            const icon = welcomeModalElement.querySelector('i');
            welcomeMessageEl.textContent = message;

            // Change modal style based on type
            if (type === 'success') {
                welcomeModalLabel.textContent = 'Berhasil!';
                icon.className = 'fas fa-check-circle fa-4x text-success mb-3';
            } else if (type === 'warning') {
                welcomeModalLabel.textContent = 'Informasi';
                icon.className = 'fas fa-info-circle fa-4x text-warning mb-3';
            }

            welcomeModal.show();

            // Automatically hide the modal after the cooldown time
            setTimeout(() => {
                welcomeModal.hide();
            }, cooldownTime - 500); // Hide slightly before cooldown ends
        }

        function showFeedback(message, type = 'error') {
            feedbackEl.textContent = message;
            feedbackEl.style.color = type === 'error' ? 'red' : 'orange';
        }

        function addAttendeeToTable(attendee) {
            const tableBody = document.querySelector("#attendance-table tbody");
            const noAttendeesRow = document.getElementById('no-attendees-row');
            const attendanceCountEl = document.getElementById('attendance-count');

            if (noAttendeesRow) {
                noAttendeesRow.remove();
            }

            const newRow = tableBody.insertRow(0);
            newRow.innerHTML = `
                <td>${attendee.member_name}</td>
                <td>${attendee.checkin_time}</td>
            `;
            attendanceCountEl.textContent = parseInt(attendanceCountEl.textContent) + 1;
        }
    </script>
@endsection
