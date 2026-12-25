    {{-- ========================================================
        0.1. PEMBERITAHUAN PAKAIAN DINAS HARI INI (DRESS CODE BPS)
    ========================================================= --}}
    @php
        $dressCode = $dressCode ?? (class_exists(\App\Support\DressCodeHelper::class) 
            ? \App\Support\DressCodeHelper::getTodayDressCode($today ?? null) 
            : null);
        $todayDc = $dressCode['today'] ?? null;
    @endphp

    <div class="w-full mt-1 grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-5 items-stretch">
        {{-- SISI KIRI: PEMBERITAHUAN PAKAIAN DINAS HARI INI (DRESS CODE BPS) --}}
        @php
            $weeklyRules = $dressCode['weekly_rules'] ?? \App\Support\DressCodeHelper::getWeeklySummary();
            $canManagePakaian = \App\Support\SsoAuth::user() && \App\Support\SimpatiRoles::canManageSdm(\App\Support\SsoAuth::user());
            $isWeekendDc = !$todayDc || !empty($todayDc['is_weekend']) || trim((string)($todayDc['atasan'] ?? '')) === '';
        @endphp

        @if($todayDc)
        <div x-data="{
                showPakaianModal: false,
                activePakaianTab: 'jadwal',
                saving: false,
                saveSuccessMsg: '',
                saveErrorMsg: '',
                todayHariName: '{{ addslashes($todayDc['hari'] ?? '') }}',
                todayHariKode: {{ (int) ($todayDc['hari_kode'] ?? \Carbon\Carbon::now('Asia/Makassar')->dayOfWeek) }},
                days: {{ json_encode($weeklyRules) }},
                selectedDayIndex: 0,
                form: {
                    id: {{ isset($weeklyRules[0]['id']) ? $weeklyRules[0]['id'] : 'null' }},
                    hari: '{{ addslashes($weeklyRules[0]['hari'] ?? '') }}',
                    hari_kode: {{ $weeklyRules[0]['hari_kode'] ?? 1 }},
                    kategori: '{{ addslashes($weeklyRules[0]['kategori'] ?? 'harian') }}',
                    atasan: '{{ addslashes($weeklyRules[0]['atasan'] ?? '') }}',
                    bawahan: '{{ addslashes($weeklyRules[0]['bawahan'] ?? '') }}',
                    deskripsi: '{{ addslashes($weeklyRules[0]['deskripsi'] ?? '') }}',
                    logo: '{{ addslashes($weeklyRules[0]['logo'] ?? 'bps') }}'
                },
                findTodayIndex() {
                    if (!this.days || !this.days.length) return 0;
                    let idx = this.days.findIndex(d => Number(d.hari_kode) === Number(this.todayHariKode));
                    if (idx >= 0) return idx;
                    const tLower = (this.todayHariName || '').toLowerCase().trim();
                    idx = this.days.findIndex(d => (d.hari || '').toLowerCase().trim() === tLower);
                    return idx >= 0 ? idx : 0;
                },
                openModal(tab = 'jadwal', dayIndex = null) {
                    this.activePakaianTab = tab;
                    this.saveSuccessMsg = '';
                    this.saveErrorMsg = '';
                    if (dayIndex !== null && this.days && this.days[dayIndex]) {
                        this.selectDay(dayIndex);
                    } else if (this.days && this.days.length > 0) {
                        this.selectDay(this.findTodayIndex());
                    }
                    this.showPakaianModal = true;
                },
                selectDay(idx) {
                    this.selectedDayIndex = idx;
                    const d = this.days[idx];
                    if (!d) return;
                    this.form.id = d.id || null;
                    this.form.hari = d.hari || '';
                    this.form.hari_kode = (d.hari_kode !== undefined && d.hari_kode !== null) ? d.hari_kode : (idx + 1);
                    this.form.kategori = d.kategori || ((this.form.hari_kode >= 0 && this.form.hari_kode <= 6) ? 'harian' : 'khusus');
                    this.form.atasan = d.atasan || '';
                    this.form.bawahan = d.bawahan || '';
                    this.form.deskripsi = d.deskripsi || '';
                    this.form.logo = d.logo || 'bps';
                },
                detectColor(text, fallbackHex) {
                    const t = (text || '').toLowerCase();
                    const palette = [
                        { keys: ['merah marun','merah maroon','maroon','marun','burgundy'], fill: '#881337', accent: '#be123c', light: false },
                        { keys: ['merah muda','pink','magenta','fusia'], fill: '#ec4899', accent: '#be185d', light: false },
                        { keys: ['biru dongker','dongker','navy','biru tua'], fill: '#1e3a8a', accent: '#172554', light: false },
                        { keys: ['biru muda','biru langit','sky','telur asin'], fill: '#38bdf8', accent: '#0284c7', light: false },
                        { keys: ['hijau tua','hijau army','army','hijau lumut','lumut'], fill: '#166534', accent: '#14532d', light: false },
                        { keys: ['hijau toska','hijau tosca','toska','tosca','teal','cyan'], fill: '#0d9488', accent: '#115e59', light: false },
                        { keys: ['hijau muda','mint','sage'], fill: '#34d399', accent: '#059669', light: false },
                        { keys: ['coklat tua','cokelat tua','moka','mocca'], fill: '#78350f', accent: '#451a03', light: false },
                        { keys: ['coklat muda','cokelat muda','khaki','krem','cream','beige'], fill: '#c2b280', accent: '#998a5e', light: true },
                        { keys: ['ungu muda','lilac','lavender'], fill: '#a78bfa', accent: '#7c3aed', light: false },
                        { keys: ['abu muda','silver','perak'], fill: '#94a3b8', accent: '#64748b', light: true },
                        { keys: ['putih','white'], fill: '#f8fafc', accent: '#cbd5e1', light: true },
                        { keys: ['hitam','black','gelap'], fill: '#111827', accent: '#374151', light: false, dark: true },
                        { keys: ['orange','oranye','oren','jingga','peach'], fill: '#ea580c', accent: '#c2410c', light: false },
                        { keys: ['merah','red','bata'], fill: '#dc2626', accent: '#991b1b', light: false },
                        { keys: ['kuning','yellow','emas','gold','mustard'], fill: '#eab308', accent: '#a16207', light: true },
                        { keys: ['hijau','green','emerald','olive'], fill: '#16a34a', accent: '#15803d', light: false },
                        { keys: ['jeans','denim'], fill: '#2b5b84', accent: '#1e3a5f', light: false },
                        { keys: ['biru','blue','indigo'], fill: '#2563eb', accent: '#1d4ed8', light: false },
                        { keys: ['ungu','purple','violet'], fill: '#7c3aed', accent: '#5b21b6', light: false },
                        { keys: ['coklat','cokelat','brown','tan'], fill: '#92400e', accent: '#78350f', light: false },
                        { keys: ['abu','grey','gray'], fill: '#64748b', accent: '#475569', light: false },
                        { keys: ['bebas','rapi','casual','kasual','sopan'], fill: '#475569', accent: '#94a3b8', light: false, neutralLabel: true }
                    ];
                    for (const p of palette) {
                        if (p.keys.some(k => t.includes(k))) return p;
                    }
                    return { fill: fallbackHex, accent: '#334155', light: fallbackHex === '#f8fafc', dark: fallbackHex === '#111827' };
                },
                previewShirtSvg() {
                    const t = (this.form.atasan || '').toLowerCase();
                    if (t.includes('korpri')) {
                        return `<svg viewBox='0 0 64 64' class='w-10 h-10'><path d='M21 13L22.5 5.5C22.8 4.1 24 3 25.5 3H38.5C40 3 41.2 4.1 41.5 5.5L43 13C38 14.5 26 14.5 21 13Z' fill='#0f172a' stroke='#020617' stroke-width='1.5'/><path d='M20 20L8 28L13.5 35L19 30.5V59H45V30.5L50.5 35L56 28L44 20H37C37 23 35 25.2 32 25.2C29 25.2 27 23 27 20H20Z' fill='#1e3a8a' stroke='#0f172a' stroke-width='1.8'/><circle cx='24' cy='36' r='2' fill='#fbbf24'/><circle cx='40' cy='36' r='2' fill='#fbbf24'/><circle cx='32' cy='50' r='2.4' fill='#fbbf24'/></svg>`;
                    }
                    const isBatik = t.includes('batik') || t.includes('tenun') || t.includes('lurik');
                    const isAdat = t.includes('adat') || t.includes('kampurui');
                    if (isBatik && !isAdat) {
                        const batikColorCheck = this.detectColor(t, '__BATIK_IMG__');
                        if (batikColorCheck.fill === '__BATIK_IMG__' || batikColorCheck.neutralLabel) {
                            return `<img src='{{ asset('assets/img/dresscode/baju-batik.png') }}?v=4' alt='Batik' class='w-10 h-10 object-contain drop-shadow-sm' />`;
                        }
                    }
                    const isRompi = t.includes('rompi') || t.includes('lapangan');
                    const isJacket = t.includes('jaket') || t.includes('jacket') || t.includes('jas') || t.includes('blazer') || t.includes('hoodie');
                    const isTshirt = t.includes('kaos') || t.includes('kaus') || t.includes('t-shirt') || t.includes('jersey') || (t.includes('olahraga') && !isBatik);
                    const defCol = isAdat ? '#881337' : (isBatik ? '#991b1b' : (isRompi ? '#0284c7' : (isTshirt ? '#059669' : (isJacket ? '#111827' : '#3b82f6'))));
                    const c = this.detectColor(t, defCol);
                    const collarCol = (isBatik && c.fill === '#991b1b') ? '#7f1d1d' : (c.light ? '#e2e8f0' : c.accent);
                    const lineCol = c.dark ? '#94a3b8' : '#0f172a';
                    if (isTshirt) {
                        return `<svg viewBox='0 0 64 64' class='w-10 h-10'><path d='M21 12L7 21L13 30L19 25V54H45V25L51 30L57 21L43 12H38C36.8 15.8 34.6 17.8 32 17.8C29.4 17.8 27.2 15.8 26 12H21Z' fill='${c.fill}' stroke='#0f172a' stroke-width='1.8'/><path d='M19 32H45' stroke='#ffffff' stroke-opacity='0.45' stroke-width='3'/></svg>`;
                    }
                    if (isJacket) {
                        return `<svg viewBox='0 0 64 64' class='w-10 h-10'><path d='M20 12L8 20L12 31L18 27V55H46V27L52 31L56 20L44 12H37L32 28L27 12H20Z' fill='${c.fill}' stroke='#0f172a' stroke-width='1.8'/><path d='M27 12L32 28L37 12H27Z' fill='#f8fafc' stroke='#0f172a' stroke-width='1.2'/><line x1='32' y1='28' x2='32' y2='55' stroke='${lineCol}' stroke-width='1.6'/></svg>`;
                    }
                    if (isRompi) {
                        return `<svg viewBox='0 0 64 64' class='w-10 h-10'><path d='M20 11H27L32 22L37 11H44L47 22C45 25 45 29 46 33V54H18V33C19 29 19 25 17 22L20 11Z' fill='${c.fill}' stroke='#0f172a' stroke-width='1.8'/><line x1='32' y1='22' x2='32' y2='54' stroke='${lineCol}' stroke-width='1.6'/></svg>`;
                    }
                    const motifCol = c.light ? '#b91c1c' : '#fde047';
                    const motif = isBatik ? `<circle cx='24.5' cy='28' r='2.6' fill='${motifCol}' opacity='0.85'/><circle cx='39.5' cy='28' r='2.6' fill='${motifCol}' opacity='0.85'/><circle cx='24.5' cy='45' r='2.6' fill='${motifCol}' opacity='0.85'/><circle cx='39.5' cy='45' r='2.6' fill='${motifCol}' opacity='0.85'/><path d='M27.5 36.5L32 32L36.5 36.5L32 41Z' fill='${motifCol}' opacity='0.92'/>` : '';
                    return `<svg viewBox='0 0 64 64' class='w-10 h-10'><path d='M20 12L7 21L13 29L19 24V54H45V24L51 29L57 21L44 12H37C37 15.5 35 18 32 18C29 18 27 15.5 27 12H20Z' fill='${c.fill}' stroke='#0f172a' stroke-width='1.8'/>${motif}<path d='M27 12C27 16 29 19 32 19C35 19 37 16 37 12L34 8H30L27 12Z' fill='${collarCol}' stroke='${lineCol}' stroke-width='1.2'/><line x1='32' y1='19' x2='32' y2='54' stroke='${lineCol}' stroke-width='1.4' stroke-dasharray='1 3'/><circle cx='32' cy='26' r='1.3' fill='#ffffff' stroke='${lineCol}' stroke-width='0.8'/><circle cx='32' cy='36' r='1.3' fill='#ffffff' stroke='${lineCol}' stroke-width='0.8'/><circle cx='32' cy='46' r='1.3' fill='#ffffff' stroke='${lineCol}' stroke-width='0.8'/></svg>`;
                },
                previewPantsSvg() {
                    const t = (this.form.bawahan || '').toLowerCase();
                    const isRok = t.includes('rok') || t.includes('skirt') || t.includes('adat') || t.includes('sarung');
                    const isJeans = t.includes('jeans') || t.includes('denim');
                    const isSport = t.includes('olahraga') || t.includes('training') || t.includes('jogger');
                    const c = this.detectColor(t, isJeans ? '#2b5b84' : '#334155');
                    if (isRok) {
                        return `<svg viewBox='0 0 64 64' class='w-10 h-10'><path d='M21 14H43L50 53H14L21 14Z' fill='${c.fill}' stroke='#0f172a' stroke-width='1.8'/><rect x='20' y='13' width='24' height='5' rx='1' fill='${c.accent}' stroke='#0f172a' stroke-width='1.2'/></svg>`;
                    }
                    if (isSport) {
                        return `<svg viewBox='0 0 64 64' class='w-10 h-10'><path d='M18 13H46L44 54H34L32 28L30 54H20L18 13Z' fill='${c.fill}' stroke='#0f172a' stroke-width='1.8'/><line x1='20.5' y1='18' x2='22' y2='53' stroke='#ffffff' stroke-width='2'/><line x1='43.5' y1='18' x2='42' y2='53' stroke='#ffffff' stroke-width='2'/></svg>`;
                    }
                    return `<svg viewBox='0 0 64 64' class='w-10 h-10'><path d='M18 13H46L44 54H34L32 28L30 54H20L18 13Z' fill='${c.fill}' stroke='#0f172a' stroke-width='1.8'/><path d='M18 13H46V18H18V13Z' fill='${c.accent}' stroke='#0f172a' stroke-width='1.2'/><rect x='29' y='14' width='6' height='3' rx='0.8' fill='#fbbf24' stroke='#0f172a' stroke-width='0.8'/></svg>`;
                },
                async submitForm() {
                    this.saving = true;
                    this.saveSuccessMsg = '';
                    this.saveErrorMsg = '';
                    try {
                        const formData = new FormData();
                        formData.append('_token', '{{ csrf_token() }}');
                        formData.append('nama_hari', this.form.hari);
                        formData.append('hari_kode', this.form.hari_kode);
                        formData.append('kategori', this.form.kategori || ((this.form.hari_kode >= 0 && this.form.hari_kode <= 6) ? 'harian' : 'khusus'));
                        formData.append('atasan', this.form.atasan);
                        formData.append('bawahan', this.form.bawahan);
                        formData.append('deskripsi', this.form.deskripsi || '');
                        formData.append('logo', this.form.logo || 'bps');
                        formData.append('is_aktif', '1');

                        const endpoint = this.form.id
                            ? ('{{ url('/admin/pakaian-dinas/update') }}/' + this.form.id)
                            : '{{ url('/admin/pakaian-dinas/store') }}';

                        const response = await fetch(endpoint, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            },
                            body: formData
                        });

                        const result = await response.json();
                        if (response.ok && result.success) {
                            this.saveSuccessMsg = result.message || 'Pakaian dinas berhasil disimpan!';
                            setTimeout(() => {
                                window.location.reload();
                            }, 700);
                        } else {
                            this.saveErrorMsg = result.message || 'Gagal menyimpan perubahan pakaian.';
                        }
                    } catch (err) {
                        this.saveErrorMsg = 'Gagal terhubung ke server atau terjadi error.';
                    } finally {
                        this.saving = false;
                    }
                }
             }" 
             class="lg:col-span-5 flex flex-col">
            <div class="relative overflow-hidden rounded-2xl border border-blue-400/30 transition-all duration-300 shadow-sm bg-gradient-to-br from-[#1e51db] via-[#1c4cd4] to-[#1643ba] text-white flex-1 flex flex-col justify-between">
                {{-- Top Accent Line --}}
                <div class="h-1.5 w-full {{ $todayDc['is_korpri'] ? 'bg-gradient-to-r from-blue-600 via-indigo-500 to-amber-500' : ($todayDc['is_jumat'] ? 'bg-gradient-to-r from-emerald-500 via-teal-400 to-blue-500' : 'bg-gradient-to-r from-blue-600 via-indigo-500 to-orange-500') }}"></div>

                <div class="p-4 sm:p-5 flex-1 flex flex-col">
                    {{-- Header Row --}}
                    <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-white/15 shrink-0">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-10 h-10 rounded-2xl flex items-center justify-center shrink-0 shadow-sm transition-transform hover:scale-105 {{ $todayDc['is_korpri'] ? 'bg-gradient-to-tr from-amber-500 to-yellow-400 text-blue-950 ring-2 ring-amber-300' : ($todayDc['is_jumat'] ? 'bg-gradient-to-tr from-emerald-500 to-teal-400 text-white shadow-emerald-500/20' : 'bg-gradient-to-tr from-blue-600 via-indigo-600 to-blue-700 text-white shadow-blue-500/20') }}" title="Ikon Resmi Pakaian Dinas BPS">
                                @if($todayDc['is_korpri'])
                                    <svg class="w-5 h-5 drop-shadow-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 21l-8-4.5v-9L12 3l8 4.5v9l-8 4.5zM12 8v8m-4-4h8" />
                                    </svg>
                                @elseif($todayDc['is_olahraga_now'])
                                    <svg class="w-5 h-5 drop-shadow-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                    </svg>
                                @else
                                    <svg class="w-5 h-5 drop-shadow-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 3h12l3 5-3 3-2-1v11H8V10L6 11 3 8l3-5z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3a3 3 0 0 0 6 0" />
                                    </svg>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h3 class="text-xs sm:text-sm font-black tracking-tight text-white">
                                        {{ $todayDc['tanggal_formatted'] }}
                                    </h3>
                                    @if($todayDc['is_korpri'])
                                        <span class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold uppercase tracking-wider bg-amber-400 text-blue-950 border border-amber-300 shadow-2xs">
                                            Wajib KORPRI
                                        </span>
                                    @elseif($todayDc['is_olahraga_now'])
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-extrabold uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300 animate-pulse">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                            Olahraga
                                        </span>
                                    @endif
                                </div>
                                <p class="text-[10.5px] text-blue-100 font-semibold mt-0.5">
                                    {{ $isWeekendDc ? 'Hari Libur / Akhir Pekan' : 'Pakaian Dinas BPS Hari Ini' }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            @if($canManagePakaian)
                                <button type="button" 
                                        @click="openModal('kelola')" 
                                        class="p-1.5 sm:px-2.5 sm:py-1 rounded-xl text-[11px] font-bold transition flex items-center gap-1 shadow-xs bg-amber-400 hover:bg-amber-300 text-blue-950 border border-amber-300 cursor-pointer"
                                        title="Kelola & Edit Pakaian Dinas">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    <span class="hidden sm:inline">Kelola</span>
                                </button>
                            @endif
                            <button type="button" 
                                    @click="openModal('jadwal')" 
                                    class="p-1.5 sm:px-2.5 sm:py-1 rounded-xl text-[11px] font-bold transition flex items-center gap-1 shadow-xs bg-white/15 hover:bg-white/25 text-white border border-white/25 backdrop-blur-sm cursor-pointer"
                                    title="Jadwal Lengkap Sepekan">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span class="hidden sm:inline">Jadwal</span>
                            </button>
                        </div>
                    </div>

                    {{-- Area Tengah: Akhir Pekan (Sabtu & Minggu = Tidak Ada Pakaian Dinas) vs Hari Kerja (Senin-Jumat) --}}
                    @if($isWeekendDc)
                        <div class="my-auto py-5 flex flex-col items-center justify-center text-center space-y-3">
                            <div class="w-14 h-14 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center text-white shadow-sm">
                                <svg class="w-7 h-7 text-sky-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div class="space-y-1 px-2">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-white/20 text-white border border-white/30">
                                    Tidak Ada Pakaian Dinas
                                </span>
                                <p class="text-xs sm:text-sm font-extrabold text-white pt-1">
                                    Hari {{ $todayDc['hari'] ?? 'Akhir Pekan' }} (Libur Kerja)
                                </p>
                                <p class="text-[11px] text-blue-100/90 leading-relaxed max-w-xs mx-auto">
                                    Ketentuan pakaian dinas pegawai BPS hanya berlaku pada hari kerja <strong>Senin s.d. Jumat</strong>.
                                </p>
                            </div>
                        </div>
                    @else
                    <div class="my-auto py-2.5 flex flex-col items-center justify-center space-y-3.5">
                        {{-- Dress Code: Tampilan Icon Baju, Celana, dan Atribut Khusus (Kampurui untuk Adat / Peci di atas Baju KORPRI) --}}
                        <div class="flex items-center justify-center gap-3.5 sm:gap-4">
                            @if(\App\Support\DressCodeHelper::isAdatDressCode($todayDc))
                                {{-- Icon Atribut Kampurui (Khusus Pakaian Adat Tradisional Sultra) --}}
                                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl flex items-center justify-center shrink-0 bg-white shadow-md border border-amber-300 p-2 overflow-hidden transition-transform hover:scale-105" title="Atribut Adat: Kampurui">
                                    {!! \App\Support\DressCodeHelper::renderKampuruiSvg('w-10 h-10 sm:w-11 sm:h-11') !!}
                                </div>
                            @endif
                            {{-- Icon Baju (Atasan — sudah termasuk Peci Hitam di atas baju bila KORPRI) --}}
                            <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl flex items-center justify-center shrink-0 bg-white shadow-md border border-white/60 p-2 overflow-hidden transition-transform hover:scale-105" title="Atasan: {{ $todayDc['atasan'] }}{{ !empty($todayDc['is_korpri']) ? ' (dengan Peci Hitam)' : '' }}">
                                {!! \App\Support\DressCodeHelper::renderShirtSvg($todayDc, 'w-10 h-10 sm:w-11 sm:h-11') !!}
                            </div>
                            {{-- Icon Celana (Bawahan) --}}
                            <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl flex items-center justify-center shrink-0 bg-white shadow-md border border-white/60 p-2 overflow-hidden transition-transform hover:scale-105" title="Bawahan: {{ $todayDc['bawahan'] }}">
                                {!! \App\Support\DressCodeHelper::renderPantsSvg($todayDc, 'w-10 h-10 sm:w-11 sm:h-11') !!}
                            </div>
                        </div>

                        {{-- Label Teks Pakaian Hari Ini (langsung menampilkan atasan & bawahan yang disimpan termasuk kustom) --}}
                        <div class="text-center px-2">
                            <p class="text-xs sm:text-sm font-extrabold text-white leading-snug">
                                {{ $todayDc['atasan'] }} <span class="text-blue-200 font-normal">&bull;</span> {{ $todayDc['bawahan'] }}
                            </p>
                            @if(!empty($todayDc['deskripsi']))
                                <p class="text-[11px] text-blue-100/90 mt-0.5 leading-snug">{{ $todayDc['deskripsi'] }}</p>
                            @endif
                        </div>

                        {{-- Special Condition Notes (Jarak pas & menyatu dengan ikon) --}}
                        <div class="w-full space-y-2">
                            {{-- Alert Khusus Hari Jumat --}}
                            @if($todayDc['is_jumat'])
                                <div class="p-2.5 sm:p-3 rounded-xl border flex items-start gap-2.5 text-xs shadow-2xs {{ $todayDc['is_olahraga_now'] ? 'bg-emerald-500/20 border-emerald-300/40 text-emerald-100' : 'bg-amber-400/20 border-amber-300/40 text-amber-100' }}">
                                    <div class="w-5 h-5 rounded-md flex items-center justify-center shrink-0 mt-0.5 {{ $todayDc['is_olahraga_now'] ? 'bg-emerald-600 text-white' : 'bg-amber-500 text-white' }}">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <div class="space-y-1 flex-1 min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <strong class="font-bold text-[11px] sm:text-xs">Ketentuan Jumat:</strong>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold shadow-xs border {{ $todayDc['is_olahraga_now'] ? 'bg-emerald-400 text-slate-950 border-emerald-300' : 'bg-amber-400 text-blue-950 border-amber-300' }}">
                                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                <span>07.30 - 10.00 WITA</span>
                                            </span>
                                        </div>
                                        <p class="text-[11px] leading-relaxed">
                                            Pagi bebas olahraga. Setelah pukul 10.00 WITA berganti seragam kerja <strong>atasan batik dan celana hitam</strong>.
                                        </p>
                                    </div>
                                </div>
                            @endif

                            {{-- Alert Peringatan Tanggal 17 / Hari Besar --}}
                            @if($todayDc['is_korpri'])
                                <div class="p-2.5 sm:p-3 rounded-xl bg-amber-400/20 border border-amber-300/50 backdrop-blur-sm text-white text-xs flex items-center gap-2.5 shadow-xs">
                                    <span class="relative flex h-4 w-4 shrink-0">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-80"></span>
                                        <span class="relative inline-flex rounded-full h-4 w-4 bg-amber-400 text-blue-950 font-black text-[10px] items-center justify-center shadow-xs">!</span>
                                    </span>
                                    <div class="flex-1 text-[11px] leading-snug">
                                        <strong class="font-extrabold text-amber-300">{{ $todayDc['badge_label'] ?? 'Hari Besar' }}:</strong>
                                        <span class="text-white/95 ml-1">Wajib mengenakan seragam <strong>Batik KORPRI</strong> lengkap.</span>
                                    </div>
                                </div>
                            @else
                                <div class="flex items-center gap-2 text-[11px] px-3 py-2 rounded-xl bg-white/95 text-slate-800 border border-white/40 shadow-xs">
                                    <div class="w-4 h-4 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-[10px] shrink-0" title="Pengingat">
                                        !
                                    </div>
                                    <span class="leading-snug">
                                        <strong class="text-blue-900">Pengingat:</strong> Wajib <strong>Batik KORPRI</strong> tiap <strong>tanggal 17</strong> & Hari Besar Nasional.
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>
                    @endif
                </div>
            </div>

        {{-- ========================================================
            MODAL POP-UP TERPADU: JADWAL & FORM KELOLA PAKAIAN DINAS
        ========================================================= --}}
        <div x-show="showPakaianModal" 
             x-cloak 
             class="fixed inset-0 z-50 overflow-y-auto" 
             style="display: none;">
            {{-- Backdrop --}}
            <div x-show="showPakaianModal"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="showPakaianModal = false"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>

            {{-- Dialog Panel --}}
            <div class="flex min-h-full items-center justify-center p-3 sm:p-4 text-center">
                <div x-show="showPakaianModal"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     @click.stop
                     class="w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white text-left align-middle shadow-2xl transition-all border border-gray-100">
                    
                    {{-- Modal Header with Tabs (Background Solid Navy Blue BPS #1e3a8a Anti-Pudar/Putih) --}}
                    <div class="px-5 py-3.5 flex items-center justify-between gap-3 flex-wrap shadow-md"
                         style="background-color: #1e3a8a !important; color: #ffffff !important; border-bottom: 2px solid #172554 !important;">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0"
                                 style="background-color: rgba(255, 255, 255, 0.18) !important; color: #ffffff !important;">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm sm:text-base font-bold tracking-tight" style="color: #ffffff !important;">Pakaian Dinas BPS</h3>
                                <p class="text-[10.5px]" style="color: #bfdbfe !important;">Panduan seragam harian &amp; formulir pengelolaan</p>
                            </div>
                        </div>

                        {{-- Tab Switcher in Header --}}
                        <div class="flex items-center gap-1.5">
                            <div class="inline-flex p-1 rounded-xl text-xs"
                                 style="background-color: rgba(15, 23, 42, 0.35) !important; border: 1px solid rgba(255, 255, 255, 0.25) !important;">
                                <button type="button" 
                                        @click="activePakaianTab = 'jadwal'"
                                        :style="activePakaianTab === 'jadwal' 
                                            ? 'background-color: #ffffff !important; color: #1e3a8a !important; font-weight: 800 !important; box-shadow: 0 1px 3px rgba(0,0,0,0.2) !important;' 
                                            : 'background-color: transparent !important; color: #e2e8f0 !important; font-weight: 600 !important;'"
                                        class="px-2.5 py-1 rounded-lg transition text-[11px] cursor-pointer flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                    <span>Jadwal Sepekan</span>
                                </button>
                                @if($canManagePakaian)
                                    <button type="button" 
                                            @click="openModal('kelola')"
                                            :style="activePakaianTab === 'kelola' 
                                                ? 'background-color: #f59e0b !important; color: #0f172a !important; font-weight: 800 !important; box-shadow: 0 1px 3px rgba(0,0,0,0.2) !important;' 
                                                : 'background-color: transparent !important; color: #e2e8f0 !important; font-weight: 600 !important;'"
                                            class="px-2.5 py-1 rounded-lg transition text-[11px] cursor-pointer flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        <span>Kelola / Edit</span>
                                    </button>
                                @endif
                            </div>
                            <button type="button" @click="showPakaianModal = false" 
                                    style="color: #ffffff !important;"
                                    class="p-1 rounded-lg hover:bg-white/15 transition cursor-pointer">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- TAB 1: JADWAL SEPEKAN --}}
                    <div x-show="activePakaianTab === 'jadwal'" class="p-5 space-y-3 max-h-[70vh] overflow-y-auto">
                        @foreach($dressCode['weekly_rules'] ?? [] as $rule)
                            @php
                                $isCurrentDay = ($todayDc['is_korpri'] && $rule['hari_kode'] === 17) || (!$todayDc['is_korpri'] && isset($rule['hari']) && $rule['hari'] === $todayDc['hari']);
                                
                                $ruleName = strtolower(trim($rule['hari'] ?? ''));
                                $badgeLetter = mb_strtoupper(mb_substr($rule['hari'] ?? 'P', 0, 1));
                                
                                if (str_contains($ruleName, 'senin')) {
                                    $bgBadgeColor = '#1e3a8a';
                                    $badgeLetter = 'S';
                                } elseif (str_contains($ruleName, 'selasa')) {
                                    $bgBadgeColor = '#0f172a';
                                    $badgeLetter = 'S';
                                } elseif (str_contains($ruleName, 'rabu')) {
                                    $bgBadgeColor = '#c2410c';
                                    $badgeLetter = 'R';
                                } elseif (str_contains($ruleName, 'kamis')) {
                                    $bgBadgeColor = '#78350f';
                                    $badgeLetter = 'K';
                                } elseif (str_contains($ruleName, 'jumat')) {
                                    $bgBadgeColor = '#065f46';
                                    $badgeLetter = 'J';
                                } elseif (str_contains($ruleName, 'korpri')) {
                                    $bgBadgeColor = '#1e3a8a';
                                    $badgeLetter = 'H';
                                } elseif (str_contains($ruleName, 'adat')) {
                                    $bgBadgeColor = '#881337';
                                    $badgeLetter = 'B';
                                } elseif (str_contains($ruleName, 'khusus') || str_contains($ruleName, 'lapangan')) {
                                    $bgBadgeColor = '#0f172a';
                                    $badgeLetter = 'P';
                                } else {
                                    $bgBadgeColor = (!empty($rule['dot_color']) && str_starts_with($rule['dot_color'], '#')) ? $rule['dot_color'] : '#1e3a8a';
                                }
                            @endphp
                            <div class="p-3.5 rounded-xl border transition flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $isCurrentDay ? 'bg-blue-50/70 border-blue-300 ring-2 ring-blue-500/20' : 'bg-gray-50/60 border-gray-200/80 hover:bg-gray-50' }}">
                                <div class="flex items-start gap-3">
                                    <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 mt-0.5 text-xs font-black text-white shadow-xs"
                                         style="background-color: {{ $bgBadgeColor }}; color: #ffffff;">
                                        {{ $badgeLetter }}
                                    </div>
                                    <div class="space-y-0.5">
                                        <div class="flex items-center gap-2">
                                            <h4 class="text-xs sm:text-sm font-bold text-gray-900">
                                                {{ $rule['hari'] }}
                                            </h4>
                                            @if($isCurrentDay)
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-blue-600 text-white">
                                                    Hari Ini
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-xs font-medium text-gray-700">
                                            <span class="font-bold text-blue-950">Atasan:</span> {{ $rule['atasan'] }} &bull; <span class="font-bold text-blue-950">Celana:</span> {{ $rule['bawahan'] }}
                                        </p>
                                        @if(!empty($rule['keterangan']) && $rule['hari_kode'] === 5)
                                            <p class="text-[10px] text-emerald-700 font-semibold bg-emerald-50 px-2 py-0.5 rounded-md inline-block mt-0.5">
                                                🏃 07.30 - 10.00 WITA: Bebas berolahraga (pakaian olahraga)
                                            </p>
                                        @elseif($rule['hari_kode'] === 17)
                                            <p class="text-[10px] text-amber-800 font-semibold bg-amber-50 px-2 py-0.5 rounded-md inline-block mt-0.5">
                                                🏛️ Tanggal 17, Hari Pahlawan (10 Nov), HUT KORPRI (29 Nov) & Hari Besar Nasional: Batik KORPRI + Peci Hitam
                                            </p>
                                        @elseif(\App\Support\DressCodeHelper::isAdatDressCode($rule))
                                            <p class="text-[10px] text-rose-800 font-semibold bg-rose-50 px-2 py-0.5 rounded-md inline-block mt-0.5 border border-rose-200">
                                                Atribut Wajib Adat Sultra: Kampurui (Ikat Kepala Adat)
                                            </p>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                                    @if(\App\Support\DressCodeHelper::isAdatDressCode($rule))
                                        {{-- Icon Kampurui (Atribut Adat Tradisional) --}}
                                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white border border-rose-200 p-1 flex items-center justify-center shadow-2xs" title="Atribut Adat: Kampurui">
                                            {!! \App\Support\DressCodeHelper::renderKampuruiSvg('w-6 h-6 sm:w-7 sm:h-7') !!}
                                        </div>
                                    @endif
                                    {{-- Icon Baju (Atasan — sudah dengan Peci di atas baju untuk KORPRI) --}}
                                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white border border-slate-200/90 p-1 flex items-center justify-center shadow-2xs" title="Atasan: {{ $rule['atasan'] }}">
                                        {!! \App\Support\DressCodeHelper::renderShirtSvg($rule, 'w-6 h-6 sm:w-7 sm:h-7') !!}
                                    </div>
                                    {{-- Icon Celana (Bawahan) --}}
                                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white border border-slate-200/90 p-1 flex items-center justify-center shadow-2xs" title="Bawahan: {{ $rule['bawahan'] }}">
                                        {!! \App\Support\DressCodeHelper::renderPantsSvg($rule, 'w-6 h-6 sm:w-7 sm:h-7') !!}
                                    </div>
                                    {{-- Quick Edit Button --}}
                                    @if($canManagePakaian)
                                        <button type="button" 
                                                @click="openModal('kelola', {{ $loop->index }})"
                                                class="px-2.5 py-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 text-[11px] font-bold transition flex items-center gap-1 cursor-pointer"
                                                title="Edit Pakaian {{ $rule['hari'] }}">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            <span>Edit</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- TAB 2: FORM KELOLA / EDIT PAKAIAN --}}
                    @if($canManagePakaian)
                    <div x-show="activePakaianTab === 'kelola'" class="p-4 sm:p-5 space-y-4 max-h-[72vh] overflow-y-auto">
                        {{-- Dropdown Pemilihan Hari / Ketentuan yang Ingin Diatur (Gambar 3 Diganti Dropdown) --}}
                        <div class="p-3.5 sm:p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-blue-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <span>Pilih Hari / Ketentuan yang Ingin Diatur:</span>
                                </label>
                                <span class="text-[11px] font-bold text-blue-900 bg-blue-50 px-2.5 py-0.5 rounded-lg border border-blue-200 shadow-2xs">
                                    Aktif: <span x-text="form.hari"></span>
                                </span>
                            </div>
                            
                            <select x-model.number="selectedDayIndex" 
                                    @change="selectDay(selectedDayIndex)"
                                    style="border: 1.5px solid #94a3b8 !important; background-color: #ffffff !important; color: #0f172a !important;"
                                    class="w-full text-xs font-bold rounded-xl p-2.5 sm:p-3 shadow-inner focus:outline-none focus:ring-2 focus:ring-blue-600 transition">
                                <template x-for="(d, idx) in days" :key="'day-opt-'+idx">
                                    <option :value="idx" 
                                            :selected="selectedDayIndex === idx"
                                            x-text="(d.hari_kode >= 1 && d.hari_kode <= 5 ? '📅 ' : '⭐ ') + d.hari + ' — [' + (d.atasan || '-') + ' / ' + (d.bawahan || '-') + ']'">
                                    </option>
                                </template>
                            </select>
                        </div>

                        {{-- Alert Feedback --}}
                        <div x-show="saveSuccessMsg" x-cloak class="p-3 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-xs font-bold flex items-center gap-2">
                            <svg class="w-4 h-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span x-text="saveSuccessMsg"></span>
                        </div>
                        <div x-show="saveErrorMsg" x-cloak class="p-3 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 text-xs font-bold flex items-center gap-2">
                            <svg class="w-4 h-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span x-text="saveErrorMsg"></span>
                        </div>

                        {{-- Form Inputs Berbentuk Card Nyata & Berwarna Jelas --}}
                        <form @submit.prevent="submitForm()" class="space-y-3.5">
                            <input type="hidden" x-model="form.id">
                            <input type="hidden" x-model="form.hari">
                            <input type="hidden" x-model="form.hari_kode">
                            <input type="hidden" x-model="form.logo">

                            {{-- Card 2: Pakaian Atasan (Dropdown Rekomendasi & Input Kustom) --}}
                            <div class="p-3.5 sm:p-4 rounded-2xl bg-blue-50/70 border border-blue-200 shadow-2xs space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <label class="text-xs font-bold text-blue-950 flex items-center gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                                        <span>Pakaian Atasan</span>
                                    </label>
                                    <span class="text-[10.5px] text-blue-800 font-medium">Pilih dari dropdown atau ketik</span>
                                </div>
                                
                                {{-- Dropdown Pilihan Atasan --}}
                                <div>
                                    <select @change="if($event.target.value === 'custom') {
                                                form.atasan = '';
                                                $nextTick(() => $refs.atasanCustomInput && $refs.atasanCustomInput.focus());
                                            } else if($event.target.value) { 
                                                form.atasan = $event.target.value; 
                                                if($event.target.value.includes('KORPRI')) form.logo = 'korpri';
                                                else if($event.target.value.includes('Olahraga')) form.logo = 'olahraga';
                                                else if($event.target.value.includes('Batik')) form.logo = 'batik';
                                                else if($event.target.value.includes('Kemeja')) form.logo = 'bps';
                                            }"
                                            style="border: 1.5px solid #94a3b8 !important; background-color: #ffffff !important; color: #0f172a !important;"
                                            class="w-full text-xs font-bold rounded-xl p-2.5 sm:p-3 shadow-inner focus:outline-none focus:ring-2 focus:ring-blue-500 transition mb-2">
                                        <option value="">-- Rekomendasi Dropdown Pakaian Atasan --</option>
                                        <option value="Kemeja Navy">Kemeja Navy</option>
                                        <option value="Kemeja Putih">Kemeja Putih</option>
                                        <option value="Kemeja Orange">Kemeja Orange</option>
                                        <option value="Batik Nusantara">Batik Nusantara</option>
                                        <option value="Batik Nusantara (Pagi Olahraga)">Batik Nusantara (Pagi Olahraga)</option>
                                        <option value="Batik KORPRI Lengkap">Batik KORPRI Lengkap</option>
                                        <option value="custom">Kustom / Ketik Manual Sendiri</option>
                                    </select>
                                </div>

                                <input type="text" 
                                       x-ref="atasanCustomInput"
                                       x-model="form.atasan" 
                                       placeholder="Ketik pakaian atasan (misal: Kemeja Merah, Kaos Hijau, Batik Biru, Jaket Hitam, dll)" 
                                       style="border: 1.5px solid #94a3b8 !important; background-color: #ffffff !important; color: #0f172a !important;"
                                       class="w-full text-xs font-bold rounded-xl p-2.5 sm:p-3 shadow-inner focus:outline-none focus:ring-2 focus:ring-blue-500 transition" 
                                       required>

                                {{-- Quick Presets Atasan --}}
                                <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
                                    <button type="button" @click="form.atasan = 'Kemeja Navy'; form.logo = 'bps'" 
                                            style="background-color: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Kemeja Navy</button>
                                    <button type="button" @click="form.atasan = 'Kemeja Putih'; form.logo = 'bps'" 
                                            style="background-color: #f8fafc; color: #334155; border: 1px solid #cbd5e1;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Kemeja Putih</button>
                                    <button type="button" @click="form.atasan = 'Kemeja Orange'; form.logo = 'bps'" 
                                            style="background-color: #fff7ed; color: #c2410c; border: 1px solid #fed7aa;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Kemeja Orange</button>
                                    <button type="button" @click="form.atasan = 'Batik Nusantara'; form.logo = 'batik'" 
                                            style="background-color: #fefce8; color: #854d0e; border: 1px solid #fef08a;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Batik Nusantara</button>
                                    <button type="button" @click="form.atasan = 'Batik Nusantara (Pagi Olahraga)'; form.logo = 'olahraga'" 
                                            style="background-color: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Batik + Olahraga</button>
                                    <button type="button" @click="form.atasan = 'Batik KORPRI Lengkap'; form.logo = 'korpri'" 
                                            style="background-color: #eef2ff; color: #3730a3; border: 1px solid #c7d2fe;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Batik KORPRI</button>
                                </div>
                            </div>

                            {{-- Card 3: Pakaian Bawahan / Celana (Dropdown Rekomendasi & Input Kustom) --}}
                            <div class="p-3.5 sm:p-4 rounded-2xl bg-amber-50/60 border border-amber-200 shadow-2xs space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <label class="text-xs font-bold text-amber-950 flex items-center gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full bg-amber-600"></span>
                                        <span>Pakaian Bawahan / Celana</span>
                                    </label>
                                    <span class="text-[10.5px] text-amber-800 font-medium">Pilih dari dropdown atau ketik</span>
                                </div>
                                
                                {{-- Dropdown Pilihan Bawahan --}}
                                <div>
                                    <select @change="if($event.target.value === 'custom') {
                                                form.bawahan = '';
                                                $nextTick(() => $refs.bawahanCustomInput && $refs.bawahanCustomInput.focus());
                                            } else if($event.target.value) {
                                                form.bawahan = $event.target.value;
                                            }"
                                            style="border: 1.5px solid #94a3b8 !important; background-color: #ffffff !important; color: #0f172a !important;"
                                            class="w-full text-xs font-bold rounded-xl p-2.5 sm:p-3 shadow-inner focus:outline-none focus:ring-2 focus:ring-amber-500 transition mb-2">
                                        <option value="">-- Rekomendasi Dropdown Pakaian Bawahan --</option>
                                        <option value="Celana Hitam">Celana Hitam</option>
                                        <option value="Celana Cream / Khaki">Celana Cream / Khaki</option>
                                        <option value="Celana Bebas Rapi">Celana Bebas Rapi</option>
                                        <option value="Celana Olahraga">Celana Olahraga</option>
                                        <option value="custom">Kustom / Ketik Manual Sendiri</option>
                                    </select>
                                </div>

                                <input type="text" 
                                       x-ref="bawahanCustomInput"
                                       x-model="form.bawahan" 
                                       placeholder="Contoh: Celana Hitam, Celana Jeans, Rok Navy, Celana Olahraga Abu, dll" 
                                       style="border: 1.5px solid #94a3b8 !important; background-color: #ffffff !important; color: #0f172a !important;"
                                       class="w-full text-xs font-bold rounded-xl p-2.5 sm:p-3 shadow-inner focus:outline-none focus:ring-2 focus:ring-amber-500 transition" 
                                       required>

                                {{-- Quick Presets Bawahan --}}
                                <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
                                    <button type="button" @click="form.bawahan = 'Celana Hitam'" 
                                            style="background-color: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Celana Hitam</button>
                                    <button type="button" @click="form.bawahan = 'Celana Cream / Khaki'" 
                                            style="background-color: #fefce8; color: #854d0e; border: 1px solid #fef08a;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Celana Cream / Khaki</button>
                                    <button type="button" @click="form.bawahan = 'Celana Bebas Rapi'" 
                                            style="background-color: #f8fafc; color: #334155; border: 1px solid #cbd5e1;"
                                            class="text-[11px] font-semibold px-2.5 py-1 rounded-lg transition hover:brightness-95 cursor-pointer">Celana Bebas Rapi</button>
                                </div>
                            </div>

                            {{-- Pratinjau Otomatis Ikon Atasan & Bawahan dari Ketikan Kustom --}}
                            <div class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-200 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-extrabold text-indigo-950">Pratinjau Ikon Otomatis</p>
                                    <p class="text-[11px] text-indigo-800/90 mt-0.5 truncate">
                                        Atasan: <strong x-text="form.atasan || '-'"></strong> &bull; Bawahan: <strong x-text="form.bawahan || '-'"></strong>
                                    </p>
                                    <p class="text-[10px] text-slate-500 mt-0.5">Ikon &amp; warna menyesuaikan ketikan Anda dan notifikasi akan terkirim ke seluruh pegawai saat disimpan.</p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <div class="w-12 h-12 rounded-xl bg-white border border-indigo-200 flex items-center justify-center shadow-2xs" title="Preview Atasan" x-html="previewShirtSvg()"></div>
                                    <div class="w-12 h-12 rounded-xl bg-white border border-indigo-200 flex items-center justify-center shadow-2xs" title="Preview Bawahan" x-html="previewPantsSvg()"></div>
                                </div>
                            </div>

                            {{-- Card 4: Catatan Tambahan (Card Terpisah) --}}
                            <div class="p-3.5 sm:p-4 rounded-2xl bg-slate-50 border border-slate-200 shadow-2xs space-y-2">
                                <label class="block text-xs font-bold text-slate-800">Catatan Tambahan / Jam Berlaku (Opsional)</label>
                                <textarea x-model="form.deskripsi" 
                                          rows="2" 
                                          placeholder="Contoh: Pagi 07.30 - 10.00 WITA bebas berolahraga; lanjut seragam kerja batik dan celana hitam..." 
                                          style="border: 1.5px solid #94a3b8 !important; background-color: #ffffff !important; color: #0f172a !important;"
                                          class="w-full text-xs font-semibold rounded-xl p-2.5 sm:p-3 shadow-inner focus:outline-none focus:ring-2 focus:ring-blue-500 transition"></textarea>
                            </div>

                            <div class="pt-2 flex items-center justify-end gap-2">
                                <button type="button" 
                                        @click="activePakaianTab = 'jadwal'" 
                                        class="px-4 py-2 rounded-xl border border-gray-200 text-gray-700 hover:bg-gray-100 text-xs font-bold transition cursor-pointer">
                                    Batal / Lihat Jadwal
                                </button>
                                <button type="submit" 
                                        :disabled="saving"
                                        class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 disabled:opacity-50 text-white text-xs font-bold transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                                    <svg x-show="saving" class="animate-spin w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                    <span x-text="saving ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                    @endif

                    {{-- Modal Footer --}}
                    <div class="px-5 py-3.5 bg-gray-50 border-t border-gray-100 flex items-center justify-between flex-wrap gap-2">
                        <span class="text-[11px] text-gray-500">
                            Ketentuan berpakaian dinas BPS Provinsi Sulawesi Tenggara
                        </span>
                        <div class="flex items-center gap-2">
                            @if($canManagePakaian)
                                <template x-if="activePakaianTab === 'jadwal'">
                                    <button type="button" 
                                            @click="openModal('kelola')" 
                                            class="px-3.5 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition shadow-xs flex items-center gap-1.5 cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        <span>Kelola / Edit Form</span>
                                    </button>
                                </template>
                            @endif
                            <button type="button" 
                                    @click="showPakaianModal = false" 
                                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow-xs cursor-pointer">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

        {{-- SISI KANAN: PAPAN NARASI & MAKLUMAT PELAYANAN BPS PROV. SULTRA --}}
        @php
            $narasiData = !empty($papanNarasi) && is_array($papanNarasi)
                ? $papanNarasi
                : (class_exists(\App\Support\PapanNarasiHelper::class) ? \App\Support\PapanNarasiHelper::get() : []);
            $canEditNarasi = isset($canEditPapanNarasi)
                ? (bool) $canEditPapanNarasi
                : (\App\Support\SsoAuth::user() && class_exists(\App\Support\PapanNarasiHelper::class) && \App\Support\PapanNarasiHelper::canEdit(\App\Support\SsoAuth::user()));
            $narasiEditorLabel = $papanNarasiEditorLabel ?? ($canEditNarasi && \App\Support\SsoAuth::user() && class_exists(\App\Support\PapanNarasiHelper::class)
                ? \App\Support\PapanNarasiHelper::editRoleLabel(\App\Support\SsoAuth::user())
                : '');
        @endphp
        <script type="application/json" id="papan-narasi-initial-data">{!! json_encode($narasiData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        <div x-data="{
                activeNarasiTab: 'kinerja',
                showNarasiModal: false,
                editNarasiTab: 'kinerja',
                savingNarasi: false,
                resettingNarasi: false,
                narasiError: '',
                narasi: {},
                form: {},
                berakhlakText: '',
                init() {
                    try {
                        const el = document.getElementById('papan-narasi-initial-data');
                        this.narasi = el ? JSON.parse(el.textContent || '{}') : {};
                    } catch (e) {
                        this.narasi = {};
                    }
                    this.syncFormFromNarasi();
                },
                syncFormFromNarasi() {
                    this.form = Object.assign({}, this.narasi);
                    const items = Array.isArray(this.narasi.berakhlak_items) ? this.narasi.berakhlak_items : [];
                    this.berakhlakText = items.join('\n');
                },
                openNarasiEditor(tab = null) {
                    this.syncFormFromNarasi();
                    this.editNarasiTab = tab || this.activeNarasiTab || 'kinerja';
                    this.narasiError = '';
                    this.showNarasiModal = true;
                },
                async saveNarasi() {
                    if (this.savingNarasi) return;
                    this.savingNarasi = true;
                    this.narasiError = '';
                    try {
                        const payload = Object.assign({}, this.form, {
                            berakhlak_items: this.berakhlakText
                        });
                        const res = await fetch('{{ route('dashboard.papan_narasi.update') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify(payload)
                        });
                        const json = await res.json();
                        if (!res.ok || !json.success) {
                            this.narasiError = json.message || 'Gagal menyimpan perubahan Papan Narasi.';
                            return;
                        }
                        if (json.data) {
                            this.narasi = json.data;
                            this.syncFormFromNarasi();
                        }
                        this.showNarasiModal = false;
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Papan Narasi Diperbarui',
                                text: json.message || 'Perubahan Papan Narasi telah disimpan.',
                                timer: 2200,
                                showConfirmButton: false
                            });
                        }
                    } catch (err) {
                        this.narasiError = 'Terjadi kesalahan jaringan saat menyimpan Papan Narasi.';
                    } finally {
                        this.savingNarasi = false;
                    }
                },
                async resetNarasiDefault() {
                    if (this.resettingNarasi) return;
                    let confirmed = false;
                    if (typeof Swal !== 'undefined') {
                        const r = await Swal.fire({
                            icon: 'warning',
                            title: 'Reset ke Konten Default?',
                            text: 'Seluruh isi Papan Narasi, Maklumat, dan Core Values akan dikembalikan ke teks bawaan sistem.',
                            showCancelButton: true,
                            confirmButtonText: 'Ya, Reset Default',
                            cancelButtonText: 'Batal',
                            confirmButtonColor: '#dc2626'
                        });
                        confirmed = !!r.isConfirmed;
                    } else {
                        confirmed = window.confirm('Kembalikan seluruh isi Papan Narasi ke teks bawaan sistem?');
                    }
                    if (!confirmed) return;

                    this.resettingNarasi = true;
                    this.narasiError = '';
                    try {
                        const res = await fetch('{{ route('dashboard.papan_narasi.reset') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({})
                        });
                        const json = await res.json();
                        if (!res.ok || !json.success) {
                            this.narasiError = json.message || 'Gagal mereset Papan Narasi.';
                            return;
                        }
                        if (json.data) {
                            this.narasi = json.data;
                            this.syncFormFromNarasi();
                        }
                        this.showNarasiModal = false;
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil Direset',
                                text: json.message || 'Papan Narasi dikembalikan ke teks bawaan.',
                                timer: 2200,
                                showConfirmButton: false
                            });
                        }
                    } catch (err) {
                        this.narasiError = 'Terjadi kesalahan jaringan saat mereset Papan Narasi.';
                    } finally {
                        this.resettingNarasi = false;
                    }
                }
            }"
            class="{{ $todayDc ? 'lg:col-span-7' : 'lg:col-span-12' }} flex flex-col">
            <div class="w-full bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden flex-1 flex flex-col justify-between">
                <div>
                    {{-- Header Tab Bar --}}
                    <div class="px-4 sm:px-5 py-3 bg-slate-50/90 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold text-xs shadow-xs shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs sm:text-sm font-extrabold text-slate-800 tracking-tight truncate" x-text="narasi.judul_papan || 'Papan Narasi & Maklumat Pelayanan'">
                                    {{ $narasiData['judul_papan'] ?? 'Papan Narasi & Maklumat Pelayanan' }}
                                </h3>
                                <p class="text-[10px] sm:text-[10.5px] text-slate-500 truncate" x-text="narasi.subjudul_papan || 'BPS Provinsi Sulawesi Tenggara'">
                                    {{ $narasiData['subjudul_papan'] ?? 'BPS Provinsi Sulawesi Tenggara' }}
                                </p>
                            </div>
                        </div>

                        {{-- Tab Selectors + Tombol Edit (Khusus Super Admin, Kepala BPS, Pegawai Madya, & Tim Bagian Umum) --}}
                        <div class="flex items-center gap-1.5 flex-wrap shrink-0 self-start sm:self-auto">
                            <div class="flex items-center gap-1 p-1 bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                                <button type="button" 
                                        @click="activeNarasiTab = 'kinerja'"
                                        :class="activeNarasiTab === 'kinerja' ? 'bg-blue-600 text-white font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium'"
                                        class="px-2.5 py-1 rounded-lg text-xs transition cursor-pointer">
                                    Narasi Kinerja
                                </button>
                                <button type="button" 
                                        @click="activeNarasiTab = 'maklumat'"
                                        :class="activeNarasiTab === 'maklumat' ? 'bg-blue-600 text-white font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium'"
                                        class="px-2.5 py-1 rounded-lg text-xs transition cursor-pointer">
                                    Maklumat
                                </button>
                                <button type="button" 
                                        @click="activeNarasiTab = 'berakhlak'"
                                        :class="activeNarasiTab === 'berakhlak' ? 'bg-blue-600 text-white font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium'"
                                        class="px-2.5 py-1 rounded-lg text-xs transition cursor-pointer">
                                    Core Values
                                </button>
                            </div>
                            @if($canEditNarasi)
                                <button type="button"
                                        @click="openNarasiEditor(activeNarasiTab)"
                                        title="Edit Papan Narasi ({{ $narasiEditorLabel }})"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition shadow-2xs cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    <span>Edit</span>
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Tab Content --}}
                    <div class="p-4 sm:p-5">
                        {{-- Tab 1: Narasi Kinerja & Fokus Kerja --}}
                        <div x-show="activeNarasiTab === 'kinerja'" class="space-y-3">
                            <div class="flex items-start gap-2.5">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wide bg-blue-50 text-blue-700 border border-blue-200 shrink-0 mt-0.5"
                                      x-text="narasi.visi_badge || 'Visi BPS'">
                                    {{ $narasiData['visi_badge'] ?? 'Visi BPS' }}
                                </span>
                                <p class="text-xs sm:text-[12.5px] text-slate-700 leading-relaxed font-medium">
                                    <strong x-text="narasi.visi_judul || ''">{{ $narasiData['visi_judul'] ?? '' }}</strong>
                                    <span x-text="' ' + (narasi.visi_teks || '')"> {{ $narasiData['visi_teks'] ?? '' }}</span>
                                </p>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-2 border-t border-slate-100 text-xs">
                                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70">
                                    <span class="text-[10px] text-slate-400 font-bold uppercase block" x-text="narasi.kartu_1_label || 'Fokus Layanan'">{{ $narasiData['kartu_1_label'] ?? 'Fokus Layanan' }}</span>
                                    <strong class="text-slate-800 text-[11.5px] mt-0.5 block truncate" x-text="narasi.kartu_1_judul || 'PST Terpadu'">{{ $narasiData['kartu_1_judul'] ?? 'PST Terpadu' }}</strong>
                                    <p class="text-[10.5px] text-slate-500 mt-0.5 leading-relaxed" x-text="narasi.kartu_1_teks || ''">{{ $narasiData['kartu_1_teks'] ?? '' }}</p>
                                </div>
                                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70">
                                    <span class="text-[10px] text-slate-400 font-bold uppercase block" x-text="narasi.kartu_2_label || 'Satu Data Indonesia'">{{ $narasiData['kartu_2_label'] ?? 'Satu Data Indonesia' }}</span>
                                    <strong class="text-slate-800 text-[11.5px] mt-0.5 block truncate" x-text="narasi.kartu_2_judul || 'Metadata & Sektoral'">{{ $narasiData['kartu_2_judul'] ?? 'Metadata & Sektoral' }}</strong>
                                    <p class="text-[10.5px] text-slate-500 mt-0.5 leading-relaxed" x-text="narasi.kartu_2_teks || ''">{{ $narasiData['kartu_2_teks'] ?? '' }}</p>
                                </div>
                                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70">
                                    <span class="text-[10px] text-slate-400 font-bold uppercase block" x-text="narasi.kartu_3_label || 'Disiplin Administrasi'">{{ $narasiData['kartu_3_label'] ?? 'Disiplin Administrasi' }}</span>
                                    <strong class="text-slate-800 text-[11.5px] mt-0.5 block truncate" x-text="narasi.kartu_3_judul || 'Notulen & SPJ Tepat'">{{ $narasiData['kartu_3_judul'] ?? 'Notulen & SPJ Tepat' }}</strong>
                                    <p class="text-[10.5px] text-slate-500 mt-0.5 leading-relaxed" x-text="narasi.kartu_3_teks || ''">{{ $narasiData['kartu_3_teks'] ?? '' }}</p>
                                </div>
                            </div>
                        </div>

                        {{-- Tab 2: Maklumat Pelayanan PST BPS --}}
                        <div x-show="activeNarasiTab === 'maklumat'" style="display: none;" class="space-y-3">
                            <div class="p-3.5 sm:p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 text-emerald-950">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                    <strong class="text-xs sm:text-sm font-bold uppercase tracking-wide text-emerald-900" x-text="narasi.maklumat_judul || 'Maklumat Pelayanan BPS Prov. Sultra:'">
                                        {{ $narasiData['maklumat_judul'] ?? 'Maklumat Pelayanan BPS Prov. Sultra:' }}
                                    </strong>
                                </div>
                                <p class="text-xs sm:text-[12px] leading-relaxed text-emerald-900/90 italic" x-text="narasi.maklumat_teks || ''">
                                    {{ $narasiData['maklumat_teks'] ?? '' }}
                                </p>
                            </div>
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500 pt-0.5">
                                <span>📍 <span x-text="narasi.maklumat_lokasi || 'Ruang Pelayanan Statistik Terpadu (PST) Lantai 1 BPS Prov Sultra'">{{ $narasiData['maklumat_lokasi'] ?? 'Ruang Pelayanan Statistik Terpadu (PST) Lantai 1 BPS Prov Sultra' }}</span></span>
                                <a href="{{ url('/admin/simpati/jadwal', [], false) }}" class="text-blue-600 hover:underline font-bold text-[11px] inline-flex items-center gap-1">
                                    <span>Lihat Jadwal Piket Petugas PST Hari Ini</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        </div>

                        {{-- Tab 3: Core Values ASN BerAKHLAK & Nilai Inti BPS --}}
                        <div x-show="activeNarasiTab === 'berakhlak'" style="display: none;" class="space-y-3">
                            <div class="flex items-start gap-2.5">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wide bg-indigo-50 text-indigo-700 border border-indigo-200 shrink-0 mt-0.5"
                                      x-text="narasi.nilai_badge || 'Nilai Inti'">
                                    {{ $narasiData['nilai_badge'] ?? 'Nilai Inti' }}
                                </span>
                                <p class="text-xs sm:text-[12.5px] text-slate-700 leading-relaxed font-medium" x-text="narasi.nilai_teks || ''">
                                    {{ $narasiData['nilai_teks'] ?? '' }}
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-1.5 pt-1">
                                <template x-for="(val, idx) in (narasi.berakhlak_items || [])" :key="idx">
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-800 border border-slate-200" x-text="val"></span>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Footer Info Pembaruan Terakhir (muncul bila pernah diedit) --}}
                <div x-show="narasi.updated_by_name" style="display: none;"
                     class="px-4 sm:px-5 py-2 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between gap-2 text-[10.5px] text-slate-400">
                    <span>Diperbarui oleh <strong class="text-slate-600" x-text="narasi.updated_by_name"></strong></span>
                    <span x-text="narasi.updated_at_label || ''"></span>
                </div>
            </div>

            {{-- MODAL EDITOR PAPAN NARASI (Super Admin, Kepala BPS, Pegawai Madya, Tim Bagian Umum) --}}
            @if($canEditNarasi)
            <div x-show="showNarasiModal"
                 x-cloak
                 style="display: none;"
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
                 @keydown.escape.window="showNarasiModal = false">
                <div @click.away="showNarasiModal = false"
                     class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
                    {{-- Header Modal --}}
                    <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-sm sm:text-base font-extrabold text-slate-800">Edit Papan Narasi &amp; Maklumat</h3>
                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-bold">
                                    Akses: {{ $narasiEditorLabel }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">Perubahan langsung tampil di Dashboard seluruh pegawai BPS Provinsi Sulawesi Tenggara.</p>
                        </div>
                        <button type="button" @click="showNarasiModal = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    {{-- Sub-tab Editor --}}
                    <div class="px-5 pt-3 pb-2 bg-white border-b border-slate-100 flex items-center gap-1.5 flex-wrap">
                        <button type="button" @click="editNarasiTab = 'kinerja'"
                                :class="editNarasiTab === 'kinerja' ? 'bg-blue-600 text-white font-bold shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 font-semibold'"
                                class="px-3 py-1.5 rounded-xl text-xs transition cursor-pointer">
                            1. Narasi Kinerja &amp; Fokus
                        </button>
                        <button type="button" @click="editNarasiTab = 'maklumat'"
                                :class="editNarasiTab === 'maklumat' ? 'bg-emerald-600 text-white font-bold shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 font-semibold'"
                                class="px-3 py-1.5 rounded-xl text-xs transition cursor-pointer">
                            2. Maklumat Pelayanan
                        </button>
                        <button type="button" @click="editNarasiTab = 'berakhlak'"
                                :class="editNarasiTab === 'berakhlak' ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 font-semibold'"
                                class="px-3 py-1.5 rounded-xl text-xs transition cursor-pointer">
                            3. Core Values
                        </button>
                    </div>

                    {{-- Body Modal --}}
                    <div class="p-5 overflow-y-auto space-y-4 flex-1">
                        <div x-show="narasiError" style="display: none;"
                             class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700"
                             x-text="narasiError"></div>

                        {{-- Editor Tab 1: Narasi Kinerja --}}
                        <div x-show="editNarasiTab === 'kinerja'" class="space-y-3.5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Judul Papan</label>
                                    <input type="text" x-model="form.judul_papan" maxlength="120"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Subjudul</label>
                                    <input type="text" x-model="form.subjudul_papan" maxlength="120"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Badge Utama</label>
                                    <input type="text" x-model="form.visi_badge" maxlength="40"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Kutipan / Judul Narasi (Tebal)</label>
                                    <input type="text" x-model="form.visi_judul" maxlength="240"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Isi Narasi / Arahan Kinerja</label>
                                <textarea x-model="form.visi_teks" rows="3" maxlength="1500"
                                          class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
                            </div>

                            <div class="pt-2 border-t border-slate-100 space-y-3">
                                <p class="text-[11px] font-extrabold text-slate-700 uppercase tracking-wide">3 Kartu Fokus Kerja (Bagian Bawah)</p>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                                        <span class="text-[10px] font-extrabold text-blue-700 uppercase">Kartu 1</span>
                                        <input type="text" x-model="form.kartu_1_label" placeholder="Label kecil" maxlength="60"
                                               class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs bg-white">
                                        <input type="text" x-model="form.kartu_1_judul" placeholder="Judul kartu" maxlength="80"
                                               class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold bg-white">
                                        <textarea x-model="form.kartu_1_teks" rows="2" placeholder="Deskripsi singkat" maxlength="400"
                                                  class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs bg-white"></textarea>
                                    </div>
                                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                                        <span class="text-[10px] font-extrabold text-blue-700 uppercase">Kartu 2</span>
                                        <input type="text" x-model="form.kartu_2_label" placeholder="Label kecil" maxlength="60"
                                               class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs bg-white">
                                        <input type="text" x-model="form.kartu_2_judul" placeholder="Judul kartu" maxlength="80"
                                               class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold bg-white">
                                        <textarea x-model="form.kartu_2_teks" rows="2" placeholder="Deskripsi singkat" maxlength="400"
                                                  class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs bg-white"></textarea>
                                    </div>
                                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                                        <span class="text-[10px] font-extrabold text-blue-700 uppercase">Kartu 3</span>
                                        <input type="text" x-model="form.kartu_3_label" placeholder="Label kecil" maxlength="60"
                                               class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs bg-white">
                                        <input type="text" x-model="form.kartu_3_judul" placeholder="Judul kartu" maxlength="80"
                                               class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold bg-white">
                                        <textarea x-model="form.kartu_3_teks" rows="2" placeholder="Deskripsi singkat" maxlength="400"
                                                  class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs bg-white"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Editor Tab 2: Maklumat Pelayanan --}}
                        <div x-show="editNarasiTab === 'maklumat'" style="display: none;" class="space-y-3.5">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Judul Maklumat</label>
                                <input type="text" x-model="form.maklumat_judul" maxlength="150"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Isi Maklumat Pelayanan</label>
                                <textarea x-model="form.maklumat_teks" rows="4" maxlength="1500"
                                          class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"></textarea>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Lokasi Layanan (Footer Maklumat)</label>
                                <input type="text" x-model="form.maklumat_lokasi" maxlength="200"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                            </div>
                        </div>

                        {{-- Editor Tab 3: Core Values --}}
                        <div x-show="editNarasiTab === 'berakhlak'" style="display: none;" class="space-y-3.5">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Badge Nilai Inti</label>
                                <input type="text" x-model="form.nilai_badge" maxlength="40"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Paragraf Pengantar Core Values</label>
                                <textarea x-model="form.nilai_teks" rows="3" maxlength="800"
                                          class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"></textarea>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Daftar Nilai / Tag (1 item per baris)</label>
                                <textarea x-model="berakhlakText" rows="5" placeholder="Berorientasi Pelayanan&#10;Akuntabel&#10;Kompeten"
                                          class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"></textarea>
                                <p class="text-[10.5px] text-slate-400 mt-1">Setiap baris akan ditampilkan sebagai lencana (maksimal 14 item).</p>
                            </div>
                        </div>
                    </div>

                    {{-- Footer Modal --}}
                    <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2">
                        <button type="button"
                                @click="resetNarasiDefault()"
                                :disabled="resettingNarasi || savingNarasi"
                                class="px-3 py-2 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold transition cursor-pointer disabled:opacity-50">
                            <span x-text="resettingNarasi ? 'Mereset...' : 'Reset Default'">Reset Default</span>
                        </button>
                        <div class="flex items-center gap-2">
                            <button type="button"
                                    @click="showNarasiModal = false"
                                    class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold transition cursor-pointer">
                                Batal
                            </button>
                            <button type="button"
                                    @click="saveNarasi()"
                                    :disabled="savingNarasi"
                                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition cursor-pointer disabled:opacity-50">
                                <span x-text="savingNarasi ? 'Menyimpan...' : 'Simpan Perubahan'">Simpan Perubahan</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>

