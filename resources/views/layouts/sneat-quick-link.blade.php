<div class="col-sm-6 col-lg-4">
    <article class="card card-body quick-link h-100 position-relative">
        <div class="d-flex align-items-start gap-3">
            <span class="soft-icon"><i class="bx bx-{{ $icon }}" aria-hidden="true"></i></span>
            <div>
                <h3 class="h6 mb-1"><a class="stretched-link" href="{{ route($routeName) }}">{{ $label }}</a></h3>
                <p class="small text-body-secondary mb-0">{{ $description }}</p>
            </div>
            <i class="bx bx-right-arrow-alt dashboard-link-arrow" aria-hidden="true"></i>
        </div>
    </article>
</div>