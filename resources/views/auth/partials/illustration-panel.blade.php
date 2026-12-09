@php
    $authSlides = [
        [
            'src' => asset('images/auth-slide-1.png') . '?v=2',
            'alt' => 'Ilustrasi petugas PU memantau laporan jalan ROVIX',
            'caption' => 'Laporkan dan pantau perbaikan jalan lebih mudah dengan<br><strong class="font-semibold text-[#1E3A8A]">ROVIX</strong>',
        ],
        [
            'src' => asset('images/auth-slide-2.png') . '?v=2',
            'alt' => 'Ilustrasi petugas PU melakukan inspeksi lapangan ROVIX',
            'caption' => 'Inspeksi titik lokasi jalan rusak lebih akurat bersama<br><strong class="font-semibold text-[#1E3A8A]">ROVIX</strong>',
        ],
        [
            'src' => asset('images/auth-slide-3.png') . '?v=2',
            'alt' => 'Ilustrasi petugas PU menyelesaikan perbaikan jalan ROVIX',
            'caption' => 'Tindak lanjut perbaikan jalan transparan hingga tuntas di<br><strong class="font-semibold text-[#1E3A8A]">ROVIX</strong>',
        ],
    ];
@endphp

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
<style>
    .carousel-img {
        background-color: transparent;
        width: 100%;
        height: 100%;
        max-height: 500px;
        object-fit: contain;
    }
    .auth-swiper-pagination {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }
    .auth-swiper-pagination .swiper-pagination-bullet {
        width: 7px;
        height: 7px;
        border-radius: 9999px;
        background: #CBD5E1;
        opacity: 1;
        margin: 0 !important;
        transition: width 0.3s ease, background-color 0.3s ease;
        cursor: pointer;
    }
    .auth-swiper-pagination .swiper-pagination-bullet-active {
        width: 24px;
        background: #1E3A8A;
    }
</style>

<div class="hidden lg:flex lg:col-span-6 bg-[#F8FAFC] border-r border-slate-100 p-8 xl:p-10 flex-col justify-between gap-4 overflow-hidden">
    <div class="w-full flex items-center justify-between text-xs">
        <span class="inline-flex items-center gap-2 font-semibold text-[#0F172A]">
            <span class="w-2 h-2 rounded-full bg-[#F59E0B]"></span>
            Dinas Pekerjaan Umum
        </span>
        <span class="font-mono-tech text-[11px] px-2.5 py-1 rounded-full bg-[#EFF6FF] border border-[#BFDBFE] text-[#1E3A8A] font-semibold">
            ROVIX GIS
        </span>
    </div>

    <!-- Swiper.js Carousel (Swipe / Drag Smooth) -->
    <div class="swiper authIllustrationSwiper w-full flex-1 flex items-center my-1">
        <div class="swiper-wrapper items-center">
            @foreach($authSlides as $slide)
                <div class="swiper-slide flex items-center justify-center px-2">
                    <img src="{{ $slide['src'] }}"
                        alt="{{ $slide['alt'] }}"
                        class="carousel-img mx-auto select-none"
                        draggable="false">
                </div>
            @endforeach
        </div>
    </div>

    <div class="w-full text-center space-y-2.5 pt-1">
        <div class="auth-swiper-pagination"></div>
        <p id="authSlideCaption" class="text-[13px] text-slate-600 max-w-md mx-auto leading-relaxed transition-opacity duration-300">
            {!! $authSlides[0]['caption'] !!}
        </p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof Swiper === 'undefined') return;

        const captions = @json(array_column($authSlides, 'caption'));
        const captionEl = document.getElementById('authSlideCaption');
        const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        new Swiper('.authIllustrationSwiper', {
            loop: true,
            speed: 650,
            grabCursor: true,
            slidesPerView: 1,
            spaceBetween: 16,
            autoplay: prefersReduced ? false : {
                delay: 4000,
                disableOnInteraction: false,
                pauseOnMouseEnter: true,
            },
            pagination: {
                el: '.auth-swiper-pagination',
                clickable: true,
            },
            on: {
                slideChange: function (swiper) {
                    if (!captionEl) return;
                    const idx = swiper.realIndex ?? 0;
                    if (!captions[idx]) return;
                    captionEl.classList.add('opacity-0');
                    setTimeout(() => {
                        captionEl.innerHTML = captions[idx];
                        captionEl.classList.remove('opacity-0');
                    }, 180);
                },
            },
        });
    });
</script>
