@push('scripts')

<!-- FullCalendar JS -->

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/id.js"></script>

<script>

function openCalendarModal(event) {

    var props = event.extendedProps || {};

    var isRapat = props.jenis === 'Rapat';
    var isBooking = !!props.is_booking || props.jenis === 'Booking Ruangan';

    // Header styling based on jenis
    var headerBg = document.getElementById('modalHeaderBg');
    if (isBooking) {
        headerBg.className = 'px-6 py-4 flex items-center justify-between text-white';
        headerBg.style.background = 'linear-gradient(90deg, #0d9488 0%, #059669 100%)';
    } else if (isRapat) {
        headerBg.style.background = '';
        headerBg.className = 'bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-4 flex items-center justify-between text-white';
    } else {
        headerBg.style.background = '';
        headerBg.className = 'bg-gradient-to-r from-blue-600 to-sky-600 px-6 py-4 flex items-center justify-between text-white';
    }



    document.getElementById('modalEventBadge').textContent = props.jenis || (isRapat ? 'Rapat' : 'Kegiatan');

    document.getElementById('modalEventTitle').textContent = props.raw_title || event.title;

    document.getElementById('modalEventAgenda').textContent = props.agenda || props.raw_title || event.title;

    

    var dateStr = props.start_formatted || '-';

    if (props.end_formatted && props.end_formatted !== props.start_formatted && props.end_formatted !== '-') {

        dateStr += ' s.d. ' + props.end_formatted;

    }

    document.getElementById('modalEventDate').textContent = dateStr;

    document.getElementById('modalEventTime').textContent = props.jam || '-';

    document.getElementById('modalEventPlace').textContent = props.tempat || '-';

    document.getElementById('modalEventPj').textContent = props.pj || '-';

    document.getElementById('modalEventTim').textContent = props.tim || '-';

    var assignerEl = document.getElementById('modalEventAssigner');
    if (assignerEl) assignerEl.textContent = props.ditunjuk_oleh || props.pj || '-';

    var creatorEl = document.getElementById('modalEventCreator');
    if (creatorEl) creatorEl.textContent = props.dibuat_oleh || props.pj || '-';

    document.getElementById('modalEventStatus').textContent = props.status || 'Terjadwal';

    

    var linkBtn = document.getElementById('modalEventLink');

    if (event.url) {

        linkBtn.href = event.url;

        linkBtn.style.display = 'inline-flex';

    } else {

        linkBtn.style.display = 'none';

    }



    var modal = document.getElementById('calendarEventModal');

    modal.classList.remove('hidden');

}



function closeCalendarModal() {

    var modal = document.getElementById('calendarEventModal');

    if (modal) modal.classList.add('hidden');

}



document.addEventListener('keydown', function(e) {

    if (e.key === 'Escape') closeCalendarModal();

});



window.calendarRawEvents = {!! json_encode($calendarEvents) !!};

window.currentCalendarFilter = 'spesifik';



document.addEventListener("DOMContentLoaded", function() {

    var calendarEl = document.getElementById('dashboardCalendar');

    if (!calendarEl) return;



    var calendar = new FullCalendar.Calendar(calendarEl, {

        locale: 'id',

        initialView: 'dayGridMonth',

        headerToolbar: {

            left: 'prev,next today',

            center: 'title',

            right: 'dayGridMonth,timeGridWeek,listMonth'

        },

        buttonText: {

            today: 'Hari Ini',

            month: 'Bulan',

            week: 'Minggu',

            list: 'Daftar'

        },

        dayMaxEvents: 2,

        dayMaxEventRows: 2,

        moreLinkClick: 'popover',

        moreLinkText: function(num) {

            return '+' + num + ' lainnya';

        },

        height: 680,

        aspectRatio: 1.6,

        events: function(fetchInfo, successCallback, failureCallback) {

            var all = window.calendarRawEvents || [];

            var filter = window.currentCalendarFilter || 'spesifik';

            // Tentukan bulan aktif yang sedang ditampilkan (midpoint fetchInfo selalu berada di tengah bulan aktif)
            var midDate = new Date((fetchInfo.start.getTime() + fetchInfo.end.getTime()) / 2);
            var activeYm = midDate.getFullYear() + '-' + String(midDate.getMonth() + 1).padStart(2, '0');

            var filtered = all.filter(function(ev) {

                var props = ev.extendedProps || {};
                var evStartYm = props.start_ym || (typeof ev.start === 'string' ? ev.start.slice(0, 7) : '');

                if (filter === 'kepala_bps') {

                    // Tampilkan hanya agenda Kepala BPS (Rapat & Kegiatan) yang dimulai di bulan aktif (tidak mengambil kegiatan lintas/bulan kemarin)
                    return !!props.is_kepala_bps && !props.is_tahunan && evStartYm === activeYm;

                } else if (filter === 'rapat') {

                    return props.jenis === 'Rapat' && evStartYm === activeYm;

                } else if (filter === 'booking') {

                    return (!!props.is_booking || props.jenis === 'Booking Ruangan') && evStartYm === activeYm;

                } else if (filter === 'spesifik') {

                    // Hanya tampilkan agenda yang benar-benar dimulai pada bulan ini (jangan masukkan kegiatan dari bulan kemarin / proyek tahunan)
                    return !props.is_tahunan && evStartYm === activeYm;

                } else {

                    // Tab "Termasuk Proyek 2026": tampilkan semua termasuk proyek lintas bulan / tahunan
                    return true;

                }

            });

            successCallback(filtered);

        },

        eventClick: function(info) {

            info.jsEvent.preventDefault();

            openCalendarModal(info.event);

        },

        eventMouseEnter: function(info) {

            var props = info.event.extendedProps;

            var tip = info.event.title + '\nPJ: ' + (props.pj || '-') + '\nDibuat Oleh: ' + (props.dibuat_oleh || props.pj || '-') + '\nTim: ' + (props.tim || '-') + '\nTempat: ' + (props.tempat || '-') + '\nStatus: ' + (props.status || '-');

            info.el.setAttribute('title', tip);

        }

    });



    window.calendar = calendar;

    calendar.render();



    window.setCalendarFilter = function(filter) {

        window.currentCalendarFilter = filter;

        if (window.calendar) {

            window.calendar.refetchEvents();

        }

    };



    setTimeout(function() {

        calendar.updateSize();

    }, 150);



    window.addEventListener('resize', function() {

        calendar.updateSize();

    });

});

// =========================================================================
// INTERAKSI PETUGAS HARI INI: PST BERHALANGAN, ABSEN & EVALUASI SATPAM, CS
// =========================================================================
window.__csPoolList = @json($csPoolList ?? []);
window.__satpamOfficialList = @json(\App\Support\PstRotationHelper::OFFICIAL_SATPAM);

window.laporBerhalanganPst = async function(jadwalId, namaPetugas) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const res = await Swal.fire({
        title: 'Lapor Berhalangan & Cari Pengganti',
        html: '<p class="text-xs text-slate-600 mb-3">Notifikasi permintaan pengganti akan otomatis dikirim ke seluruh rekan se-kategori (<strong>Frontliner &rarr; Frontliner</strong> atau <strong>Petugas PST &rarr; Petugas PST</strong>). Siapa cepat dia yang menggantikan.</p>'
            + '<input id="swalAlasanPst" class="swal2-input !text-xs !m-0 !w-full" placeholder="Alasan berhalangan (misal: Dinas luar / Izin / Sakit)">',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Kirim Notifikasi Pengganti',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#64748b',
        preConfirm: () => document.getElementById('swalAlasanPst')?.value?.trim() || 'Berhalangan hadir'
    });
    if (!res.isConfirmed) return;

    Swal.fire({ title: 'Mengirim Notifikasi...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    try {
        const r = await fetch('/api/simpati/jadwal/' + jadwalId + '/lapor-berhalangan', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({ alasan: res.value })
        });
        const data = await r.json();
        if (r.ok && data.success) {
            await Swal.fire({ icon: 'success', title: 'Notifikasi Terkirim!', text: data.message, confirmButtonColor: '#059669' });
            window.location.reload();
        } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: data.message || 'Gagal melaporkan berhalangan.' });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Kesalahan', text: 'Gagal menghubungi server.' });
    }
};

window.absenSatpam = async function(jadwalId, tipe, namaSatpam) {
    if (!@json((bool)($canAbsenSatpam ?? false))) {
        Swal.fire({ icon: 'warning', title: 'Akses Dibatasi', text: 'Hanya Super Admin, Admin Satpam, atau Admin CS yang dapat melakukan absensi Satpam.' });
        return;
    }
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const label = tipe === 'masuk' ? 'Absen Masuk Shift' : 'Absen Pulang Shift';
    const res = await Swal.fire({
        title: label + ' — ' + namaSatpam,
        html: '<p class="text-xs text-slate-600 mb-2">Waktu absen akan tercatat otomatis (WITA) untuk memastikan kehadiran shift 12 jam.</p>'
            + '<input id="swalCatatanSatpam" class="swal2-input !text-xs !m-0 !w-full" placeholder="Catatan opsional (misal: Pos jaga aman / serah terima shift)">',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Catat ' + label,
        cancelButtonText: 'Batal',
        confirmButtonColor: tipe === 'masuk' ? '#059669' : '#2563eb',
        preConfirm: () => document.getElementById('swalCatatanSatpam')?.value?.trim() || ''
    });
    if (!res.isConfirmed) return;

    Swal.fire({ title: 'Menyimpan Absensi...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    try {
        const r = await fetch('{{ route("simpati.satpam.absen", [], false) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({ jadwal_id: jadwalId, tipe: tipe, catatan: res.value })
        });
        const data = await r.json();
        if (r.ok && data.success) {
            await Swal.fire({ icon: 'success', title: 'Absensi Tercatat!', text: data.message, confirmButtonColor: '#059669' });
            window.location.reload();
        } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: data.message || 'Gagal mencatat absensi.' });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Kesalahan', text: 'Gagal menghubungi server.' });
    }
};

window.openSatpamEvaluasiModal = async function() {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    let historyHtml = '<p class="text-[11px] text-slate-400 italic">Memuat riwayat evaluasi...</p>';
    try {
        const hRes = await fetch('{{ route("simpati.satpam.evaluasi.index", [], false) }}', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        });
        const hData = await hRes.json();
        if (hData.success && Array.isArray(hData.data) && hData.data.length > 0) {
            historyHtml = '<div class="max-h-36 overflow-y-auto space-y-1.5 text-left">' + hData.data.slice(0, 6).map(item =>
                '<div class="p-2 rounded-lg bg-slate-50 border border-slate-200 text-[11px]">'
                + '<div class="flex items-center justify-between gap-2"><strong class="text-slate-900">' + item.nama_satpam + '</strong>'
                + '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">' + item.kategori + ' (Skor ' + item.skor + '/5)</span></div>'
                + '<p class="text-slate-600 mt-0.5">' + item.catatan + '</p>'
                + '<p class="text-[10px] text-slate-400 mt-0.5">' + item.tanggal + ' • ' + item.shift + ' • Oleh: ' + item.evaluator_nama + '</p>'
                + '</div>'
            ).join('') + '</div>';
        } else {
            historyHtml = '<p class="text-[11px] text-slate-400 italic">Belum ada catatan evaluasi Satpam.</p>';
        }
    } catch (e) {}

    const opts = (window.__satpamOfficialList || []).map(s => '<option value="' + s.nama + '">' + s.nama + ' (' + s.no_wa + ')</option>').join('');

    const res = await Swal.fire({
        title: 'Evaluasi Kinerja & Kedisiplinan Satpam',
        width: 560,
        html: '<div class="text-left space-y-2.5 text-xs">'
            + '<div><label class="block font-bold text-slate-700 mb-1">Pilih Satpam</label>'
            + '<select id="evalSatpamNama" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">' + opts + '</select></div>'
            + '<div class="grid grid-cols-2 gap-2">'
            + '<div><label class="block font-bold text-slate-700 mb-1">Shift</label>'
            + '<select id="evalSatpamShift" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">'
            + '<option value="1">Shift 1 (08:00 - 20:00)</option><option value="2">Shift 2 (20:00 - 08:00)</option></select></div>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Kategori Evaluasi</label>'
            + '<select id="evalSatpamKategori" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">'
            + '<option value="Kedisiplinan">Kedisiplinan</option>'
            + '<option value="Keterlambatan">Keterlambatan</option>'
            + '<option value="Tidak Hadir / Bolos">Tidak Hadir / Bolos</option>'
            + '<option value="Kelalaian Tugas">Kelalaian Tugas</option>'
            + '<option value="Kinerja Positif">Kinerja Positif</option></select></div></div>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Skor Penilaian (1 = Sangat Kurang, 5 = Sangat Baik)</label>'
            + '<select id="evalSatpamSkor" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">'
            + '<option value="5">5 — Sangat Baik</option><option value="4">4 — Baik</option><option value="3" selected>3 — Cukup</option><option value="2">2 — Kurang (Perlu Pembinaan)</option><option value="1">1 — Buruk (Peringatan)</option></select></div>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Catatan / Temuan Evaluasi *</label>'
            + '<textarea id="evalSatpamCatatan" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200" placeholder="Tuliskan detail temuan, keterlambatan, atau catatan kinerja..."></textarea></div>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Tindak Lanjut (Opsional)</label>'
            + '<input id="evalSatpamTindak" type="text" class="w-full px-3 py-2 rounded-xl border border-slate-200" placeholder="Misal: Teguran lisan / Pembinaan / Apresiasi"></div>'
            + '<div class="pt-2 border-t border-slate-200"><p class="font-bold text-slate-700 mb-1.5">Riwayat Evaluasi Terbaru:</p>' + historyHtml + '</div>'
            + '</div>',
        showCancelButton: true,
        confirmButtonText: 'Simpan Evaluasi',
        cancelButtonText: 'Tutup',
        confirmButtonColor: '#d97706',
        preConfirm: () => {
            const catatan = document.getElementById('evalSatpamCatatan')?.value?.trim() || '';
            if (!catatan) {
                Swal.showValidationMessage('Catatan evaluasi wajib diisi.');
                return false;
            }
            return {
                nama_satpam: document.getElementById('evalSatpamNama')?.value,
                shift: document.getElementById('evalSatpamShift')?.value,
                kategori: document.getElementById('evalSatpamKategori')?.value,
                skor: document.getElementById('evalSatpamSkor')?.value,
                catatan: catatan,
                tindak_lanjut: document.getElementById('evalSatpamTindak')?.value?.trim() || ''
            };
        }
    });

    if (!res.isConfirmed) return;
    Swal.fire({ title: 'Menyimpan Evaluasi...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    try {
        const r = await fetch('{{ route("simpati.satpam.evaluasi.store", [], false) }}', {
            method: 'POST',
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
            Swal.fire({ icon: 'success', title: 'Evaluasi Tersimpan!', text: data.message, confirmButtonColor: '#059669' });
        } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: data.message || 'Gagal menyimpan evaluasi.' });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Kesalahan', text: 'Gagal menghubungi server.' });
    }
};

window.openCsGantiModal = async function(jadwalId, areaLabel, namaAsal) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const csOptions = (window.__csPoolList || [])
        .filter(c => (c.nama || '').toLowerCase() !== (namaAsal || '').toLowerCase())
        .map(c => '<option value="' + c.nama + '">' + c.nama + (c.no_wa ? ' (' + c.no_wa + ')' : '') + '</option>')
        .join('');

    const res = await Swal.fire({
        title: 'Ganti Petugas CS — ' + areaLabel,
        html: '<div class="text-left space-y-2.5 text-xs">'
            + '<p class="text-slate-600">Petugas terjadwal: <strong>' + namaAsal + '</strong></p>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Pilih Rekan CS Pengganti</label>'
            + '<select id="csPenggantiSelect" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">' + csOptions + '</select></div>'
            + '<div><label class="block font-bold text-slate-700 mb-1">Alasan (Opsional)</label>'
            + '<input id="csPenggantiAlasan" type="text" class="w-full px-3 py-2 rounded-xl border border-slate-200" placeholder="Misal: Izin / Sakit / Tukar shift"></div>'
            + '</div>',
        showCancelButton: true,
        confirmButtonText: 'Simpan Pengganti CS',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#0d9488',
        preConfirm: () => ({
            pengganti_nama: document.getElementById('csPenggantiSelect')?.value,
            alasan: document.getElementById('csPenggantiAlasan')?.value?.trim() || ''
        })
    });
    if (!res.isConfirmed || !res.value.pengganti_nama) return;

    Swal.fire({ title: 'Memperbarui Jadwal CS...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    try {
        const r = await fetch('{{ route("simpati.cs.ganti", [], false) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                jadwal_id: jadwalId,
                pengganti_nama: res.value.pengganti_nama,
                alasan: res.value.alasan
            })
        });
        const data = await r.json();
        if (r.ok && data.success) {
            await Swal.fire({ icon: 'success', title: 'Berhasil Diganti!', text: data.message, confirmButtonColor: '#0d9488' });
            window.location.reload();
        } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: data.message || 'Gagal mengganti petugas CS.' });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Kesalahan', text: 'Gagal menghubungi server.' });
    }
};

</script>

@endpush