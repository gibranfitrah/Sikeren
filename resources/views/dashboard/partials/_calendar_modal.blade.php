{{-- POP-UP MODAL DETAIL EVENT KALENDER --}}

<div id="calendarEventModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">

    <!-- Backdrop Blur -->

    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity" onclick="closeCalendarModal()"></div>



    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">

        <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-gray-100">

            <!-- Header Modal -->

            <div id="modalHeaderBg" class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-4 flex items-center justify-between text-white">

                <div class="flex items-center gap-2.5">

                    <div id="modalEventIcon" class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">

                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>

                    </div>

                    <div>

                        <span id="modalEventBadge" class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded bg-white/20 text-white">Kegiatan</span>

                        <h3 class="text-sm font-bold leading-6 text-white truncate max-w-[280px] sm:max-w-[340px]" id="modalEventTitle">Detail Agenda</h3>

                    </div>

                </div>

                <button type="button" onclick="closeCalendarModal()" class="text-white/80 hover:text-white rounded-lg p-1 transition focus:outline-none">

                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>

                </button>

            </div>



            <!-- Body Modal -->

            <div class="p-6 space-y-4 text-xs">

                <!-- Agenda / Nama Acara Lengkap -->

                <div class="bg-gray-50 rounded-xl p-3.5 border border-gray-100">

                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Nama Agenda / Acara</p>

                    <p class="text-sm font-bold text-gray-900 leading-snug" id="modalEventAgenda">-</p>

                </div>



                <!-- Info Grid: Waktu, Lokasi, PJ, Tim, Status -->

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

                    <div class="bg-gray-50/70 p-3 rounded-xl border border-gray-100">

                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Tanggal & Jadwal</p>

                        <p class="font-bold text-gray-800" id="modalEventDate">-</p>

                        <p class="text-gray-500 font-medium mt-0.5" id="modalEventTime">-</p>

                    </div>



                    <div class="bg-gray-50/70 p-3 rounded-xl border border-gray-100">

                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Tempat / Ruangan</p>

                        <p class="font-bold text-gray-800 truncate" id="modalEventPlace">-</p>

                    </div>



                    <div class="bg-gray-50/70 p-3 rounded-xl border border-gray-100">

                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Penanggung Jawab (PJ)</p>

                        <p class="font-bold text-gray-800 truncate" id="modalEventPj">-</p>

                    </div>



                    <div class="bg-gray-50/70 p-3 rounded-xl border border-gray-100">

                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Tim / Fungsi</p>

                        <p class="font-bold text-gray-800 truncate" id="modalEventTim">-</p>

                    </div>

                    <div class="bg-amber-50/70 p-3 rounded-xl border border-amber-200">

                        <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700 mb-1">Ditunjuk Oleh (PJ)</p>

                        <p class="font-bold text-amber-950 truncate" id="modalEventAssigner">-</p>

                    </div>

                    <div class="bg-gray-50/70 p-3 rounded-xl border border-gray-100">

                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Dibuat Oleh</p>

                        <p class="font-bold text-gray-800 truncate" id="modalEventCreator">-</p>

                    </div>

                </div>



                <!-- Status Pelaksanaan -->

                <div class="flex items-center justify-between px-3.5 py-2.5 bg-blue-50/60 rounded-xl border border-blue-100">

                    <span class="font-medium text-blue-900">Status Pelaksanaan</span>

                    <span id="modalEventStatus" class="font-bold text-blue-700 bg-white px-2.5 py-0.5 rounded-lg border border-blue-200 shadow-2xs">-</span>

                </div>

            </div>



            <!-- Footer Modal -->

            <div class="bg-gray-50 px-6 py-3.5 flex items-center justify-end gap-2.5 border-t border-gray-100">

                <button type="button" onclick="closeCalendarModal()" class="px-4 py-2 bg-white hover:bg-gray-100 border border-gray-200 text-gray-700 text-xs font-semibold rounded-xl transition">

                    Tutup

                </button>

                <a id="modalEventLink" href="#" class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition">

                    <span>Buka Detail Kegiatan</span>

                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>

                </a>

            </div>

        </div>

    </div>

</div>

