<div x-data="cineTixSeatTransition()" x-init="init()" class="relative w-full">
    <style>
        :root {
            --cinema-ease: cubic-bezier(0.22, 1, 0.36, 1);
            --dive-ease: cubic-bezier(0.32, 0.72, 0, 1);
            --mint: #4ADE80;
            --mint-glow: rgba(74, 222, 128, 0.45);
            --origin-x: 50%;
            --origin-y: 45%;
        }

        .cinetix-3d-viewport {
            position: relative;
            width: 100%;
            min-height: 760px;
            perspective: 920px;
            perspective-origin: 50% 42%;
            transform-style: preserve-3d;
            overflow: hidden;
            border-radius: 28px;
            border: 1px solid rgba(255, 255, 255, 0.12);
            background: #09080A;
        }

        /* Layer 1: Peta Kursi 2D */
        .cinetix-2d-layer {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transform-style: preserve-3d;
            transform-origin: var(--origin-x) var(--origin-y);
            transition:
                transform 0.92s var(--dive-ease),
                opacity 0.7s var(--dive-ease),
                filter 0.72s var(--dive-ease);
            z-index: 20;
            background: radial-gradient(circle at 50% 8%, rgba(251, 191, 36, 0.06), #09080A 65%);
        }

        .cinetix-2d-layer.is-diving {
            transform: translate3d(0px, 90px, 320px) rotateX(65deg) scale(2.25);
            opacity: 0;
            filter: blur(2px);
            pointer-events: none;
        }

        .cinetix-screen-arc {
            filter: drop-shadow(0 6px 20px rgba(251, 191, 36, 0.35));
            transition: transform 0.9s var(--dive-ease), opacity 0.7s ease;
        }

        .cinetix-2d-layer.is-diving .cinetix-screen-arc {
            transform: translateY(-22px) scaleX(1.3);
            opacity: 0.2;
        }

        /* Tombol Kursi */
        .cinetix-seat-btn {
            position: relative;
            aspect-ratio: 1 / 0.92;
            border-radius: 7px;
            background: linear-gradient(180deg, #4B171D 0%, #2C0C10 100%);
            border: 1px solid rgba(225, 95, 110, 0.25);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.09);
            transition: transform 0.25s var(--cinema-ease), background 0.25s ease, box-shadow 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.75);
            cursor: pointer;
            user-select: none;
        }

        .cinetix-seat-btn:hover:not(:disabled) {
            transform: translateY(-2px) scale(1.07);
            border-color: rgba(251, 191, 36, 0.65);
            color: #ffffff;
        }

        .cinetix-seat-btn.is-vip {
            border-radius: 9px;
            background: linear-gradient(180deg, #5E1D27 0%, #370E14 100%);
            border-color: rgba(245, 158, 11, 0.4);
        }

        .cinetix-seat-btn.is-occupied {
            background: #1A181D;
            border-color: rgba(255, 255, 255, 0.05);
            color: transparent;
            cursor: not-allowed;
            opacity: 0.45;
        }

        .cinetix-seat-btn.is-selected {
            background: linear-gradient(180deg, #86EFAC 0%, #4ADE80 100%);
            border-color: #DCFCE7;
            color: #052E16;
            transform: translateZ(12px) scale(1.1);
            box-shadow: 0 0 20px var(--mint-glow), 0 0 0 3px rgba(74, 222, 128, 0.25);
            z-index: 10;
        }

        /* Layer 2: Tampilan Perspektif 3D */
        .cinetix-3d-layer {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            background: #070608;
            opacity: 0;
            transform: scale(0.65) translateZ(-240px);
            pointer-events: none;
            transition: transform 0.92s var(--dive-ease), opacity 0.75s var(--dive-ease);
            z-index: 10;
        }

        .cinetix-3d-layer.is-active {
            opacity: 1;
            transform: scale(1) translateZ(0px);
            pointer-events: auto;
            z-index: 30;
        }

        .cinetix-theater-stage {
            position: relative;
            width: 100%;
            height: 58%;
            perspective: 720px;
            perspective-origin: 50% 45%;
            overflow: hidden;
            background: radial-gradient(ellipse at 50% 34%, #2B211A 0%, #090708 76%);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .cinetix-screen-3d {
            position: relative;
            width: 88%;
            aspect-ratio: 2.15 / 1;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 0 80px rgba(251, 191, 36, 0.25), 0 24px 55px rgba(0, 0, 0, 0.9);
            border: 1.5px solid rgba(254, 243, 199, 0.25);
            transition: transform 0.65s var(--cinema-ease);
        }

        .cinetix-foreground-seats {
            position: absolute;
            bottom: -14px;
            left: -8%;
            right: -8%;
            height: 78px;
            display: flex;
            justify-content: center;
            gap: 14px;
            pointer-events: none;
            transform: translateY(70px) scale(1.12);
            opacity: 0;
            transition: transform 0.85s var(--dive-ease) 0.1s, opacity 0.6s ease 0.1s;
            z-index: 15;
        }

        .cinetix-3d-layer.is-active .cinetix-foreground-seats.has-front-row {
            transform: translateY(0px) scale(1);
            opacity: 1;
        }

        .cinetix-headrest {
            width: 44%;
            height: 100%;
            border-radius: 24px 24px 0 0;
            background: linear-gradient(180deg, #A31D1D 0%, #5B0D0D 48%, #1C0404 100%);
            box-shadow: inset 0 2px 7px rgba(255, 175, 175, 0.3), 0 -10px 28px rgba(0, 0, 0, 0.82);
        }

        .cinetix-detail-sheet {
            position: relative;
            flex: 1;
            margin-top: -22px;
            border-radius: 28px 28px 0 0;
            background: linear-gradient(180deg, rgba(24, 21, 24, 0.98) 0%, #0F0D10 100%);
            border-top: 1px solid rgba(255, 255, 255, 0.12);
            padding: 14px 20px 22px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            z-index: 25;
            transform: translateY(42px);
            opacity: 0;
            transition: transform 0.75s var(--dive-ease) 0.12s, opacity 0.55s ease 0.12s;
        }

        .cinetix-3d-layer.is-active .cinetix-detail-sheet {
            transform: translateY(0);
            opacity: 1;
        }

        .cinetix-mini-dot {
            width: 5px;
            height: 5px;
            border-radius: 1.5px;
            transition: transform 0.2s ease, background-color 0.2s ease;
        }
    </style>

    <div class="cinetix-3d-viewport" id="cinetix-viewport">
        <!-- LAYER 1: DENAH KURSI 2D -->
        <section class="cinetix-2d-layer" :class="{ 'is-diving': is3DMode }">
            <div class="px-5 pt-4 pb-2 text-center">
                <p class="text-xs font-semibold text-amber-400 tracking-wide">
                    {{ $showtime->film->title ?? 'Film Bioskop' }} • {{ $showtime->studio->name ?? 'Studio' }}
                </p>
                <p class="text-[11px] text-zinc-400 mt-0.5">
                    Ketuk kursi untuk melihat sudut pandang 3D dari kursi tersebut
                </p>

                <!-- Layar Bioskop Melengkung -->
                <div class="relative w-full pt-3 pb-1 flex flex-col items-center">
                    <svg viewBox="0 0 360 34" class="w-full max-w-[360px] h-7 overflow-visible cinetix-screen-arc">
                        <defs>
                            <linearGradient id="cineArcGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="rgba(251,191,36,0.1)" />
                                <stop offset="50%" stop-color="rgba(251,191,36,0.95)" />
                                <stop offset="100%" stop-color="rgba(251,191,36,0.1)" />
                            </linearGradient>
                        </defs>
                        <path d="M 10 22 Q 180 -3 350 22" fill="none" stroke="url(#cineArcGrad)" stroke-width="2.6" stroke-linecap="round" />
                    </svg>
                    <span class="text-[9px] tracking-[0.34em] uppercase text-zinc-500 font-semibold -mt-1">Layar Bioskop</span>
                </div>
            </div>

            <!-- Grid Kursi 8 Baris x 12 Kolom -->
            <div id="cinetix-seat-grid" class="flex-1 px-3 sm:px-6 flex flex-col justify-center space-y-1.5">
                <template x-for="rowChar in rows" :key="rowChar">
                    <div class="grid grid-cols-[18px_repeat(12,minmax(0,1fr))_18px] items-center gap-1 sm:gap-1.5 max-w-[440px] w-full mx-auto">
                        <span class="text-[10px] font-semibold text-zinc-500 text-center" x-text="rowChar"></span>

                        <template x-for="col in cols" :key="`${rowChar}${col}`">
                            <button
                                type="button"
                                :data-seat="`${rowChar}${col}`"
                                :disabled="occupiedSeats.has(`${rowChar}${col}`)"
                                @click="handleSeatClick(`${rowChar}${col}`, $event.currentTarget)"
                                :class="[
                                    'cinetix-seat-btn',
                                    (rowChar === 'G' || rowChar === 'H') ? 'is-vip' : '',
                                    occupiedSeats.has(`${rowChar}${col}`) ? 'is-occupied' : '',
                                    selectedSeat === `${rowChar}${col}` ? 'is-selected' : '',
                                    col === 6 ? 'mr-1.5' : '',
                                    col === 7 ? 'ml-1.5' : ''
                                ]"
                                x-text="col"
                            ></button>
                        </template>

                        <span class="text-[10px] font-semibold text-zinc-500 text-center" x-text="rowChar"></span>
                    </div>
                </template>

                <!-- Legenda -->
                <div class="flex flex-wrap items-center justify-center gap-4 pt-3 text-[11px] text-zinc-400">
                    <span class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-[3px] bg-[#3D1418] border border-[#6E232B]"></span> Tersedia
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-[3px] bg-[#4ADE80]"></span> Dipilih
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-[3px] bg-[#1A181D]"></span> Terisi
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-[4px] bg-[#5E1D27] border border-amber-400/40"></span> VIP (+Rp 15rb)
                    </span>
                </div>
            </div>

            <!-- Bar Bawah 2D -->
            <div class="p-4 sm:p-5 bg-gradient-to-t from-[#09080A] via-[#09080A] to-transparent flex items-center justify-between gap-4">
                <div>
                    <p class="text-xs text-zinc-400" x-text="seatSummaryText()"></p>
                    <p class="text-xl font-bold text-white" x-text="formatIdr(seatPrice())"></p>
                </div>
                <button
                    type="button"
                    @click="open3DForSelected()"
                    class="px-6 py-3 rounded-full font-semibold text-sm bg-[#4ADE80] hover:bg-[#6EE7B7] text-emerald-950 transition active:scale-95"
                >
                    Lihat Sudut 3D
                </button>
            </div>
        </section>

        <!-- LAYER 2: PERSPEKTIF 3D KURSI -->
        <section class="cinetix-3d-layer" :class="{ 'is-active': is3DMode }">
            <!-- Kontrol Atas -->
            <div class="absolute top-3 left-4 right-4 z-30 flex items-center justify-between">
                <button
                    type="button"
                    @click="close3DTo2D()"
                    class="w-10 h-10 rounded-full bg-black/60 hover:bg-black/80 backdrop-blur-md border border-white/15 flex items-center justify-center text-white transition active:scale-90"
                    title="Kembali ke denah kursi"
                >
                    <i class="fa-solid fa-chevron-left text-xs"></i>
                </button>

                <div class="flex items-center gap-2 px-4 py-2 rounded-full bg-black/70 backdrop-blur-md border border-white/15">
                    <span class="w-2 h-2 rounded-full bg-[#4ADE80] shadow-[0_0_8px_#4ADE80]"></span>
                    <span class="text-xs font-semibold text-white" x-text="`Tampilan dari ${selectedSeat}`"></span>
                </div>

                <div class="flex items-center gap-1">
                    <button type="button" @click="stepSeat(-1)" class="w-8 h-8 rounded-full bg-black/60 hover:bg-black/80 border border-white/15 flex items-center justify-center text-xs text-zinc-200">
                        ←
                    </button>
                    <button type="button" @click="stepSeat(1)" class="w-8 h-8 rounded-full bg-black/60 hover:bg-black/80 border border-white/15 flex items-center justify-center text-xs text-zinc-200">
                        →
                    </button>
                </div>
            </div>

            <!-- Panggung 3D -->
            <div class="cinetix-theater-stage">
                <div class="cinetix-screen-3d" :style="screen3DStyle()">
                    @if(!empty($showtime->film->poster))
                        <img src="{{ asset('storage/' . $showtime->film->poster) }}" alt="{{ $showtime->film->title }}" class="w-full h-full object-cover" />
                    @else
                        <div class="w-full h-full bg-gradient-to-br from-amber-800/70 via-stone-900 to-zinc-950 flex items-center justify-center p-6 text-center">
                            <div>
                                <p class="text-[10px] uppercase tracking-[0.28em] text-amber-300/80 mb-1">Pratinjau Layar Studio</p>
                                <h4 class="text-lg font-bold text-white">{{ $showtime->film->title ?? 'CineTix Screening' }}</h4>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Sandaran Kursi Depan -->
                <div class="cinetix-foreground-seats" :class="{ 'has-front-row': geometry().rowIndex > 0 }" :style="headrestStyle()">
                    <div class="cinetix-headrest"></div>
                    <div class="cinetix-headrest"></div>
                </div>
            </div>

            <!-- Panel Informasi Kursi (Bahasa Indonesia) -->
            <div class="cinetix-detail-sheet">
                <div class="w-10 h-1 rounded-full bg-white/20 mx-auto mb-2"></div>

                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-block text-[10px] font-bold tracking-[0.16em] uppercase text-amber-400 mb-1" x-text="geometry().zoneId"></span>
                        <h3 class="text-2xl font-bold text-white tracking-tight" x-text="`Baris ${geometry().rowChar}, Kursi ${geometry().colNum}`"></h3>
                        <p class="text-xs font-medium text-zinc-400 mt-0.5" x-text="`${tierName()} • ${formatIdr(seatPrice())}`"></p>
                    </div>

                    <!-- Mini-Map Interaktif -->
                    <div class="bg-white/[0.04] border border-white/[0.09] rounded-xl p-2 flex flex-col items-center">
                        <div class="w-16 h-1 rounded-full bg-amber-400/50 mb-1.5"></div>
                        <div class="grid grid-cols-12 gap-[2px]">
                            <template x-for="rowChar in rows" :key="`mini-${rowChar}`">
                                <template x-for="col in cols" :key="`mini-${rowChar}${col}`">
                                    <button
                                        type="button"
                                        :disabled="occupiedSeats.has(`${rowChar}${col}`)"
                                        @click="selectFromMiniMap(`${rowChar}${col}`)"
                                        :class="[
                                            'cinetix-mini-dot',
                                            selectedSeat === `${rowChar}${col}` ? 'bg-[#4ADE80] scale-125' : (occupiedSeats.has(`${rowChar}${col}`) ? 'bg-white/10' : 'bg-white/25 hover:bg-white/60 cursor-pointer')
                                        ]"
                                    ></button>
                                </template>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- 3 Kartu Metrik -->
                <div class="grid grid-cols-3 gap-2.5 my-3">
                    <div class="bg-white/[0.045] border border-white/[0.07] rounded-2xl p-3">
                        <p class="text-lg font-bold text-white" x-text="`${geometry().distanceM} m`"></p>
                        <p class="text-[11px] text-zinc-400 mt-0.5">ke layar</p>
                    </div>
                    <div class="bg-white/[0.045] border border-white/[0.07] rounded-2xl p-3">
                        <p class="text-lg font-bold text-white" x-text="`${geometry().fovDeg}°`"></p>
                        <p class="text-[11px] text-zinc-400 mt-0.5">sudut pandang</p>
                    </div>
                    <div class="bg-white/[0.045] border border-white/[0.07] rounded-2xl p-3">
                        <p class="text-lg font-bold text-white" x-text="`${geometry().offsetMeters} m`"></p>
                        <p class="text-[11px] text-zinc-400 mt-0.5 truncate" x-text="geometry().offsetDirectionId"></p>
                    </div>
                </div>

                <!-- Tombol Aksi -->
                <div class="grid grid-cols-2 gap-3 pt-1">
                    <button
                        type="button"
                        @click="close3DTo2D()"
                        class="py-3 px-4 rounded-full bg-white/[0.06] hover:bg-white/[0.12] border border-white/15 text-sm font-semibold text-white transition active:scale-95"
                    >
                        Ganti Kursi
                    </button>
                    <button
                        type="button"
                        @click="submitSeatToCheckout()"
                        class="py-3 px-4 rounded-full bg-amber-400 hover:bg-amber-300 text-sm font-bold text-zinc-950 transition active:scale-95"
                        x-text="`Pesan • ${formatIdr(seatPrice())}`"
                    >
                    </button>
                </div>
            </div>
        </section>
    </div>

    <script>
        function cineTixSeatTransition() {
            return {
                rows: ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'],
                cols: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12],
                occupiedSeats: new Set(@json($bookedSeatIds ?? [])),
                basePrice: {{ (int) ($basePrice ?? 50000) }},
                selectedSeat: 'A1',
                is3DMode: false,

                init() {
                    const firstAvailable = this.rows.flatMap(r => this.cols.map(c => `${r}${c}`))
                        .find(id => !this.occupiedSeats.has(id));
                    if (firstAvailable) {
                        this.selectedSeat = firstAvailable;
                    }
                },

                formatIdr(amount) {
                    return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
                },

                isVipRow(rowChar) {
                    return rowChar === 'G' || rowChar === 'H';
                },

                tierName() {
                    const rowChar = this.selectedSeat.charAt(0);
                    return this.isVipRow(rowChar) ? 'Kursi VIP' : 'Kursi Reguler';
                },

                seatPrice() {
                    const rowChar = this.selectedSeat.charAt(0);
                    return this.basePrice + (this.isVipRow(rowChar) ? 15000 : 0);
                },

                seatSummaryText() {
                    const rowChar = this.selectedSeat.charAt(0);
                    const colNum = this.selectedSeat.slice(1);
                    return `Baris ${rowChar}, Kursi ${colNum} • ${this.tierName()}`;
                },

                geometry() {
                    const rowChar = this.selectedSeat.charAt(0);
                    const colNum = parseInt(this.selectedSeat.slice(1), 10);
                    const rowIndex = Math.max(0, this.rows.indexOf(rowChar));
                    const distanceM = +(4.8 + rowIndex * 1.55).toFixed(1);
                    const deltaCols = 6.5 - colNum;
                    const offsetMeters = +(Math.abs(deltaCols) * 1.35).toFixed(1);

                    let offsetDirectionId = 'tepat di tengah';
                    if (deltaCols > 0.4) offsetDirectionId = 'di kiri tengah';
                    else if (deltaCols < -0.4) offsetDirectionId = 'di kanan tengah';

                    const fovRad = 2 * Math.atan(6.6 / Math.hypot(distanceM, offsetMeters * 0.65));
                    const fovDeg = Math.round((fovRad * 180) / Math.PI);

                    let zoneId = 'TAMPILAN OPTIMAL';
                    if (rowIndex <= 1) zoneId = 'BARIS DEPAN';
                    else if (rowIndex >= 6) zoneId = 'BARIS VIP';
                    else if (rowIndex === 5) zoneId = 'BARIS BELAKANG';

                    return {
                        rowChar,
                        colNum,
                        rowIndex,
                        deltaCols,
                        distanceM,
                        fovDeg,
                        offsetMeters,
                        offsetDirectionId,
                        zoneId
                    };
                },

                syncOrigin(el) {
                    const viewport = document.getElementById('cinetix-viewport');
                    if (!el || !viewport) return;
                    const vRect = viewport.getBoundingClientRect();
                    const sRect = el.getBoundingClientRect();
                    const ox = (((sRect.left + sRect.width / 2) - vRect.left) / vRect.width) * 100;
                    const oy = (((sRect.top + sRect.height / 2) - vRect.top) / vRect.height) * 100;
                    viewport.style.setProperty('--origin-x', `${ox.toFixed(1)}%`);
                    viewport.style.setProperty('--origin-y', `${oy.toFixed(1)}%`);
                },

                handleSeatClick(seatId, btnEl) {
                    if (this.occupiedSeats.has(seatId)) return;
                    this.selectedSeat = seatId;
                    this.syncOrigin(btnEl);
                    setTimeout(() => {
                        this.is3DMode = true;
                    }, 150);
                },

                open3DForSelected() {
                    const btnEl = document.querySelector(`[data-seat="${this.selectedSeat}"]`);
                    this.syncOrigin(btnEl);
                    this.is3DMode = true;
                },

                close3DTo2D() {
                    const btnEl = document.querySelector(`[data-seat="${this.selectedSeat}"]`);
                    this.syncOrigin(btnEl);
                    this.is3DMode = false;
                },

                selectFromMiniMap(seatId) {
                    if (this.occupiedSeats.has(seatId)) return;
                    this.selectedSeat = seatId;
                },

                stepSeat(direction) {
                    const rowChar = this.selectedSeat.charAt(0);
                    let col = parseInt(this.selectedSeat.slice(1), 10);
                    for (let i = 0; i < this.cols.length; i++) {
                        col += direction;
                        if (col > 12) col = 1;
                        if (col < 1) col = 12;
                        const candidate = `${rowChar}${col}`;
                        if (!this.occupiedSeats.has(candidate)) {
                            this.selectedSeat = candidate;
                            break;
                        }
                    }
                },

                screen3DStyle() {
                    const g = this.geometry();
                    const scale = Math.max(0.72, 1.16 - g.rowIndex * 0.058);
                    const rotateX = Math.max(1, 12 - g.rowIndex * 1.5);
                    const rotateY = g.deltaCols * 2.4;
                    const translateX = g.deltaCols * 7.5;
                    const translateY = -10 + g.rowIndex * 2;
                    return `transform: translate3d(${translateX}px, ${translateY}px, 0px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale(${scale});`;
                },

                headrestStyle() {
                    const g = this.geometry();
                    if (g.rowIndex === 0) return 'opacity: 0;';
                    return `transform: translate(${g.deltaCols * 6}px, 0px);`;
                },

                submitSeatToCheckout() {
                    // Hubungkan ke form/route checkout Midtrans milikmu (contoh: set input hidden lalu submit)
                    const form = document.getElementById('cinetix-checkout-form');
                    const input = document.getElementById('cinetix-selected-seat-input');
                    if (form && input) {
                        input.value = this.selectedSeat;
                        form.submit();
                    }
                }
            };
        }
    </script>
</div>