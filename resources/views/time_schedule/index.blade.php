@extends('layouts.app')

@section('title', 'Time Schedule & Kalender Anggota - Sikeren')
@section('header_title', 'Time Schedule Anggota')

@push('styles')
<!-- FullCalendar CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css">
<style>
    .fc .fc-toolbar-title {
        font-size: 1.15rem !important;
        font-weight: 700 !important;
        color: #1e293b !important;
    }
    .fc .fc-toolbar-chunk {
        display: flex !important;
        align-items: center !important;
        gap: 0.375rem !important;
    }
    .fc .fc-button-group {
        display: inline-flex !important;
        gap: 0.375rem !important;
    }
    .fc .fc-button-group > .fc-button {
        margin: 0 !important;
        border-radius: 0.75rem !important;
    }
    .fc .fc-button-primary {
        background-color: #2563eb !important;
        border-color: #2563eb !important;
        border-radius: 0.75rem !important;
        font-size: 0.75rem !important;
        font-weight: 600 !important;
        padding: 0.4rem 0.8rem !important;
        text-transform: capitalize !important;
    }
    .fc .fc-button-primary:hover {
        background-color: #1d4ed8 !important;
        border-color: #1d4ed8 !important;
    }
    .fc .fc-button-primary:disabled {
        background-color: #94a3b8 !important;
        border-color: #94a3b8 !important;
    }
    .fc .fc-daygrid-day-number {
        font-size: 0.75rem !important;
        font-weight: 600 !important;
        color: #475569 !important;
    }
    .fc .fc-event {
        border-radius: 0.5rem !important;
        padding: 2px 4px !important;
        font-size: 0.7rem !important;
        cursor: pointer !important;
        transition: transform 0.15s ease !important;
    }
    .fc .fc-event:hover {
        transform: scale(1.02) !important;
    }
    .fc-theme-standard td, .fc-theme-standard th {
        border-color: #f1f5f9 !important;
    }
    .fc-col-header-cell-cushion {
        font-size: 0.75rem !important;
        font-weight: 700 !important;
        color: #64748b !important;
        text-transform: uppercase !important;
        padding: 8px 0 !important;
    }
</style>
@endpush

@section('content')

<div class="space-y-6 pb-12 max-w-7xl mx-auto">

    {{-- HEADER & CONTROLS --}}
    <div class="bg-white p-6 rounded-2xl border border-gray-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-100">
                    Jadwal Terintegrasi
                </span>
                <span class="text-xs text-gray-400">•</span>
                <span class="text-xs text-gray-500 font-medium">BPS Provinsi Sulawesi Tenggara</span>
            </div>
            <h2 class="text-xl font-bold text-gray-900 mt-1">Time Schedule & Kalender Kerja Anggota</h2>
            <p class="text-xs text-gray-500 mt-0.5">Filter jadwal penugasan per personil atau per tim dengan opsi tampilan Bulanan, Mingguan, dan Harian.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($canInputPimpinan ?? false)
                <button type="button" onclick="openJadwalPimpinanModal()"
                        class="px-3.5 py-2 text-white text-xs font-bold rounded-xl transition inline-flex items-center gap-1.5 shadow-xs cursor-pointer"
                        style="background-color: #7c3aed;">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Tambah Agenda Kepala BPS</span>
                </button>
            @endif
            <a href="{{ url('/dashboard') }}" class="px-3.5 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition inline-flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('kegiatan.daftar') }}" class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition">
                Kelola Kegiatan
            </a>
        </div>
    </div>

    {{-- FILTER BAR: PILIH ORANG, PILIH TIM & JENIS AGENDA --}}
    <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-xs space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            {{-- Filter Orang / Pegawai --}}
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                    Filter Pegawai / Anggota:
                </label>
                <select id="filterPersonSelect" onchange="refreshCalendarEvents()" class="w-full px-3 py-2 text-xs rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 font-medium">
                    <option value="">-- Semua Pegawai (Semua Jadwal) --</option>
                    @foreach($pegawais as $peg)
                        <option value="{{ $peg->nama_lengkap }}" {{ $selectedPerson == $peg->nama_lengkap ? 'selected' : '' }}>
                            {{ $peg->nama_lengkap }} ({{ $peg->niplama ?? $peg->username }})
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Tim / Fungsi --}}
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                    Filter Tim / Fungsi:
                </label>
                <select id="filterTeamSelect" onchange="refreshCalendarEvents()" class="w-full px-3 py-2 text-xs rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 font-medium">
                    <option value="">-- Semua Tim / Fungsi --</option>
                    @foreach($masterGroups as $mg)
                        <option value="{{ $mg->grup }}" {{ $selectedTeam == $mg->grup ? 'selected' : '' }}>
                            {{ $mg->grup }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Jenis Agenda --}}
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                    Filter Jenis Agenda:
                </label>
                <select id="filterJenisSelect" onchange="refreshCalendarEvents()" class="w-full px-3 py-2 text-xs rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 font-medium">
                    <option value="">-- Semua Jenis Agenda --</option>
                    @if(($isSuperAdmin ?? false) || ($canInputPimpinan ?? false))
                        <option value="pimpinan">Khusus Agenda Kepala BPS</option>
                    @endif
                    <option value="rapat">Rapat</option>
                    <option value="kegiatan">Kegiatan</option>
                    <option value="sub">Sub Kegiatan</option>
                </select>
            </div>
        </div>

        {{-- Legend Info --}}
        <div class="flex items-center gap-3.5 text-xs flex-wrap pt-2 border-t border-gray-100">
            <div class="flex items-center gap-1.5">
                <span class="w-3 h-3 rounded-full bg-indigo-600 inline-block"></span>
                <span class="text-gray-600 font-medium">Rapat</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-3 h-3 rounded-full bg-sky-600 inline-block"></span>
                <span class="text-gray-600 font-medium">Kegiatan</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-3 h-3 rounded-full bg-amber-500 inline-block"></span>
                <span class="text-gray-600 font-medium">Sub Kegiatan</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-3 h-3 rounded-full bg-emerald-500 inline-block"></span>
                <span class="text-gray-600 font-medium">Selesai</span>
            </div>
            @if(($isSuperAdmin ?? false) || ($canInputPimpinan ?? false))
                <div class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full inline-block" style="background-color: #7c3aed;"></span>
                    <span class="font-bold" style="color: #6d28d9;">Agenda Kepala BPS</span>
                </div>
            @endif
        </div>
    </div>

    {{-- CALENDAR CONTAINER --}}
    <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm">
        <div id="fullCalendarContainer" class="min-h-[650px]"></div>
    </div>

</div>

@endsection

@push('scripts')
<!-- FullCalendar JS -->
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/id.js"></script>
<script>
var calendarInstance = null;

function getEventSourceUrl() {
    var person = document.getElementById('filterPersonSelect').value;
    var team = document.getElementById('filterTeamSelect').value;
    var jenisEl = document.getElementById('filterJenisSelect');
    var jenis = jenisEl ? jenisEl.value : '';
    var url = '{{ route("time-schedule.events") }}?person=' + encodeURIComponent(person) + '&team=' + encodeURIComponent(team) + '&jenis=' + encodeURIComponent(jenis);
    return url;
}

function refreshCalendarEvents() {
    if (calendarInstance) {
        calendarInstance.refetchEvents();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('fullCalendarContainer');

    calendarInstance = new FullCalendar.Calendar(calendarEl, {
        locale: 'id',
        initialView: 'dayGridMonth',
        dayMaxEvents: 4,
        moreLinkText: function(n) { return '+' + n + ' lainnya'; },
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
        },
        buttonText: {
            today: 'Hari Ini',
            month: 'Bulanan',
            week: 'Mingguan',
            day: 'Harian',
            list: 'Daftar Agenda'
        },
        events: function(fetchInfo, successCallback, failureCallback) {
            fetch(getEventSourceUrl())
                .then(response => response.json())
                .then(data => successCallback(data))
                .catch(error => failureCallback(error));
        },
        eventClick: function(info) {
            info.jsEvent.preventDefault();
            var props = info.event.extendedProps || {};
            var isPimpinan = !!props.is_jadwal_pimpinan;
            var canEditPimpinan = @json((bool)($canInputPimpinan ?? false));
            var creatorLabel = isPimpinan ? 'Diisi Oleh' : 'Dibuat Oleh';
            var html = '<div class="text-left text-xs space-y-2 bg-slate-50 border border-slate-200 rounded-xl p-3.5">'
                + '<p><strong>Jenis:</strong> ' + (props.type || '-') + '</p>'
                + '<p><strong>Tanggal:</strong> ' + (props.tanggal_label || '-') + ' (' + (props.jam || '-') + ')</p>'
                + '<p><strong>Tempat / Ruangan:</strong> ' + (props.tempat || '-') + '</p>'
                + '<p><strong>Tim / Fungsi:</strong> ' + (props.tim || '-') + '</p>'
                + '<p><strong>Penanggung Jawab:</strong> ' + (props.pj || '-') + '</p>'
                + '<p class="pt-1 border-t border-slate-200 font-bold" style="color:#1e40af;"><strong>' + creatorLabel + ':</strong> ' + (props.dibuat_oleh || '-') + '</p>'
                + '<p><strong>Status:</strong> ' + (props.status || '-') + '</p>'
                + '</div>';
            if (window.Swal) {
                if (isPimpinan && canEditPimpinan && props.task_id) {
                    Swal.fire({
                        title: props.raw_title || info.event.title,
                        html: html,
                        showDenyButton: true,
                        showCancelButton: true,
                        confirmButtonText: 'Edit Agenda',
                        denyButtonText: 'Hapus Agenda',
                        cancelButtonText: 'Tutup',
                        confirmButtonColor: '#7c3aed',
                        denyButtonColor: '#dc2626'
                    }).then(function(r) {
                        if (r.isConfirmed) {
                            openJadwalPimpinanModal(props);
                        } else if (r.isDenied) {
                            deleteJadwalPimpinan(props.task_id, props.raw_title || info.event.title);
                        }
                    });
                } else {
                    Swal.fire({
                        title: props.raw_title || info.event.title,
                        html: html,
                        showCancelButton: !!info.event.url,
                        confirmButtonText: info.event.url ? 'Buka Detail' : 'Tutup',
                        cancelButtonText: 'Tutup',
                        confirmButtonColor: isPimpinan ? '#7c3aed' : '#2563eb'
                    }).then(function(r) {
                        if (r.isConfirmed && info.event.url) {
                            window.location.href = info.event.url;
                        }
                    });
                }
            } else if (info.event.url) {
                window.location.href = info.event.url;
            }
        },
        eventMouseEnter: function(info) {
            var props = info.event.extendedProps;
            var creatorLbl = props.is_jadwal_pimpinan ? 'Diisi Oleh' : 'Dibuat Oleh';
            var tooltipText = info.event.title
                + '\nTempat: ' + (props.tempat || '-')
                + '\nPJ: ' + (props.pj || '-')
                + '\n' + creatorLbl + ': ' + (props.dibuat_oleh || '-')
                + '\nTim: ' + (props.tim || '-')
                + '\nStatus: ' + (props.status || '-');
            info.el.setAttribute('title', tooltipText);
        }
    });

    calendarInstance.render();
});

async function openJadwalPimpinanModal(existing = null) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const today = new Date().toISOString().slice(0, 10);
    const defaultPengisi = @json($defaultPengisi ?? 'Sekretaris Pimpinan');
    const isEdit = !!(existing && existing.task_id);
    const esc = (s) => String(s || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');

    const res = await Swal.fire({
        title: isEdit ? 'Edit Agenda Kepala BPS' : 'Tambah Agenda Kepala BPS',
        width: 520,
        html: '<div class="text-left text-xs space-y-2.5">'
            + '<p class="text-[11px] bg-purple-50 border border-purple-200 text-purple-800 rounded-lg px-3 py-2 font-medium">'
            + 'Agenda Kepala BPS dikelola oleh <strong>Sekretaris Pimpinan (Masdiana)</strong>, Kepala BPS, &amp; Super Admin dan otomatis mengirim notifikasi ke Kepala BPS.</p>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Agenda / Kegiatan Kepala BPS *</label>'
            + '<input id="jpAgenda" type="text" value="' + esc(isEdit ? existing.raw_title : '') + '" class="w-full px-3 py-2 rounded-xl border border-slate-200" placeholder="Contoh: Rapat Koordinasi Gubernur / Kunjungan Kerja"></div>'
            + '<div class="grid grid-cols-2 gap-2">'
            + '<div><label class="block font-bold text-slate-700 mb-1">Tanggal Mulai *</label>'
            + '<input id="jpStartDate" type="date" value="' + esc(isEdit ? existing.start_date : today) + '" onchange="var e=document.getElementById(\'jpEndDate\'); if(!e.value||e.value<this.value)e.value=this.value;" class="w-full px-3 py-2 rounded-xl border border-slate-200"></div>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Tanggal Selesai</label>'
            + '<input id="jpEndDate" type="date" value="' + esc(isEdit ? existing.date_akhir : today) + '" class="w-full px-3 py-2 rounded-xl border border-slate-200"></div></div>'
            + '<div class="grid grid-cols-2 gap-2">'
            + '<div><label class="block font-bold text-slate-700 mb-1">Jam Mulai (WITA)</label>'
            + '<input id="jpStartJam" type="time" value="' + esc(isEdit ? existing.start_jam : '08:00') + '" class="w-full px-3 py-2 rounded-xl border border-slate-200"></div>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Jam Selesai (WITA)</label>'
            + '<input id="jpEndJam" type="time" value="' + esc(isEdit ? existing.end_jam : '12:00') + '" class="w-full px-3 py-2 rounded-xl border border-slate-200"></div></div>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Tempat / Lokasi</label>'
            + '<input id="jpTempat" type="text" value="' + esc(isEdit ? existing.tempat : '') + '" class="w-full px-3 py-2 rounded-xl border border-slate-200" placeholder="Contoh: Ruang Kepala BPS / Kantor Gubernur"></div>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Diisi Oleh (Nama / Jabatan Pengisi)</label>'
            + '<input id="jpPengisi" type="text" value="' + esc(isEdit ? (existing.dibuat_oleh || defaultPengisi) : defaultPengisi) + '" class="w-full px-3 py-2 rounded-xl border border-slate-200" placeholder="Misal: Sekretaris Pimpinan — Masdiana"></div>'
            + '</div>',
        showCancelButton: true,
        confirmButtonText: isEdit ? 'Simpan Perubahan' : 'Simpan Agenda Kepala BPS',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#7c3aed',
        preConfirm: () => {
            const agenda = document.getElementById('jpAgenda')?.value?.trim() || '';
            const startDate = document.getElementById('jpStartDate')?.value || '';
            if (!agenda || !startDate) {
                Swal.showValidationMessage('Agenda dan Tanggal Mulai wajib diisi.');
                return false;
            }
            return {
                agenda: agenda,
                start_date: startDate,
                date_akhir: document.getElementById('jpEndDate')?.value || startDate,
                start_jam: document.getElementById('jpStartJam')?.value || '08:00',
                end_jam: document.getElementById('jpEndJam')?.value || '12:00',
                tempat: document.getElementById('jpTempat')?.value?.trim() || 'Ruang Pimpinan',
                diisi_oleh: document.getElementById('jpPengisi')?.value?.trim() || defaultPengisi
            };
        }
    });

    if (!res.isConfirmed) return;
    Swal.fire({ title: isEdit ? 'Memperbarui Agenda Kepala BPS...' : 'Menyimpan Agenda Kepala BPS...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    try {
        const endpoint = isEdit
            ? ('/time-schedule/jadwal-pimpinan/' + existing.task_id)
            : '{{ route("time-schedule.pimpinan.store", [], false) }}';
        const r = await fetch(endpoint, {
            method: isEdit ? 'PUT' : 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify(res.value)
        });
        const data = await r.json();
        if (r.ok && data.success) {
            await Swal.fire({ icon: 'success', title: 'Tersimpan!', text: data.message, confirmButtonColor: '#7c3aed' });
            refreshCalendarEvents();
        } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: data.message || 'Gagal menyimpan agenda Kepala BPS.' });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Kesalahan', text: 'Gagal menghubungi server.' });
    }
}

async function deleteJadwalPimpinan(taskId, title) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const ok = await Swal.fire({
        icon: 'warning',
        title: 'Hapus Agenda Kepala BPS?',
        text: 'Agenda "' + title + '" akan dihapus dari Time Schedule Pimpinan.',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc2626'
    });
    if (!ok.isConfirmed) return;
    try {
        const r = await fetch('/time-schedule/jadwal-pimpinan/' + taskId, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        });
        const data = await r.json();
        if (r.ok && data.success) {
            await Swal.fire({ icon: 'success', title: 'Terhapus!', text: data.message, confirmButtonColor: '#7c3aed' });
            refreshCalendarEvents();
        } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: data.message || 'Gagal menghapus agenda.' });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Kesalahan', text: 'Gagal menghubungi server.' });
    }
}
</script>
@endpush