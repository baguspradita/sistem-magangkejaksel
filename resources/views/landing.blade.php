@php
    $tgl = fn ($d) => $d ? $d->copy()->locale('id')->translatedFormat('j F Y') : '-';
    $rentangTgl = function ($mulai, $selesai) use ($tgl) {
        if ($mulai && $selesai) {
            return $tgl($mulai) . ' s.d. ' . $tgl($selesai);
        }
        if ($mulai) {
            return 'Mulai ' . $tgl($mulai);
        }
        if ($selesai) {
            return 's.d. ' . $tgl($selesai);
        }

        return 'Belum ditentukan';
    };

    $hasOpenPeriod = $periodCards->contains(fn (array $card): bool => (bool) ($card['can_register'] ?? false));
    $layananTeks = $layananTanpaKuotaTeks ?? '';

    // Gambar jumbotron: utamakan pengaturan gambar_hero dari database bila tersedia, lalu lanjutkan dengan slide statis bawaan.
    $defaultSlides = ['images/hero/slide-1.jpg', 'images/hero/slide-2.jpg', 'images/hero/slide-3.jpg'];
    $slides = collect($defaultSlides)
        ->map(fn (string $slide): string => asset($slide))
        ->when(
            filled($gambarHero ?? null),
            fn ($collection) => $collection->prepend(
                preg_match('#^(https?://|//|/)#i', (string) $gambarHero) === 1
                    ? (string) $gambarHero
                    : asset((string) $gambarHero)
            )
        )
        ->unique()
        ->values()
        ->all();

    // Ikon garis sederhana (inline SVG)
    $ikon = [
        'user'  => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'file'  => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
        'book'  => '<path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7z"/>',
        'cap'   => '<path d="M22 10 12 5 2 10l10 5z"/><path d="M6 12v5c0 1.5 2.7 3 6 3s6-1.5 6-3v-5"/>',
        'pin'   => '<path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
        'mail'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'check' => '<path d="m5 12 5 5 9-10"/>',
        'cal'   => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    ];
    $svg = fn ($n) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ikon[$n] . '</svg>';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0b4a38">
    <title>{{ $nama }} - {{ $instansi }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
</head>
<body>

<header class="site-header">
    <div class="wrap header-inner">
        <a href="#beranda" class="brand">
            @if($logo)<img src="{{ $logo }}" alt="Logo {{ $instansi }}" decoding="async">@endif
            <span>
                <strong>{{ $instansi }}</strong>
                <small>{{ $nama }}</small>
            </span>
        </a>

        <button class="menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="menu-utama">
            <span></span><span></span><span></span>
        </button>

        <nav id="menu-utama" aria-label="Navigasi utama">
            <a href="#beranda">Beranda</a>
            <a href="#petunjuk">Petunjuk Pendaftaran</a>
            <a href="{{ url('/login') }}" class="nav-login">Login</a>
            <a href="{{ url('/register') }}" class="nav-register">Daftar</a>
        </nav>
    </div>
</header>

<main>

{{-- ===== HERO: penjelasan singkat (statis) + status, periode, kuota (dinamis) ===== --}}
<section id="beranda" class="hero" aria-roledescription="carousel" aria-label="Sorotan">
    <div class="hero-slides">
        @foreach($slides as $i => $gambarSlide)
            @php
                $safeSlideUrl = str_replace(["'", '"', "\r", "\n"], '', $gambarSlide);
            @endphp
            @if($loop->first)
                <div class="hero-slide is-active" @style(["background-image: url('" . $safeSlideUrl . "')"])></div>
            @else
                <div class="hero-slide" data-bg="{{ $safeSlideUrl }}"></div>
            @endif
        @endforeach
    </div>
    <div class="hero-overlay"></div>

    <div class="wrap hero-inner">
        <div class="hero-copy">
            <h1>{{ $heroJudul }}</h1>
            <p class="hero-lead">
                @if($heroDeskripsi)
                    {{ $heroDeskripsi }}
                @else
                    <span class="hero-lead-line">Kami siap menyambut Anda belajar langsung di Kejaksaan Negeri Sleman.</span>
                    <span class="hero-lead-line">Buat akun, pilih kategori, lalu pantau status pengajuan Anda dengan mudah.</span>
                @endif
            </p>
        </div>
    </div>

    @if(count($slides) > 1)
        <button class="hero-arrow hero-prev" type="button" aria-label="Slide sebelumnya">&#8249;</button>
        <button class="hero-arrow hero-next" type="button" aria-label="Slide berikutnya">&#8250;</button>
        <div class="hero-dots">
            @foreach($slides as $i => $gambarSlide)
                <button type="button" class="{{ $i === 0 ? 'is-active' : '' }}" aria-label="Slide {{ $i + 1 }}"></button>
            @endforeach
        </div>
    @endif
</section>

{{-- ===== INFORMASI PERIODE & KUOTA (dinamis, kartu yang menumpuk di bawah hero) ===== --}}
<section id="periode" class="period-section" aria-label="Informasi periode dan kuota">
    <div class="wrap">
        @forelse($periodCards as $card)
            @php
                $statusClass = match ($card['status']) {
                    'open' => 'is-open',
                    'upcoming' => 'is-upcoming',
                    'full' => 'is-full',
                    default => 'is-closed',
                };
            @endphp
            <div class="pp">
                <div class="pp-main">
                    <p class="pp-eyebrow">Periode Magang / PKL</p>
                    <h2>{{ $card['name'] ?: 'Periode Magang / PKL' }}</h2>
                    <div class="pp-tags">
                        <span class="status {{ $statusClass }}">
                            {{ $card['status_label'] }}
                        </span>
                        @if($card['status'] === 'open' && $card['days_remaining'] !== null && $card['days_remaining'] >= 0)
                            <span class="pp-days">{!! $svg('clock') !!}{{ $card['days_remaining'] === 0 ? 'Hari terakhir' : 'Sisa ' . $card['days_remaining'] . ' hari' }}</span>
                        @endif
                    </div>
                    @if($card['can_register'])
                        <a href="{{ url('/register') }}" class="pp-cta">Daftar Sekarang</a>
                    @endif
                </div>

                <ol class="pp-timeline">
                    <li>
                        <span class="pp-label">Penerimaan pendaftaran</span>
                        @if($card['registration_start'] && $card['registration_end'])
                            <strong>{{ $tgl($card['registration_start']) }}</strong>
                            <span class="pp-until">s.d. {{ $tgl($card['registration_end']) }}</span>
                        @elseif($card['registration_start'])
                            <strong>Mulai {{ $tgl($card['registration_start']) }}</strong>
                        @elseif($card['registration_end'])
                            <strong>s.d. {{ $tgl($card['registration_end']) }}</strong>
                        @else
                            <strong>Belum ditentukan</strong>
                        @endif
                    </li>
                    <li class="is-gold">
                        <span class="pp-label">Jadwal kegiatan</span>
                        @if($card['internship_start'] && $card['internship_end'])
                            <strong>{{ $tgl($card['internship_start']) }}</strong>
                            <span class="pp-until">s.d. {{ $tgl($card['internship_end']) }}</span>
                        @elseif($card['internship_start'])
                            <strong>Mulai {{ $tgl($card['internship_start']) }}</strong>
                        @elseif($card['internship_end'])
                            <strong>s.d. {{ $tgl($card['internship_end']) }}</strong>
                        @else
                            <strong>Belum ditentukan</strong>
                        @endif
                    </li>
                </ol>

                <div class="pp-quota">
                    <div class="pp-quota-summary">
                        <div class="pp-ring" @style(["--p: {$card['total']['percent']}"]) role="img" aria-label="Kuota disetujui {{ $card['total']['percent'] }} persen">
                            <div><strong>{{ $card['total']['percent'] }}%</strong><span>disetujui</span></div>
                        </div>
                        <dl class="pp-legend">
                            <div><dt><i></i>Kuota</dt><dd>{{ $card['total']['capacity'] }}</dd></div>
                            <div class="is-filled"><dt><i></i>Disetujui</dt><dd>{{ $card['total']['filled'] }}</dd></div>
                            <div class="is-left"><dt><i></i>Sisa kuota</dt><dd>{{ $card['total']['remaining'] }}</dd></div>
                        </dl>
                    </div>

                    <div class="pp-pools">
                        @foreach($card['pools'] as $pool)
                            <div class="pp-pool {{ $pool['is_full'] ? 'is-pool-full' : '' }}">
                                <div class="pp-pool-head">
                                    <span class="pp-pool-name">{{ $pool['label'] }}</span>
                                    <span class="pp-pool-badge {{ $pool['is_full'] ? 'is-full' : 'is-available' }}">
                                        {{ $pool['is_full'] ? 'Penuh' : 'Tersedia' }}
                                    </span>
                                </div>
                                <div class="pp-pool-nums">
                                    <strong>{{ $pool['filled'] }}/{{ $pool['capacity'] }}</strong>
                                    <span>Sisa {{ $pool['remaining'] }}</span>
                                </div>
                                <div class="pp-pool-bar" role="img" aria-label="Kuota {{ $pool['label'] }} disetujui {{ $pool['percent'] }} persen">
                                    <span @style(["width: {$pool['percent']}%"])></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @empty
            <div class="pp is-single">
                <div class="pp-main">
                    <span class="status is-closed">Pendaftaran magang ditutup</span>
                    <h2>Periode belum tersedia</h2>
                    <p class="pp-sub">Jadwal penerimaan akan diumumkan di sini.</p>
                </div>
            </div>
        @endforelse

        @if(!$hasOpenPeriod)
            @php
                $alertPrefix = match ($primaryCard['status'] ?? null) {
                    'upcoming' => 'Pendaftaran magang/PKL belum dibuka.',
                    'full' => 'Kuota magang/PKL sudah penuh.',
                    default => 'Pendaftaran magang/PKL sedang ditutup.',
                };
                $alertParts = [$alertPrefix];
                if ($layananTeks !== '') {
                    $alertParts[] = $layananTeks . ' tetap dapat diajukan.';
                }
                if (($primaryCard['status'] ?? null) === 'full') {
                    $alertParts[] = 'Anda tetap dapat membuat akun dan login.';
                }
            @endphp
            <p class="panel-alert">{{ implode(' ', $alertParts) }}</p>
        @endif
    </div>
</section>

{{-- ===== KATEGORI (dinamis dari backend) ===== --}}
<section id="kategori" class="section">
    <div class="wrap">
        <div class="section-heading is-wide">
            <h2>Kategori Pengajuan</h2>
            <p>Kuota hanya berlaku untuk magang. Layanan lain dapat diajukan kapan saja.</p>
        </div>

        <div class="info-note" role="note">
            <span class="info-note-ico">{!! $svg('user') !!}</span>
            <p><strong>Pengajuan magang/PKL bersifat perorangan.</strong> Setiap pemohon wajib memiliki akun sendiri dan hanya dapat membuat satu pengajuan.</p>
        </div>

        @if($kategoris->count())
            <div class="cat-grid">
                @foreach($kategoris as $k)
                    @php
                        $periodeTerbuka = (bool) ($primaryCard['can_register'] ?? false);
                        $bisa = $k->berkuota ? ($periodeTerbuka && $k->kuota > 0 && $k->sisa > 0) : true;
                        $persen = $k->kuota > 0 ? min(100, (int) round($k->terisi / $k->kuota * 100)) : 0;
                        $labelTutup = match (true) {
                            ($primaryCard['status'] ?? null) === 'upcoming' => 'Belum dibuka',
                            ($primaryCard['status'] ?? null) === 'full' => 'Kuota penuh',
                            !$periodeTerbuka => 'Pendaftaran ditutup',
                            $k->kuota == 0 => 'Belum tersedia',
                            default => 'Kuota penuh',
                        };
                    @endphp
                    <article class="cat-card {{ $k->berkuota ? 'is-magang' : 'is-layanan' }}">
                        <span class="cat-badge">{{ $k->label }}</span>
                        <h3>{{ $k->nama }}</h3>
                        @if($k->deskripsi)<p class="category-desc">{{ $k->deskripsi }}</p>@endif

                        @if($k->berkuota)
                            <dl class="cat-stats">
                                <div><dd>{{ $k->kuota }}</dd><dt>Kuota</dt></div>
                                <div><dd>{{ $k->terisi }}</dd><dt>Disetujui</dt></div>
                                <div class="is-remaining"><dd>{{ max($k->sisa, 0) }}</dd><dt>Sisa</dt></div>
                            </dl>
                            <div class="cat-bar" role="img" aria-label="Kuota disetujui {{ $persen }} persen"><span @style(["width: {$persen}%"])></span></div>
                        @endif

                        @if($k->dokumen->isNotEmpty() || $k->abstrak)
                            <div class="cat-docs">
                                <p class="cat-docs-label">{{ $k->abstrak ? 'Persyaratan pengajuan' : 'Dokumen yang diunggah' }}</p>
                                <ul class="cat-doc-list">
                                    @foreach($k->dokumen as $dok)
                                        <li class="cat-doc-item">
                                            <div class="cat-doc-head">
                                                <span class="cat-doc-name">{{ $dok->nama }}</span>
                                                <span class="cat-doc-badge {{ $dok->wajib ? 'is-required' : 'is-optional' }}">{{ $dok->status }}</span>
                                            </div>
                                            <p class="cat-doc-meta">{{ $dok->ekstensi !== '' ? $dok->ekstensi : 'Sesuai ketentuan' }} &middot; Maks. {{ $dok->ukuran }}</p>
                                            @if(count($dok->deskripsi_items) > 1)
                                                <details class="cat-doc-details">
                                                    <summary>Lihat rincian berkas</summary>
                                                    <ul class="cat-doc-points">
                                                        @foreach($dok->deskripsi_items as $item)
                                                            <li>{{ $item }}</li>
                                                        @endforeach
                                                    </ul>
                                                </details>
                                            @elseif($dok->deskripsi)
                                                <details class="cat-doc-details">
                                                    <summary>Lihat keterangan</summary>
                                                    <p class="cat-doc-desc">{{ $dok->deskripsi }}</p>
                                                </details>
                                            @endif
                                        </li>
                                    @endforeach
                                    @if($k->abstrak)
                                        <li class="cat-doc-item">
                                            <div class="cat-doc-head">
                                                <span class="cat-doc-name">Abstrak Penelitian</span>
                                                <span class="cat-doc-badge is-required">Wajib</span>
                                            </div>
                                            <p class="cat-doc-meta">Diisi melalui kolom teks formulir pengajuan</p>
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        @endif

                        <div class="cat-action">
                            @if($bisa)
                                <a href="{{ url('/login') }}?layanan={{ strtolower($k->kode) }}" class="category-link">Pilih</a>
                            @else
                                <span class="category-closed">{{ $labelTutup }}</span>
                                <a href="{{ url('/register') }}" class="category-sub">Buat akun</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="empty-box">
                <div>
                    <h3>Kategori belum tersedia</h3>
                    <p>Kategori akan tampil di sini setelah tersedia. Anda bisa membuat akun lebih dulu.</p>
                </div>
                <a href="{{ url('/register') }}" class="empty-cta">Buat akun</a>
            </div>
        @endif
    </div>
</section>

{{-- ===== PERSYARATAN UMUM & PROGRAM STUDI (dinamis) ===== --}}
<section id="syarat" class="section section-soft">
    <div class="wrap two-col">
        <div>
            <div class="section-heading">
                <h2>Persyaratan</h2>
                <p>Pastikan Anda memenuhi syarat sebelum mendaftar.</p>
            </div>
            <ul class="req-list">
                @foreach($persyaratan as $item)
                    @php
                        $pos = mb_strpos($item, ':');
                        $label = ($pos !== false && $pos <= 50) ? trim(mb_substr($item, 0, $pos)) : null;
                        $isi = $label ? trim(mb_substr($item, $pos + 1)) : $item;
                    @endphp
                    <li>
                        <span class="req-ico">{!! $svg('check') !!}</span>
                        <div>@if($label)<strong>{{ $label }}</strong>@endif<p>{{ $isi }}</p></div>
                    </li>
                @endforeach
            </ul>
        </div>

        <div>
            <div class="section-heading">
                <h2>Program Studi dan Jurusan</h2>
                <p>Daftar dapat berubah sewaktu-waktu.</p>
            </div>
            <div class="study-table">
                @forelse($prodiPerKategori as $grup)
                    <div class="study-row">
                        <div class="study-head">
                            <span class="study-ico">{!! $svg($grup->ikon) !!}</span>
                            <div><h3>{{ $grup->nama }}</h3>@if($grup->subjudul)<p>{{ $grup->subjudul }}</p>@endif</div>
                            <span class="study-count">{{ $grup->prodis->count() }} {{ $grup->satuan }}</span>
                        </div>
                        <ul class="study-names">
                            @forelse($grup->prodis as $sp)
                                <li>{{ $sp->name }}</li>
                            @empty
                                <li class="study-empty">Belum ada program studi terdaftar</li>
                            @endforelse
                        </ul>
                    </div>
                @empty
                    <div class="study-row">
                        <p class="empty-text">Belum ada kategori magang aktif.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</section>

{{-- ===== PETUNJUK PENDAFTARAN (statis) ===== --}}
<section id="petunjuk" class="section">
    <div class="wrap">
        <div class="section-heading is-center">
            <h2>Petunjuk Pendaftaran</h2>
            <p>Dari membuat akun sampai hasil pengajuan.</p>
        </div>

        <ol class="steps" @style(['--n: ' . count($langkah)])>
            @foreach($langkah as $i => $l)
                <li><span>{{ $i + 1 }}</span><div><h3>{{ $l['judul'] }}</h3>@if($l['ket'])<p>{{ $l['ket'] }}</p>@endif</div></li>
            @endforeach
        </ol>
        @if($gambarTentang)
            <div class="about-image"><img src="{{ $gambarTentang }}" alt="Kegiatan {{ $instansi }}" loading="lazy" decoding="async"></div>
        @endif
    </div>
</section>

{{-- ===== PERTANYAAN UMUM (statis; jadwal diambil dari periode) ===== --}}
<section id="faq" class="section section-soft">
    <div class="wrap faq-layout">
        <div class="section-heading">
            <h2>Pertanyaan Umum</h2>
            <p>Pertanyaan lain? Hubungi kami lewat kontak di bagian bawah.</p>
        </div>

        <div class="faq-list">
            <details class="faq-item">
                <summary>Siapa yang dapat mengajukan?</summary>
                <p>Mahasiswa aktif dan siswa SMA/SMK dari program studi atau jurusan yang tersedia di halaman ini.</p>
            </details>
            <details class="faq-item">
                <summary>Apakah bisa mengajukan berkelompok?</summary>
                <p>Tidak. Pengajuan magang/PKL bersifat perorangan, baik Magang Hukum maupun Non-Hukum. Setiap pemohon wajib memiliki akun sendiri dan hanya dapat membuat satu pengajuan.</p>
            </details>
            <details class="faq-item">
                <summary>Kapan pendaftaran dibuka?</summary>
                @if($p)
                    <p>Pendaftaran magang/PKL: {{ $rentangTgl($p->periode_mulai, $p->periode_selesai) }}. Kegiatan: {{ $rentangTgl($p->jadwal_mulai, $p->jadwal_selesai) }}. {{ $layananTeks !== '' ? $layananTeks . ' tidak memiliki periode.' : 'Layanan non-magang tidak memiliki periode.' }}</p>
                @else
                    <p>Jadwal pendaftaran magang/PKL akan diumumkan di halaman ini. {{ $layananTeks !== '' ? $layananTeks . ' tidak memiliki periode.' : 'Layanan non-magang tidak memiliki periode.' }}</p>
                @endif
            </details>
            <details class="faq-item">
                <summary>Apa bedanya Magang dan PKL?</summary>
                <p>Mahasiswa S1 (Hukum maupun Non-Hukum) disebut Magang. Mahasiswa D3/D4 dan siswa SMA/SMK disebut PKL dan masuk kategori Non-Hukum.</p>
            </details>
            <details class="faq-item">
                <summary>Apakah ada pembimbing?</summary>
                <p>Magang Hukum dibimbing oleh jaksa. Magang/PKL Non-Hukum &amp; SMA/SMK tidak memiliki jaksa pembimbing; peserta ditempatkan bergantian di beberapa bidang.</p>
            </details>
            <details class="faq-item">
                <summary>Dokumen apa yang perlu disiapkan?</summary>
                @if($dokumenPersyaratan->isNotEmpty())
                    <div class="faq-doc-wrap">
                        <p>Jenis dokumen yang perlu disiapkan sesuai kategori pengajuan:</p>
                        <ul class="faq-doc-list">
                            @foreach($dokumenPersyaratan as $dok)
                                <li>
                                    <strong>{{ $dok->nama }}</strong>@if($dok->status) <span class="faq-doc-status">({{ $dok->status }})</span>@endif
                                    &mdash; {{ $dok->cakupan_teks }}.
                                    Format: {{ $dok->ekstensi !== '' ? $dok->ekstensi : 'Sesuai ketentuan' }}
                                    &middot; Maks. {{ $dok->ukuran }}.
                                    @if($dok->rincian_kewajiban)
                                        <span class="faq-doc-desc">{{ $dok->rincian_kewajiban }}</span>
                                    @endif
                                    @if($dok->deskripsi_items !== [])
                                        <span class="faq-doc-desc">{{ implode(', ', $dok->deskripsi_items) }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <p>Daftar dokumen persyaratan belum dikonfigurasi. Dokumen yang tersedia tampil di formulir pengajuan setelah kategori dipilih.</p>
                @endif
            </details>
            <details class="faq-item">
                <summary>Bagaimana jika kuota penuh?</summary>
                <p>Anda tetap dapat membuat akun dan login. Kuota hanya berlaku untuk magang, dan kuota beserta jumlah yang sudah disetujui tetap ditampilkan di halaman ini.</p>
            </details>
            <details class="faq-item">
                <summary>Di mana saya melihat status pengajuan?</summary>
                <p>Login ke akun Anda. Status dan keterangannya tampil di sana.</p>
            </details>
        </div>
    </div>
</section>

</main>

<footer class="site-footer">
    <div class="wrap footer-grid">
        <div class="footer-brand">
            @if($logo)<img src="{{ $logo }}" alt="Logo {{ $instansi }}" loading="lazy" decoding="async">@endif
            <div>
                <strong>{{ $instansi }}</strong>
                <p>{{ $deskripsi }}</p>
            </div>
        </div>
        <div>
            <h3>Menu</h3>
            <ul class="footer-links">
                <li><a href="#beranda">Beranda</a></li>
                <li><a href="#kategori">Kategori Pengajuan</a></li>
                <li><a href="#syarat">Persyaratan</a></li>
                <li><a href="#petunjuk">Petunjuk Pendaftaran</a></li>
                <li><a href="{{ url('/login') }}">Login</a></li>
                <li><a href="{{ url('/register') }}">Daftar</a></li>
            </ul>
        </div>
        <div>
            <h3>Kontak</h3>
            <ul class="footer-contact">
                @if($alamat)<li>{!! $svg('pin') !!}<span>{{ $alamat }}</span></li>@endif
                @if($telepon)<li>{!! $svg('phone') !!}<a href="tel:{{ preg_replace('/\D/', '', $telepon) }}">{{ $telepon }}</a></li>@endif
                @if($email)<li>{!! $svg('mail') !!}<a href="mailto:{{ $email }}">{{ $email }}</a></li>@endif
            </ul>
        </div>
    </div>
    <div class="wrap footer-bottom">
        <span>© {{ date('Y') }} {{ $instansi }}. Seluruh hak dilindungi.</span>
        <x-developer-credit variant="footer" />
    </div>
</footer>

<script>
    (function () {
        // Menu mobile
        var btn = document.querySelector('.menu-toggle');
        var menu = document.getElementById('menu-utama');
        if (btn && menu) {
            var tutup = function () { menu.classList.remove('is-open'); btn.setAttribute('aria-expanded', 'false'); };
            btn.addEventListener('click', function () {
                var open = menu.classList.toggle('is-open');
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            menu.addEventListener('click', function (e) { if (e.target.tagName === 'A') tutup(); });
            window.addEventListener('resize', function () { if (window.innerWidth > 860) tutup(); });
        }

        // Carousel jumbotron
        var hero = document.getElementById('beranda');
        if (!hero) return;
        var slides = hero.querySelectorAll('.hero-slide');
        var dots = hero.querySelectorAll('.hero-dots button');
        if (slides.length < 2) return;
        var now = 0, timer = null;
        function loadBg(slide) {
            if (!slide || !slide.dataset.bg) return;
            slide.style.backgroundImage = "url('" + slide.dataset.bg + "')";
            slide.removeAttribute('data-bg');
        }
        function show(n) {
            now = (n + slides.length) % slides.length;
            loadBg(slides[now]);
            slides.forEach(function (el, i) { el.classList.toggle('is-active', i === now); });
            dots.forEach(function (el, i) { el.classList.toggle('is-active', i === now); });
        }
        function preloadRemaining() {
            slides.forEach(function (el) { loadBg(el); });
        }
        function schedulePreload() {
            if ('requestIdleCallback' in window) {
                window.requestIdleCallback(preloadRemaining, { timeout: 2500 });
            } else {
                setTimeout(preloadRemaining, 1500);
            }
        }
        function play() {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            stop(); timer = setInterval(function () { show(now + 1); }, 6000);
        }
        function stop() { if (timer) { clearInterval(timer); timer = null; } }
        hero.querySelector('.hero-prev').addEventListener('click', function () { show(now - 1); play(); });
        hero.querySelector('.hero-next').addEventListener('click', function () { show(now + 1); play(); });
        dots.forEach(function (d, i) { d.addEventListener('click', function () { show(i); play(); }); });
        hero.addEventListener('mouseenter', stop);
        hero.addEventListener('mouseleave', play);
        var x0 = null;
        hero.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
        hero.addEventListener('touchend', function (e) {
            if (x0 === null) return;
            var dx = e.changedTouches[0].clientX - x0;
            if (Math.abs(dx) > 50) { show(dx < 0 ? now + 1 : now - 1); play(); }
            x0 = null;
        });
        if (document.readyState === 'complete') {
            schedulePreload();
        } else {
            window.addEventListener('load', schedulePreload, { once: true });
        }
        play();
    })();
</script>
</body>
</html>
