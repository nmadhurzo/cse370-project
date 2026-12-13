@props(['heading', 'subheading', 'asideTitle', 'asideText', 'art' => '🥬'])

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-xl-10">
            <div class="auth-shell row g-0">
                <div class="auth-aside col-lg-5 d-none d-lg-flex flex-column justify-content-between p-5">
                    <div>
                        <p class="eyebrow text-white-50 mb-3">{{ config('app.name') }}</p>
                        <h2 class="mb-3">{{ $asideTitle }}</h2>
                        <p class="text-white-50 mb-4">{{ $asideText }}</p>
                        <p class="bangla fs-5 mb-0" lang="bn">{{ config('store.tagline_bn') }}</p>
                    </div>
                    <ul class="list-unstyled small d-grid gap-2 mb-0 position-relative" style="z-index: 1">
                        <li><i class="bi bi-check2-circle me-2"></i>Chemical-free produce</li>
                        <li><i class="bi bi-check2-circle me-2"></i>Delivery to all 64 districts</li>
                        <li><i class="bi bi-check2-circle me-2"></i>Cash on Delivery, bKash or Nagad</li>
                    </ul>
                    <span class="art" aria-hidden="true">{{ $art }}</span>
                </div>

                <div class="col-lg-7 p-4 p-md-5">
                    <h1 class="h2 mb-1">{{ $heading }}</h1>
                    <p class="text-body-secondary mb-4">{{ $subheading }}</p>

                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</div>
