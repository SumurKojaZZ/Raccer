@php
    $carouselId = $carouselId ?? 'carouselPengumumanPortal';
    $wrapperId = $wrapperId ?? 'pengumumanLembagaPortal';
    $showEmptyState = $showEmptyState ?? true;
    $items = $pengumumanList ?? collect();
@endphp

@if ($items->isNotEmpty() || $showEmptyState)
    <div class="mb-4" id="{{ $wrapperId }}">
        @if ($items->isNotEmpty())
            <div id="{{ $carouselId }}" class="carousel slide rounded-4 overflow-hidden shadow-sm position-relative" data-bs-ride="carousel"
                style="background: linear-gradient(125deg, #0b4db8 0%, #1570EF 52%, #00A3FF 100%);">
                @if ($items->count() > 1)
                    <div class="carousel-indicators mb-3">
                        @foreach ($items as $idx => $pengumuman)
                            <button type="button" data-bs-target="#{{ $carouselId }}" data-bs-slide-to="{{ $idx }}"
                                class="{{ $idx === 0 ? 'active' : '' }}" aria-current="{{ $idx === 0 ? 'true' : 'false' }}"
                                aria-label="Pengumuman {{ $idx + 1 }}"></button>
                        @endforeach
                    </div>
                @endif

                <div class="carousel-inner">
                    @foreach ($items as $idx => $pengumuman)
                        @php
                            $tglPengumuman = ! empty($pengumuman->tanggal_tayang)
                                ? \Illuminate\Support\Carbon::parse($pengumuman->tanggal_tayang)->translatedFormat('d M Y')
                                : ($pengumuman->tanggal ?? '-');
                            $hasGambar = ! empty($pengumuman->gambar);
                        @endphp
                        <div class="carousel-item {{ $idx === 0 ? 'active' : '' }}">
                            <div class="p-4 p-md-5 text-white position-relative overflow-hidden" style="min-height: 260px;">
                                @if ($hasGambar)
                                    <div class="position-absolute top-0 start-0 w-100 h-100"
                                        style="background: url('{{ asset('storage/' . $pengumuman->gambar) }}') center/cover no-repeat; filter: blur(16px); transform: scale(1.12); z-index: 0;">
                                    </div>
                                    <div class="position-absolute top-0 start-0 w-100 h-100"
                                        style="background: linear-gradient(125deg, rgba(11, 45, 110, 0.58) 0%, rgba(21, 112, 239, 0.42) 52%, rgba(0, 163, 255, 0.28) 100%); z-index: 0;">
                                    </div>
                                @endif
                                <div class="position-relative" style="z-index: 1;">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <span class="badge rounded-pill px-3 py-2 fw-semibold"
                                            style="background-color: rgba(255, 255, 255, 0.18); backdrop-filter: blur(4px); font-size: 0.78rem;">
                                            <i class="bi bi-megaphone-fill text-warning me-1"></i>Pengumuman Lembaga
                                        </span>
                                        @if (! empty($pengumuman->is_penting))
                                            <span class="badge bg-warning text-dark rounded-pill px-3 py-2 fw-bold" style="font-size: 0.76rem;">
                                                <i class="bi bi-pin-angle-fill me-1"></i>{{ $pengumuman->kategori ?? 'PENTING' }}
                                            </span>
                                        @else
                                            <span class="badge bg-light text-primary rounded-pill px-3 py-2 fw-semibold" style="font-size: 0.76rem;">
                                                {{ $pengumuman->kategori ?? 'Umum' }}
                                            </span>
                                        @endif
                                    </div>
                                    <span class="badge rounded-pill px-3 py-2 fw-medium text-white"
                                        style="background-color: rgba(15, 23, 42, 0.25); font-size: 0.76rem;">
                                        <i class="bi bi-calendar3 me-1"></i>{{ $tglPengumuman }}
                                    </span>
                                </div>

                                <div class="px-md-4 row align-items-center g-4">
                                    <div class="{{ $hasGambar ? 'col-lg-7' : 'col-12' }}">
                                        <h3 class="fw-bold mb-2 text-white" style="font-size: clamp(1.35rem, 2.4vw, 1.9rem); line-height: 1.25;">
                                            {{ $pengumuman->judul }}
                                        </h3>
                                        <p class="mb-4 text-white text-opacity-90" style="font-size: 0.98rem; max-width: 780px; line-height: 1.6;">
                                            {{ \Illuminate\Support\Str::limit($pengumuman->konten ?? '', 220) }}
                                        </p>
                                        <div class="d-flex flex-wrap align-items-center gap-2 pb-2">
                                            <button type="button" class="btn btn-warning text-dark fw-bold rounded-pill px-4 py-2 shadow-sm"
                                                style="font-size: 0.86rem;"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalPengumumanDetail-{{ $carouselId }}-{{ $pengumuman->id ?? $idx }}">
                                                <i class="bi bi-info-circle me-1"></i> Baca Selengkapnya
                                            </button>
                                            <span class="text-white-50 small ms-1" style="font-size: 0.78rem;">
                                                {{ $idx + 1 }} / {{ $items->count() }} Pengumuman Aktif
                                            </span>
                                        </div>
                                    </div>

                                    @if ($hasGambar)
                                        <div class="col-lg-5 text-center pb-2">
                                            <img src="{{ asset('storage/' . $pengumuman->gambar) }}" alt="{{ $pengumuman->judul }}"
                                                class="img-fluid rounded-4 shadow border border-white border-opacity-25 bg-dark bg-opacity-25"
                                                style="max-height: 240px; width: auto; max-width: 100%; object-fit: contain; cursor: pointer;"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalPengumumanDetail-{{ $carouselId }}-{{ $pengumuman->id ?? $idx }}">
                                        </div>
                                    @endif
                                </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($items->count() > 1)
                    <button class="carousel-control-prev" type="button" data-bs-target="#{{ $carouselId }}" data-bs-slide="prev" style="width: 48px;">
                        <span class="carousel-control-prev-icon rounded-circle p-3" aria-hidden="true" style="background-color: rgba(15, 23, 42, 0.35);"></span>
                        <span class="visually-hidden">Sebelumnya</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#{{ $carouselId }}" data-bs-slide="next" style="width: 48px;">
                        <span class="carousel-control-next-icon rounded-circle p-3" aria-hidden="true" style="background-color: rgba(15, 23, 42, 0.35);"></span>
                        <span class="visually-hidden">Berikutnya</span>
                    </button>
                @endif
            </div>

            @foreach ($items as $idx => $pengumuman)
                @php
                    $tglModal = ! empty($pengumuman->tanggal_tayang)
                        ? \Illuminate\Support\Carbon::parse($pengumuman->tanggal_tayang)->translatedFormat('d M Y')
                        : ($pengumuman->tanggal ?? '-');
                @endphp
                <div class="modal fade" id="modalPengumumanDetail-{{ $carouselId }}-{{ $pengumuman->id ?? $idx }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content rounded-4 border-0 shadow-lg p-3">
                            <div class="modal-header border-0 pb-1">
                                <div>
                                    <span class="badge {{ ! empty($pengumuman->is_penting) ? 'bg-warning text-dark' : 'bg-primary-subtle text-primary' }} rounded-pill px-3 py-1 mb-2" style="font-size: 0.74rem;">
                                        {{ $pengumuman->kategori ?? 'Umum' }}
                                    </span>
                                    <h5 class="fw-bold text-dark mb-0">{{ $pengumuman->judul }}</h5>
                                    <small class="text-muted"><i class="bi bi-calendar3 me-1"></i>{{ $tglModal }}</small>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body pt-3">
                                @if (! empty($pengumuman->gambar))
                                    <div class="text-center mb-3 bg-light rounded-3 p-2 border">
                                        <img src="{{ asset('storage/' . $pengumuman->gambar) }}" alt="{{ $pengumuman->judul }}"
                                            class="img-fluid rounded-2" style="max-height: 460px; width: auto; max-width: 100%; object-fit: contain;">
                                    </div>
                                @endif
                                <p class="text-dark mb-0" style="font-size: 0.94rem; line-height: 1.7; white-space: pre-line;">{{ $pengumuman->konten }}</p>
                            </div>
                            <div class="modal-footer border-0 pt-0">
                                <button type="button" class="btn btn-primary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        @else
            <div class="bg-white border rounded-4 p-4 text-center text-muted shadow-sm" style="font-size: 0.88rem;">
                <i class="bi bi-megaphone fs-2 d-block mb-2 text-primary opacity-50"></i>
                Belum ada pengumuman lembaga saat ini.
            </div>
        @endif
    </div>
@endif
