    {{-- ========================================================

        5. PETUGAS BERTUGAS HARI INI (SIMPATI & PELAYANAN BPS)

    ========================================================= --}}

    <div id="petugas-bertugas-hari-ini" class="w-full bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 shadow-xs space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-gray-100">

            <div class="flex items-center gap-3">

                <div class="w-10 h-10 rounded-2xl bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center shrink-0">

                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">

                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />

                    </svg>

                </div>

                <div>

                    <div class="flex items-center gap-2">

                        <h3 class="text-base sm:text-lg font-bold text-gray-900 leading-tight">Petugas Bertugas Hari Ini</h3>

                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">

                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>

                            {{ \Carbon\Carbon::parse($today)->translatedFormat('l, d F Y') }}

                        </span>

                    </div>

                    <p class="text-xs text-gray-400 mt-0.5">Daftar petugas PST, PPID, Penjaga Kantor, serta Satpam & Cleaning Service yang bertugas</p>

                </div>

            </div>



            @php
                $authDashUser = \App\Support\SsoAuth::user();
                $myPstDutyToday = ($authDashUser && class_exists(\App\Support\PstRotationHelper::class))
                    ? \App\Support\PstRotationHelper::findUserPstDutyToday($authDashUser, $today ?? null)
                    : null;
                $canShowPstQrBtn = ($authDashUser && class_exists(\App\Support\PstRotationHelper::class))
                    ? \App\Support\PstRotationHelper::canViewPstQrPage($authDashUser, $today ?? null)
                    : ($myPstDutyToday !== null);
            @endphp
            <div class="flex items-center gap-2 flex-wrap">
                @if($canShowPstQrBtn)
                    <a href="{{ route('pst.qr.page') }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold rounded-xl border border-emerald-600 shadow-xs transition"
                       title="{{ $myPstDutyToday ? 'Buka Halaman Absen QR Code Kehadiran PST Anda' : 'Pantau & Cetak QR Code Kehadiran PST Hari Ini' }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                        <span>{{ $myPstDutyToday ? 'Absen QR Code PST' : 'QR Code PST' }}</span>
                    </a>
                @endif
                @php
                    $isSuperDash = $authDashUser && \App\Support\SimpatiRoles::isSuperAdmin($authDashUser);
                    $manageableDashGrups = $authDashUser ? \App\Support\SimpatiRoles::manageableGrups($authDashUser) : [];
                @endphp
                @if($isSuperDash || !empty($manageableDashGrups))
                    <a href="{{ $isSuperDash ? route('simpati.jadwal.index') : route('simpati.jadwal.index', ['grup' => $manageableDashGrups[0]]) }}" 
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold rounded-xl border border-blue-200 transition">
                        <span>Kelola Jadwal ({{ $isSuperDash ? 'Admin' : strtoupper($manageableDashGrups[0]) }}) &rarr;</span>
                    </a>
                @endif
            </div>

        </div>



        <div class="petugas-hari-ini-grid">

            {{-- =====================================================================
                KOLOM KIRI (7/12): PETUGAS LAYANAN (GABUNGAN PST SESI 1 & 2 + PPID)
            ====================================================================== --}}
            <div class="petugas-hari-ini-kiri rounded-2xl border border-blue-200/80 bg-blue-50/20 p-4 sm:p-5 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-blue-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center font-extrabold text-[11px] shadow-xs">
                            PL
                        </div>
                        <div>
                            <h4 class="text-sm font-black text-gray-900">Petugas Layanan</h4>
                            <p class="text-[11px] text-gray-500">Pelayanan Statistik Terpadu (PST 2 Sesi) &amp; Petugas PPID</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-[10.5px] font-bold text-blue-700 bg-blue-100 px-2.5 py-1 rounded-lg">
                            {{ count($petugasHariIni['pst'] ?? []) }} PST
                        </span>
                        <span class="text-[10.5px] font-bold text-indigo-700 bg-indigo-100 px-2.5 py-1 rounded-lg">
                            {{ count($petugasHariIni['ppid'] ?? []) }} PPID
                        </span>
                    </div>
                </div>

                {{-- Sesi 1 & Sesi 2 Berdampingan (Sesuai Sketsa: Kiri Sesi 1 + PPID di bawah, Kanan Sesi 2) --}}
                <div x-data="{
                    getTimeStr() {
                        const d = new Date();
                        return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
                    },
                    curTime: '',
                    isFriday: (new Date()).getDay() === 5,
                    init() {
                        this.curTime = this.getTimeStr();
                        this.isFriday = (new Date()).getDay() === 5;
                        setInterval(() => {
                            this.curTime = this.getTimeStr();
                            this.isFriday = (new Date()).getDay() === 5;
                        }, 10000);
                    },
                    get s1End() { return this.isFriday ? '11:30' : '12:00'; },
                    get isS1Active() { return this.curTime >= '08:00' && this.curTime < this.s1End; },
                    get isS1Done() { return this.curTime >= this.s1End; },
                    get isS2Active() { return this.curTime >= '13:00' && this.curTime <= '15:30'; },
                    get isS2Done() { return this.curTime > '15:30'; }
                }" class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    @php
                        $sortPstOfficers = function($collection) {
                            return $collection->sort(function($a, $b) {
                                $nipA = $a->niplama ?? ($a->petugas_bertugas->niplama ?? ($a->user->niplama ?? ''));
                                $namaA = $a->petugas_bertugas->nama_lengkap ?? ($a->nama ?? ($a->user->nama_lengkap ?? ''));
                                $nipB = $b->niplama ?? ($b->petugas_bertugas->niplama ?? ($b->user->niplama ?? ''));
                                $namaB = $b->petugas_bertugas->nama_lengkap ?? ($b->nama ?? ($b->user->nama_lengkap ?? ''));
                                
                                $isFlA = class_exists(\App\Support\PstRotationHelper::class)
                                    ? \App\Support\PstRotationHelper::isOfficialFrontliner($nipA, $namaA)
                                    : false;
                                $isFlB = class_exists(\App\Support\PstRotationHelper::class)
                                    ? \App\Support\PstRotationHelper::isOfficialFrontliner($nipB, $namaB)
                                    : false;
                                if ($isFlA !== $isFlB) {
                                    return $isFlA ? -1 : 1;
                                }
                                return strcasecmp($namaA, $namaB);
                            })->values();
                        };

                        $rawS1 = collect($petugasHariIni['pst'] ?? [])->filter(fn($p) => ($p->sesi ?? 1) == 1)->values();
                        $rawS2 = collect($petugasHariIni['pst'] ?? [])->filter(fn($p) => ($p->sesi ?? 1) == 2)->values();
                        $pstSesi1 = $sortPstOfficers($rawS1);
                        $pstSesi2 = $sortPstOfficers($rawS2);
                        $ppidAll = collect($petugasHariIni['ppid'] ?? []);
                        $ppidSesi1 = $ppidAll->first(fn($p) => (int)($p->sesi ?? 1) === 1);
                        $ppidSesi2 = $ppidAll->first(fn($p) => (int)($p->sesi ?? 1) === 2);
                        $authUser = \App\Support\SsoAuth::user();
                        $authUid = $authUser ? (int)$authUser->id : 0;
                        $authNip = $authUser ? trim((string)($authUser->niplama ?? '')) : '';
                        $authNamaFirst = $authUser ? trim(explode(',', $authUser->nama_lengkap ?? '')[0]) : '';
                        $isAdminPstOrSuper = $canManagePst ?? ($authUser && \App\Support\SimpatiRoles::isSuperAdmin($authUser));
                    @endphp

                    {{-- KOLOM 1: SESI 1 (PAGI) — PST + PPID DI BAWAH --}}
                    <div :class="isS1Active ? 'bg-emerald-50/50 border-emerald-500 ring-2 ring-emerald-500/25 shadow-sm' : 'bg-white border-slate-200 shadow-2xs'"
                         class="rounded-2xl p-3.5 border transition-all duration-300 flex flex-col justify-between space-y-3">
                        <div class="space-y-2.5">
                            <div :class="isS1Active ? 'border-emerald-200' : 'border-slate-100'"
                                 class="border-b pb-2.5">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <template x-if="isS1Active">
                                        <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-black uppercase tracking-wider bg-emerald-600 text-white border border-emerald-600 shadow-xs shrink-0">
                                            Sesi 1 (Pagi)
                                        </span>
                                    </template>
                                    <template x-if="!isS1Active">
                                        <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-black uppercase tracking-wider bg-slate-100 text-slate-800 border border-slate-300 shadow-2xs shrink-0">
                                            Sesi 1 (Pagi)
                                        </span>
                                    </template>
                                    <template x-if="isS1Active">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300 shrink-0 animate-pulse">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                            Aktif
                                        </span>
                                    </template>
                                    <template x-if="!isS1Active && isS1Done">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-600 text-white shrink-0">
                                            Selesai
                                        </span>
                                    </template>
                                    <template x-if="!isS1Active && !isS1Done">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-300 shrink-0">
                                            Mulai 08:00
                                        </span>
                                    </template>
                                </div>
                                <div :class="isS1Active ? 'text-emerald-800 font-bold' : 'text-slate-600 font-semibold'"
                                     class="flex items-center gap-1.5 text-[11px] font-mono">
                                    <svg :class="isS1Active ? 'text-emerald-600' : 'text-slate-500'"
                                         class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span x-text="isFriday ? '08:00 - 11:30 WITA' : '08:00 - 12:00 WITA'">{{ \Carbon\Carbon::now('Asia/Makassar')->isFriday() ? '08:00 - 11:30 WITA' : '08:00 - 12:00 WITA' }}</span>
                                </div>
                            </div>

                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-blue-700 px-0.5">Petugas PST (Sesi 1)</p>
                            <div class="space-y-2">
                                @forelse($pstSesi1 as $p)
                                    @php
                                        $u = $p->petugas_bertugas ?? $p->user ?? null;
                                        $namaP = $u->nama_lengkap ?? ($p->nama ?? 'Petugas');
                                        $nipP = trim((string)($p->niplama ?? ($u->niplama ?? '')));
                                        $isFrontliner = class_exists(\App\Support\PstRotationHelper::class)
                                            ? \App\Support\PstRotationHelper::isOfficialFrontliner($nipP, $namaP)
                                            : false;
                                        $statusRaw = $p->status_ketersediaan ?? ($p->status ?? '');
                                        $status = class_exists(\App\Support\PstRotationHelper::class)
                                            ? \App\Support\PstRotationHelper::normalizePstStatusLabel($statusRaw)
                                            : ($statusRaw ?: 'Belum Mengisi Absen');
                                        $statusLower = strtolower(trim($status));
                                        $isDiganti = in_array(strtolower(trim((string)$statusRaw)), ['diganti', 'digantikan'], true);
                                        $isBerhalangan = in_array($statusLower, ['berhalangan', 'tidak hadir', 'izin', 'cuti', 'sakit'], true);
                                        $isHadir = ($statusLower === 'hadir');
                                        $isKeluarDinas = ($statusLower === 'keluar dinas');
                                        $isKeluarPribadi = ($statusLower === 'keluar pribadi');
                                        $jamHadirP = !empty($p->absen_masuk_at)
                                            ? \Carbon\Carbon::parse($p->absen_masuk_at)->setTimezone('Asia/Makassar')->format('H:i')
                                            : null;
                                        $penggantiNama = $p->pengganti_nama
                                            ?? (is_object($p->pengganti ?? null) ? ($p->pengganti->nama_lengkap ?? ($p->pengganti->nama ?? null)) : (is_string($p->pengganti ?? null) ? $p->pengganti : null));
                                        if ($isDiganti && empty($penggantiNama) && !empty($p->keterangan) && preg_match('/Digantikan(?:\s+oleh)?\s*[:\-]?\s*([^(]+)/i', $p->keterangan, $mPeng)) {
                                            $penggantiNama = trim($mPeng[1]);
                                        }
                                        $isOwnRow = ($authUid > 0 && (int)($p->user_id ?? 0) === $authUid)
                                            || ($authNip !== '' && $nipP !== '' && $authNip === $nipP)
                                            || ($authNamaFirst !== '' && stripos($namaP, $authNamaFirst) !== false);
                                        $hasReplacement = !empty($penggantiNama);
                                        $displayNama = $hasReplacement ? $penggantiNama : $namaP;
                                        $isMeReplacement = $hasReplacement && (
                                            ($authUid > 0 && (int)($p->pengganti_user_id ?? 0) === $authUid)
                                            || ($authNamaFirst !== '' && stripos($penggantiNama, $authNamaFirst) !== false)
                                        );
                                        $canReportAbsent = !empty($p->id) && !$hasReplacement && !$isBerhalangan && ($isOwnRow || $isAdminPstOrSuper);
                                        $canOpenClaim = !empty($p->id) && !$hasReplacement && ($isBerhalangan || !empty($p->klaim_dibuka)) && !$isOwnRow;
                                    @endphp
                                    <div class="p-2.5 rounded-xl transition border {{ $hasReplacement ? 'bg-amber-50/70 border-amber-300 ring-1 ring-amber-300/40' : (!$hasReplacement && $isBerhalangan ? 'bg-rose-50/80 border-rose-200' : ($isFrontliner ? 'bg-purple-50/80 border-purple-200 ring-1 ring-purple-300/30' : 'bg-white border-slate-200 shadow-2xs hover:border-slate-300')) }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <p class="text-xs font-black truncate text-slate-900">
                                                        {{ $displayNama }}
                                                    </p>
                                                    @if($isFrontliner)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[9px] font-extrabold uppercase tracking-wider shadow-2xs shrink-0" style="background-color: #7c3aed; color: #ffffff; border: 1px solid #6d28d9;">FRONTLINER</span>
                                                    @endif
                                                    @if($isMeReplacement)
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[9px] font-extrabold uppercase shrink-0" style="background-color: #2563eb; color: #ffffff;">Tugas Anda</span>
                                                    @endif
                                                </div>
                                                <p class="text-[10px] font-medium {{ $isFrontliner ? 'text-purple-700 font-semibold' : 'text-slate-600' }} truncate mt-0.5">
                                                    {{ $isFrontliner ? 'Baris 1: Petugas Frontliner PST' : ($u->role_label ?? 'Petugas Layanan PST') }}
                                                </p>
                                                @if($hasReplacement)
                                                    <p class="text-[10px] font-bold text-amber-800 truncate mt-0.5">
                                                        Menggantikan: {{ $namaP }}
                                                    </p>
                                                @endif
                                            </div>
                                            <div class="flex flex-col items-end gap-1 shrink-0">
                                                @if($hasReplacement)
                                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold border"
                                                          style="background-color: #fef3c7; color: #92400e; border-color: #f59e0b;">
                                                        Pengganti
                                                    </span>
                                                @endif
                                                @if($isHadir)
                                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold border"
                                                          style="background-color: #d1fae5; color: #065f46; border-color: #6ee7b7;">
                                                        &#10003; Hadir{{ $jamHadirP ? ' (' . $jamHadirP . ')' : '' }}
                                                    </span>
                                                @elseif($isBerhalangan)
                                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold border bg-rose-100 text-rose-700 border-rose-300">
                                                        {{ $status }}
                                                    </span>
                                                @elseif($isKeluarDinas)
                                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold border bg-blue-100 text-blue-800 border-blue-300">
                                                        Keluar Dinas
                                                    </span>
                                                @elseif($isKeluarPribadi)
                                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold border bg-amber-100 text-amber-800 border-amber-300">
                                                        Keluar Pribadi
                                                    </span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold border"
                                                          style="background-color: #f8fafc; color: #64748b; border-color: #cbd5e1;">
                                                        Belum Mengisi Absen
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                        @if(!$hasReplacement && $canOpenClaim)
                                            <div class="mt-2 flex items-center justify-between gap-2 px-2 py-1.5 rounded-lg bg-rose-100/80 border border-rose-200">
                                                <span class="text-[10px] font-bold text-rose-800">Butuh pengganti!</span>
                                                <button type="button" onclick="window.openPstClaimPopup({{ (int)$p->id }}, null)"
                                                        class="px-2.5 py-1 rounded-md text-[10px] font-extrabold text-white transition cursor-pointer" style="background-color: #059669;">
                                                    Gantikan Sekarang
                                                </button>
                                            </div>
                                        @elseif(!$hasReplacement && $canReportAbsent)
                                            <div class="mt-1.5 flex justify-end">
                                                <button type="button" onclick="window.laporBerhalanganPst({{ (int)$p->id }}, '{{ addslashes($namaP) }}')"
                                                        class="text-[10px] font-bold text-rose-600 hover:text-rose-800 hover:underline cursor-pointer">
                                                    Berhalangan? Cari Pengganti &rarr;
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400 italic py-2 text-center">Belum ada petugas Sesi 1</p>
                                @endforelse
                            </div>
                        </div>

                        {{-- PPID Sesi 1 di Bagian Bawah Kolom 1 (1 Orang Pagi) --}}
                        <div class="border-t border-indigo-100" style="margin-top: 1.25rem; padding-top: 1rem;">
                            <div class="flex items-center justify-between" style="margin-bottom: 0.75rem;">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-700">Petugas PPID (Sesi 1)</span>
                                <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold bg-indigo-100 text-indigo-700">1 Petugas</span>
                            </div>
                            @if($ppidSesi1)
                                @php
                                    $uPpid1 = $ppidSesi1->petugas_bertugas ?? $ppidSesi1->user ?? null;
                                    $stPpid1 = $ppidSesi1->status_ketersediaan ?? 'Bertugas';
                                    $namaPpid1 = !empty($ppidSesi1->pengganti_nama)
                                        ? $ppidSesi1->pengganti_nama
                                        : ($uPpid1->nama_lengkap ?? ($ppidSesi1->nama ?? 'Petugas PPID'));
                                    $asalPpid1 = $uPpid1->nama_lengkap ?? ($ppidSesi1->nama ?? '');
                                @endphp
                                <div class="p-3 rounded-xl bg-indigo-50/70 border border-indigo-200 flex items-center justify-between gap-2.5">
                                    <div class="min-w-0">
                                        <p class="text-xs font-black text-indigo-950 truncate">{{ $namaPpid1 }}</p>
                                        @if(!empty($ppidSesi1->pengganti_nama))
                                            <p class="text-[10px] font-bold text-amber-800 truncate mt-0.5">Menggantikan: {{ $asalPpid1 }}</p>
                                        @else
                                            <p class="text-[10px] text-indigo-700/80 truncate mt-0.5">
                                                Layanan Informasi Publik &bull; {{ \Carbon\Carbon::now('Asia/Makassar')->isFriday() ? '08:00–11:30' : '08:00–12:00' }} WITA
                                            </p>
                                        @endif
                                    </div>
                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold border shrink-0"
                                          :style="isS1Active ? 'background-color: #d1fae5; color: #065f46; border-color: #6ee7b7;' : 'background-color: #f1f5f9; color: #475569; border-color: #cbd5e1;'">
                                        {{ ucfirst($stPpid1) }}
                                    </span>
                                </div>
                            @else
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-400 italic text-center">
                                    Tidak ada jadwal PPID Sesi 1 hari ini.
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- KOLOM 2: SESI 2 (SIANG) — PST --}}
                    <div :class="isS2Active ? 'bg-amber-50/50 border-amber-500 ring-2 ring-amber-500/25 shadow-sm' : 'bg-white border-slate-200 shadow-2xs'"
                         class="rounded-2xl p-3.5 border transition-all duration-300 flex flex-col justify-between space-y-3">
                        <div class="space-y-2.5">
                            <div :class="isS2Active ? 'border-amber-200' : 'border-slate-100'"
                                 class="border-b pb-2.5">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <template x-if="isS2Active">
                                        <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-black uppercase tracking-wider bg-amber-500 text-white border border-amber-500 shadow-xs shrink-0">
                                            Sesi 2 (Siang)
                                        </span>
                                    </template>
                                    <template x-if="!isS2Active">
                                        <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-black uppercase tracking-wider bg-slate-100 text-slate-800 border border-slate-300 shadow-2xs shrink-0">
                                            Sesi 2 (Siang)
                                        </span>
                                    </template>
                                    <template x-if="isS2Active">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-amber-100 text-amber-900 border border-amber-300 shrink-0 animate-pulse">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                            Aktif
                                        </span>
                                    </template>
                                    <template x-if="!isS2Active && isS2Done">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-600 text-white shrink-0">
                                            Selesai
                                        </span>
                                    </template>
                                    <template x-if="!isS2Active && !isS2Done">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-300 shrink-0">
                                            Mulai 13:00
                                        </span>
                                    </template>
                                </div>
                                <div :class="isS2Active ? 'text-amber-800 font-bold' : 'text-slate-600 font-semibold'"
                                     class="flex items-center gap-1.5 text-[11px] font-mono">
                                    <svg :class="isS2Active ? 'text-amber-600' : 'text-slate-500'"
                                         class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>13:00 - 15:30 WITA</span>
                                </div>
                            </div>

                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-blue-700 px-0.5">Petugas PST (Sesi 2)</p>
                            <div class="space-y-2">
                                @forelse($pstSesi2 as $p)
                                    @php
                                        $u = $p->petugas_bertugas ?? $p->user ?? null;
                                        $namaP = $u->nama_lengkap ?? ($p->nama ?? 'Petugas');
                                        $nipP = trim((string)($p->niplama ?? ($u->niplama ?? '')));
                                        $isFrontliner = class_exists(\App\Support\PstRotationHelper::class)
                                            ? \App\Support\PstRotationHelper::isOfficialFrontliner($nipP, $namaP)
                                            : false;
                                        $statusRaw = $p->status_ketersediaan ?? ($p->status ?? '');
                                        $status = class_exists(\App\Support\PstRotationHelper::class)
                                            ? \App\Support\PstRotationHelper::normalizePstStatusLabel($statusRaw)
                                            : ($statusRaw ?: 'Belum Mengisi Absen');
                                        $statusLower = strtolower(trim($status));
                                        $isDiganti = in_array(strtolower(trim((string)$statusRaw)), ['diganti', 'digantikan'], true);
                                        $isBerhalangan = in_array($statusLower, ['berhalangan', 'tidak hadir', 'izin', 'cuti', 'sakit'], true);
                                        $isHadir = ($statusLower === 'hadir');
                                        $isKeluarDinas = ($statusLower === 'keluar dinas');
                                        $isKeluarPribadi = ($statusLower === 'keluar pribadi');
                                        $jamHadirP = !empty($p->absen_masuk_at)
                                            ? \Carbon\Carbon::parse($p->absen_masuk_at)->setTimezone('Asia/Makassar')->format('H:i')
                                            : null;
                                        $penggantiNama = $p->pengganti_nama
                                            ?? (is_object($p->pengganti ?? null) ? ($p->pengganti->nama_lengkap ?? ($p->pengganti->nama ?? null)) : (is_string($p->pengganti ?? null) ? $p->pengganti : null));
                                        if ($isDiganti && empty($penggantiNama) && !empty($p->keterangan) && preg_match('/Digantikan(?:\s+oleh)?\s*[:\-]?\s*([^(]+)/i', $p->keterangan, $mPeng)) {
                                            $penggantiNama = trim($mPeng[1]);
                                        }
                                        $isOwnRow = ($authUid > 0 && (int)($p->user_id ?? 0) === $authUid)
                                            || ($authNip !== '' && $nipP !== '' && $authNip === $nipP)
                                            || ($authNamaFirst !== '' && stripos($namaP, $authNamaFirst) !== false);
                                        $hasReplacement = !empty($penggantiNama);
                                        $displayNama = $hasReplacement ? $penggantiNama : $namaP;
                                        $isMeReplacement = $hasReplacement && (
                                            ($authUid > 0 && (int)($p->pengganti_user_id ?? 0) === $authUid)
                                            || ($authNamaFirst !== '' && stripos($penggantiNama, $authNamaFirst) !== false)
                                        );
                                        $canReportAbsent = !empty($p->id) && !$hasReplacement && !$isBerhalangan && ($isOwnRow || $isAdminPstOrSuper);
                                        $canOpenClaim = !empty($p->id) && !$hasReplacement && ($isBerhalangan || !empty($p->klaim_dibuka)) && !$isOwnRow;
                                    @endphp
                                    <div class="p-2.5 rounded-xl transition border {{ $hasReplacement ? 'bg-amber-50/70 border-amber-300 ring-1 ring-amber-300/40' : (!$hasReplacement && $isBerhalangan ? 'bg-rose-50/80 border-rose-200' : ($isFrontliner ? 'bg-purple-50/80 border-purple-200 ring-1 ring-purple-300/30' : 'bg-white border-slate-200 shadow-2xs hover:border-slate-300')) }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <p class="text-xs font-black truncate text-slate-900">
                                                        {{ $displayNama }}
                                                    </p>
                                                    @if($isFrontliner)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[9px] font-extrabold uppercase tracking-wider shadow-2xs shrink-0" style="background-color: #7c3aed; color: #ffffff; border: 1px solid #6d28d9;">FRONTLINER</span>
                                                    @endif
                                                    @if($isMeReplacement)
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[9px] font-extrabold uppercase shrink-0" style="background-color: #2563eb; color: #ffffff;">Tugas Anda</span>
                                                    @endif
                                                </div>
                                                <p class="text-[10px] font-medium {{ $isFrontliner ? 'text-purple-700 font-semibold' : 'text-slate-600' }} truncate mt-0.5">
                                                    {{ $isFrontliner ? 'Baris 1: Petugas Frontliner PST' : ($u->role_label ?? 'Petugas Layanan PST') }}
                                                </p>
                                                @if($hasReplacement)
                                                    <p class="text-[10px] font-bold text-amber-800 truncate mt-0.5">
                                                        Menggantikan: {{ $namaP }}
                                                    </p>
                                                @endif
                                            </div>
                                            <div class="flex flex-col items-end gap-1 shrink-0">
                                                @if($hasReplacement)
                                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold border"
                                                          style="background-color: #fef3c7; color: #92400e; border-color: #f59e0b;">
                                                        Pengganti
                                                    </span>
                                                @endif
                                                @if($isHadir)
                                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold border"
                                                          style="background-color: #d1fae5; color: #065f46; border-color: #6ee7b7;">
                                                        &#10003; Hadir{{ $jamHadirP ? ' (' . $jamHadirP . ')' : '' }}
                                                    </span>
                                                @elseif($isBerhalangan)
                                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold border bg-rose-100 text-rose-700 border-rose-300">
                                                        {{ $status }}
                                                    </span>
                                                @elseif($isKeluarDinas)
                                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold border bg-blue-100 text-blue-800 border-blue-300">
                                                        Keluar Dinas
                                                    </span>
                                                @elseif($isKeluarPribadi)
                                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold border bg-amber-100 text-amber-800 border-amber-300">
                                                        Keluar Pribadi
                                                    </span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold border"
                                                          style="background-color: #f8fafc; color: #64748b; border-color: #cbd5e1;">
                                                        Belum Mengisi Absen
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                        @if(!$hasReplacement && $canOpenClaim)
                                            <div class="mt-2 flex items-center justify-between gap-2 px-2 py-1.5 rounded-lg bg-rose-100/80 border border-rose-200">
                                                <span class="text-[10px] font-bold text-rose-800">Butuh pengganti!</span>
                                                <button type="button" onclick="window.openPstClaimPopup({{ (int)$p->id }}, null)"
                                                        class="px-2.5 py-1 rounded-md text-[10px] font-extrabold text-white transition cursor-pointer" style="background-color: #059669;">
                                                    Gantikan Sekarang
                                                </button>
                                            </div>
                                        @elseif(!$hasReplacement && $canReportAbsent)
                                            <div class="mt-1.5 flex justify-end">
                                                <button type="button" onclick="window.laporBerhalanganPst({{ (int)$p->id }}, '{{ addslashes($namaP) }}')"
                                                        class="text-[10px] font-bold text-rose-600 hover:text-rose-800 hover:underline cursor-pointer">
                                                    Berhalangan? Cari Pengganti &rarr;
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400 italic py-2 text-center">Belum ada petugas Sesi 2</p>
                                @endforelse
                            </div>
                        </div>

                        {{-- PPID Sesi 2 di Bagian Bawah Kolom 2 (1 Orang Siang) --}}
                        <div class="border-t border-indigo-100" style="margin-top: 1.25rem; padding-top: 1rem;">
                            <div class="flex items-center justify-between" style="margin-bottom: 0.75rem;">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-700">Petugas PPID (Sesi 2)</span>
                                <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold bg-indigo-100 text-indigo-700">1 Petugas</span>
                            </div>
                            @if($ppidSesi2)
                                @php
                                    $uPpid2 = $ppidSesi2->petugas_bertugas ?? $ppidSesi2->user ?? null;
                                    $stPpid2 = $ppidSesi2->status_ketersediaan ?? 'Bertugas';
                                    $namaPpid2 = !empty($ppidSesi2->pengganti_nama)
                                        ? $ppidSesi2->pengganti_nama
                                        : ($uPpid2->nama_lengkap ?? ($ppidSesi2->nama ?? 'Petugas PPID'));
                                    $asalPpid2 = $uPpid2->nama_lengkap ?? ($ppidSesi2->nama ?? '');
                                @endphp
                                <div class="p-3 rounded-xl bg-indigo-50/70 border border-indigo-200 flex items-center justify-between gap-2.5">
                                    <div class="min-w-0">
                                        <p class="text-xs font-black text-indigo-950 truncate">{{ $namaPpid2 }}</p>
                                        @if(!empty($ppidSesi2->pengganti_nama))
                                            <p class="text-[10px] font-bold text-amber-800 truncate mt-0.5">Menggantikan: {{ $asalPpid2 }}</p>
                                        @else
                                            <p class="text-[10px] text-indigo-700/80 truncate mt-0.5">Layanan Informasi Publik &bull; 13:00–15:30 WITA</p>
                                        @endif
                                    </div>
                                    <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold border shrink-0"
                                          :style="isS2Active ? 'background-color: #d1fae5; color: #065f46; border-color: #6ee7b7;' : 'background-color: #f1f5f9; color: #475569; border-color: #cbd5e1;'">
                                        {{ ucfirst($stPpid2) }}
                                    </span>
                                </div>
                            @else
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-400 italic text-center">
                                    Tidak ada jadwal PPID Sesi 2 hari ini.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- =====================================================================
                KOLOM KANAN (5/12): ATAS = SATPAM 2 SHIFT (12 JAM + ABSEN & EVALUASI)
                                    BAWAH = CLEANING SERVICE STANDBY PER LANTAI 1-4 & HALAMAN
            ====================================================================== --}}
            <div class="petugas-hari-ini-kanan space-y-5">

                {{-- 1. JADWAL SATPAM (2 PETUGAS / SHIFT • 3 SHIFT DITAMPILKAN: SHIFT 2 KEMARIN, SHIFT 1, SHIFT 2) --}}
                @php
                    $satpamAll = collect($petugasHariIni['satpam'] ?? []);
                    $satpamShift2Kemarin = collect($petugasHariIni['satpam_kemarin_s2'] ?? [])->values();
                    $satpamShift1 = $satpamAll->filter(fn($s) => ($s->sesi ?? 1) == 1)->values();
                    $satpamShift2 = $satpamAll->filter(fn($s) => ($s->sesi ?? 1) == 2)->values();
                    $satpamHourNow = (int) \Carbon\Carbon::now('Asia/Makassar')->format('H');
                    $isSatpamShift1Active = ($satpamHourNow >= 8 && $satpamHourNow < 20);
                    $isSatpamShift2Active = ($satpamHourNow >= 20 || $satpamHourNow < 8);

                    $satpamShiftBlocks = [
                        [
                            'num'      => 1,
                            'title'    => 'Shift 2 Kemarin',
                            'subtitle' => !empty($satpamPrevDateLabel) ? $satpamPrevDateLabel : 'Kemarin',
                            'jam'      => '20:00 - 08:00',
                            'isActive' => false,
                            'border'   => '#cbd5e1',
                            'headBg'   => '#f8fafc',
                            'headText' => '#334155',
                            'jamBg'    => '#475569',
                            'jamText'  => '#ffffff',
                            'items'    => $satpamShift2Kemarin,
                            'empty'    => 'Belum ada jadwal Shift 2 Kemarin',
                        ],
                        [
                            'num'      => 2,
                            'title'    => 'Shift 1',
                            'subtitle' => $isSatpamShift1Active ? 'Sedang Berlangsung' : 'Hari Ini',
                            'jam'      => '08:00 - 20:00',
                            'isActive' => $isSatpamShift1Active,
                            'border'   => '#fcd34d',
                            'headBg'   => '#fffbeb',
                            'headText' => '#92400e',
                            'jamBg'    => '#fef3c7',
                            'jamText'  => '#92400e',
                            'items'    => $satpamShift1,
                            'empty'    => 'Belum ada jadwal Shift 1',
                        ],
                        [
                            'num'      => 3,
                            'title'    => 'Shift 2',
                            'subtitle' => $isSatpamShift2Active ? 'Sedang Berlangsung' : 'Hari Ini',
                            'jam'      => '20:00 - 08:00',
                            'isActive' => $isSatpamShift2Active,
                            'border'   => '#94a3b8',
                            'headBg'   => '#f8fafc',
                            'headText' => '#0f172a',
                            'jamBg'    => '#0f172a',
                            'jamText'  => '#ffffff',
                            'items'    => $satpamShift2,
                            'empty'    => 'Belum ada jadwal Shift 2',
                        ],
                    ];
                @endphp
                <style>
                    .satpam-officers-grid {
                        display: grid;
                        grid-template-columns: 1fr;
                        gap: 0.5rem;
                    }
                    @media (min-width: 640px) {
                        .satpam-officers-grid {
                            grid-template-columns: repeat(2, minmax(0, 1fr));
                        }
                    }
                </style>
                <div class="rounded-2xl border border-amber-200/90 bg-amber-50/25 p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-amber-100">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-amber-600 text-white flex items-center justify-center font-bold text-xs shadow-xs shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-black text-gray-900 truncate">Jadwal Satpam (2 Petugas / Shift)</h4>
                                <p class="text-[10.5px] text-gray-500">
                                    3 Shift Ditampilkan &bull; Pergantian hari pukul 08:00 WITA
                                    @if(!empty($satpamIsPreCutoff))
                                        <span class="text-amber-700 font-bold">(Periode {{ $satpamOpDateLabel ?? '' }})</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        @if($canManageSatpam ?? false)
                            <div class="flex items-center gap-1.5 shrink-0 flex-wrap justify-end">
                                <a href="{{ route('simpati.satpam.export_excel', ['bulan' => \Carbon\Carbon::now('Asia/Makassar')->format('Y-m')]) }}"
                                   class="px-2 py-1.5 rounded-xl text-[10px] font-bold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 transition"
                                   title="Export Laporan Satpam Bulan Ini (Excel)">
                                    Excel
                                </a>
                                <a href="{{ route('simpati.satpam.export_pdf', ['bulan' => \Carbon\Carbon::now('Asia/Makassar')->format('Y-m')]) }}"
                                   class="px-2 py-1.5 rounded-xl text-[10px] font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition"
                                   title="Export Laporan Satpam Bulan Ini (PDF)">
                                    PDF
                                </a>
                                <button type="button" onclick="window.openSatpamEvaluasiModal()"
                                        class="px-2.5 py-1.5 rounded-xl text-[10.5px] font-bold bg-amber-600 hover:bg-amber-700 text-white shadow-xs transition cursor-pointer">
                                    Evaluasi Satpam
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- Legenda Warna Status Absen Satpam --}}
                    <div class="flex flex-wrap items-center gap-3 text-[10px] font-bold px-2.5 py-1.5 rounded-lg bg-white/90 border border-slate-200/80">
                        <span class="inline-flex items-center gap-1.5" style="color: #64748b;">
                            <span class="w-2.5 h-2.5 rounded-full inline-block" style="background-color: #94a3b8;"></span>
                            Abu-abu: Belum absen masuk
                        </span>
                        <span class="inline-flex items-center gap-1.5" style="color: #000000;">
                            <span class="w-2.5 h-2.5 rounded-full inline-block" style="background-color: #000000;"></span>
                            Hitam: Sudah absen masuk
                        </span>
                    </div>

                    {{-- 3 Blok Shift Berurutan: 1. Shift 2 Kemarin, 2. Shift 1, 3. Shift 2 --}}
                    <div class="space-y-2.5">
                        @foreach($satpamShiftBlocks as $blk)
                            <div class="rounded-xl bg-white p-3 space-y-2 shadow-2xs" style="border: 1px solid {{ $blk['border'] }};">
                                <div class="flex items-center justify-between gap-2 pb-1.5 border-b border-slate-100">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        <span class="inline-flex items-center justify-center w-4 h-4 rounded-full text-[9.5px] font-black shrink-0"
                                              style="background-color: {{ $blk['jamBg'] }}; color: {{ $blk['jamText'] }};">
                                            {{ $blk['num'] }}
                                        </span>
                                        <span class="text-[10.5px] font-black uppercase tracking-wider truncate" style="color: {{ $blk['headText'] }};">
                                            {{ $blk['title'] }}
                                        </span>
                                        <span class="text-[9.5px] font-semibold text-slate-400 truncate hidden sm:inline">
                                            &bull; {{ $blk['subtitle'] }}
                                        </span>
                                    </div>
                                    <span class="text-[9.5px] font-mono font-bold px-2 py-0.5 rounded shrink-0"
                                          style="background-color: {{ $blk['jamBg'] }}; color: {{ $blk['jamText'] }};">
                                        {{ $blk['jam'] }}
                                    </span>
                                </div>

                                <div class="satpam-officers-grid">
                                    @forelse($blk['items'] as $sp)
                                        @php
                                            $stSp = $sp->status_ketersediaan ?? ($sp->status ?? 'Bertugas');
                                            $hasMasuk = !empty($sp->absen_masuk_at);
                                            $hasPulang = !empty($sp->absen_pulang_at);
                                            $isTidakHadir = ($stSp === 'Tidak Hadir');

                                            // Aturan warna Kepala BPS: Abu-abu jika belum absen masuk, Hitam jika sudah absen masuk
                                            $cardStyle = $hasMasuk
                                                ? 'background-color: #ffffff; border: 1.5px solid #0f172a; box-shadow: 0 2px 6px rgba(15,23,42,0.08);'
                                                : 'background-color: #f1f5f9; border: 1px solid #cbd5e1;';
                                            $nameStyle = $hasMasuk
                                                ? 'color: #000000; font-weight: 900;'
                                                : 'color: #64748b; font-weight: 700;';
                                            $waStyle = $hasMasuk
                                                ? 'color: #0f172a; font-weight: 700;'
                                                : 'color: #94a3b8; font-weight: 600;';
                                            $badgeStyle = $isTidakHadir
                                                ? 'background-color: #ffe4e6; color: #be123c; border-color: #fda4af;'
                                                : ($hasMasuk
                                                    ? 'background-color: #0f172a; color: #ffffff; border-color: #0f172a;'
                                                    : 'background-color: #e2e8f0; color: #64748b; border-color: #cbd5e1;');
                                            $badgeLabel = $isTidakHadir
                                                ? 'Tidak Hadir'
                                                : ($hasPulang ? 'Selesai' : ($hasMasuk ? 'Hadir' : 'Belum Absen'));
                                        @endphp
                                        <div class="p-2.5 rounded-lg space-y-1.5 transition" style="{{ $cardStyle }}">
                                            <div class="flex items-start justify-between gap-1.5">
                                                <div class="min-w-0">
                                                    <p class="text-xs truncate" style="{{ $nameStyle }}" title="{{ $sp->nama }}">
                                                        {{ $sp->nama }}
                                                    </p>
                                                    @if(!empty($sp->wa_link))
                                                        <a href="{{ $sp->wa_link }}" target="_blank" class="inline-flex items-center gap-1 text-[10px] hover:underline mt-0.5" style="{{ $waStyle }}">
                                                            <span>&#128222; {{ $sp->no_wa }}</span>
                                                        </a>
                                                    @else
                                                        <p class="text-[10px] mt-0.5" style="{{ $waStyle }}">{{ $sp->no_wa ?? '-' }}</p>
                                                    @endif
                                                </div>
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold shrink-0 border" style="{{ $badgeStyle }}">
                                                    {{ $badgeLabel }}
                                                </span>
                                            </div>
                                            @if(!empty($sp->id))
                                                <div class="flex items-center justify-between gap-1 pt-1.5" style="border-top: 1px solid {{ $hasMasuk ? '#e2e8f0' : '#cbd5e1' }};">
                                                    <span class="text-[9.5px] font-mono" style="{{ $hasMasuk ? 'color: #000000; font-weight: 700;' : 'color: #94a3b8;' }}">
                                                        @if($hasMasuk)
                                                            M: {{ \Carbon\Carbon::parse($sp->absen_masuk_at)->format('H:i') }}
                                                            @if($hasPulang) | P: {{ \Carbon\Carbon::parse($sp->absen_pulang_at)->format('H:i') }} @endif
                                                        @else
                                                            Belum absen
                                                        @endif
                                                    </span>
                                                    <div class="flex items-center gap-1">
                                                        @if($canAbsenSatpam ?? false)
                                                            @if(!$hasMasuk)
                                                                <button type="button" onclick="window.absenSatpam({{ (int)$sp->id }}, 'masuk', '{{ addslashes($sp->nama) }}')"
                                                                        class="px-2 py-0.5 rounded text-[9.5px] font-bold text-white cursor-pointer" style="background-color: #059669;">
                                                                    Absen Masuk
                                                                </button>
                                                            @elseif(!$hasPulang)
                                                                <button type="button" onclick="window.absenSatpam({{ (int)$sp->id }}, 'pulang', '{{ addslashes($sp->nama) }}')"
                                                                        class="px-2 py-0.5 rounded text-[9.5px] font-bold text-white cursor-pointer" style="background-color: #2563eb;">
                                                                    Absen Pulang
                                                                </button>
                                                            @endif
                                                        @endif
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @empty
                                        <p class="text-[11px] text-slate-400 italic text-center py-2" style="grid-column: 1 / -1;">{{ $blk['empty'] }}</p>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 2. JADWAL CLEANING SERVICE (CS) STANDBY PER LANTAI (LANTAI 1-4 & HALAMAN) --}}
                @php
                    $csTodayList = collect($petugasHariIni['cs'] ?? []);
                    $areaOrder = [
                        'Lantai 1'        => 1,
                        'Lantai 2'        => 2,
                        'Lantai 3'        => 3,
                        'Lantai 2 & 3'    => 4,
                        'Lantai 4'        => 5,
                        'Halaman & Taman' => 6,
                        'Halaman / Taman' => 6,
                    ];
                    $csTodaySorted = $csTodayList->sortBy(fn($c) => $areaOrder[$c->area_tugas ?? ''] ?? 99)->values();
                @endphp
                <div class="rounded-2xl border border-teal-200/90 bg-teal-50/25 p-4 sm:p-5 space-y-3.5">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-teal-100">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-teal-600 text-white flex items-center justify-center font-bold text-xs shadow-xs shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-15l1.5 1.5L14 8l-1.5-1.5L11 5zm5 5l1.5 1.5L19 12l-1.5-1.5L16 10zM9 15l1.5 1.5L12 18l-1.5-1.5L9 15z"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-black text-gray-900 truncate">Jadwal Cleaning Service (CS)</h4>
                                <p class="text-[10.5px] text-gray-500">Penempatan Tetap Lantai 1–4 &amp; Halaman</p>
                            </div>
                        </div>
                        <span class="text-[10.5px] font-bold text-teal-800 bg-teal-100 px-2.5 py-1 rounded-lg shrink-0">
                            {{ $csTodaySorted->count() }} Area
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @forelse($csTodaySorted as $csItem)
                            @php
                                $csActiveName = !empty($csItem->pengganti_nama) ? $csItem->pengganti_nama : ($csItem->nama ?? 'Petugas CS');
                                $csActiveWa   = !empty($csItem->pengganti_nama) ? ($csItem->pengganti_wa ?: $csItem->no_wa) : ($csItem->no_wa ?? '-');
                                $csActiveLink = !empty($csItem->pengganti_nama) ? ($csItem->pengganti_wa_link ?: $csItem->wa_link) : ($csItem->wa_link ?? null);
                                $isCsDiganti  = !empty($csItem->pengganti_nama);
                            @endphp
                            <div class="p-2.5 rounded-xl bg-white border {{ $isCsDiganti ? 'border-amber-300 bg-amber-50/40' : 'border-teal-200/70' }} shadow-2xs space-y-1.5">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wider bg-teal-100 text-teal-900 border border-teal-200">
                                        {{ $csItem->area_tugas ?? 'Area Gedung' }}
                                    </span>
                                    @if(!empty($csItem->id) && ($canAbsenSatpam ?? false))
                                        <button type="button"
                                                onclick="window.openCsGantiModal({{ (int)$csItem->id }}, '{{ addslashes($csItem->area_tugas ?? 'Area') }}', '{{ addslashes($csItem->nama ?? '') }}')"
                                                class="text-[10px] font-bold text-slate-500 hover:text-teal-700 hover:underline cursor-pointer"
                                                title="Ganti dengan rekan CS lain">
                                            Ganti
                                        </button>
                                    @endif
                                </div>
                                <div>
                                    <p class="text-xs font-black text-slate-900 truncate">{{ $csActiveName }}</p>
                                    @if($isCsDiganti)
                                        <p class="text-[9.5px] text-amber-800 truncate">Menggantikan: {{ $csItem->nama }}</p>
                                    @endif
                                </div>
                                <div class="flex items-center justify-between gap-1.5 pt-1 border-t border-slate-100">
                                    @if(!empty($csActiveLink))
                                        <a href="{{ $csActiveLink }}" target="_blank"
                                           class="inline-flex items-center gap-1 text-[10.5px] font-bold text-emerald-700 hover:text-emerald-900 hover:underline truncate">
                                            <span>&#128222; {{ $csActiveWa }}</span>
                                        </a>
                                    @else
                                        <span class="text-[10px] text-slate-400">{{ $csActiveWa }}</span>
                                    @endif
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold {{ $isCsDiganti ? 'bg-amber-100 text-amber-800' : 'bg-teal-50 text-teal-700' }}">
                                        {{ $isCsDiganti ? 'Diganti' : 'Standby' }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="sm:col-span-2 bg-white rounded-xl p-4 text-center border border-gray-100 text-xs text-gray-400 italic">
                                Petugas Cleaning Service standby Lantai 1–4 dan Halaman.
                            </div>
                        @endforelse
                    </div>
                </div>

            </div>

        </div>

    </div>
