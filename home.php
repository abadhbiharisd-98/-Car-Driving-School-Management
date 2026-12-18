<style>
    .car-cover{
        width:10em;
    }
    .car-item .col-auto{
        max-width: calc(100% - 12em) !important;
    }
    .car-item:hover{
        transform:translate(0, -4px);
        background:#a5a5a521;
    }
    .banner-img-holder{
        height:25vh !important;
        width: calc(100%);
        overflow: hidden;
    }
    .banner-img{
        object-fit:scale-down;
        height: calc(100%);
        width: calc(100%);
        transition:transform .3s ease-in;
    }
    .car-item:hover .banner-img{
        transform:scale(1.3)
    }
    .welcome-content img{
        margin:.5em;
    }
</style>
<div class="col-lg-12 py-4">
    <div class="contain-fluid">
        <div class="row mb-4">
            <div class="col-md-6 mb-3">
                <div class="card card-outline card-navy shadow rounded-0 h-100 overflow-hidden">
                    <img src="<?= validate_image('uploads/car-cover.jpg') ?>" alt="Highway Driving Training" class="card-img-top" style="height: 230px; object-fit: cover;">
                    <div class="card-body">
                        <h5 class="font-weight-bold text-navy"><i class="fas fa-road mr-2"></i>Highway &amp; City Driving</h5>
                        <p class="text-muted mb-0">Learn confident highway cruising, lane discipline, and real-world traffic navigation with certified instructors.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card card-outline card-navy shadow rounded-0 h-100 overflow-hidden">
                    <img src="<?= validate_image('uploads/car-training.jpg') ?>" alt="Dual Control Training Car" class="card-img-top" style="height: 230px; object-fit: cover;">
                    <div class="card-body">
                        <h5 class="font-weight-bold text-navy"><i class="fas fa-car mr-2"></i>Modern Dual-Control Fleet</h5>
                        <p class="text-muted mb-0">Practice safely in modern automatic and manual training cars equipped with dual controls and practice track drills.</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="card card-outline card-navy shadow rounded-0">
            <div class="card-body rounded-0">
                <div class="container-fluid">
                    <h3 class="text-center">Welcome</h3>
                    <hr>
                    <div class="welcome-content">
                        <?php include("welcome.html") ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>