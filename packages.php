

<h1>Our Training Packages</h1>
<hr class="border-navy bg-navy">
<div class="container-fluid">
    <div class="card shadow-sm rounded-0 mb-4 overflow-hidden border-0">
        <div class="row no-gutters align-items-center">
            <div class="col-md-5">
                <img src="<?= validate_image('uploads/car-training.jpg') ?>" alt="Training Car Fleet" class="img-fluid w-100" style="height: 210px; object-fit: cover;">
            </div>
            <div class="col-md-7">
                <div class="card-body">
                    <h4 class="font-weight-bold text-navy mb-2"><i class="fas fa-steering-wheel mr-2"></i>Automatic &amp; Manual Car Courses</h4>
                    <p class="text-muted mb-3">Choose a training package tailored to your skill level—from beginner track practice to confident highway driving.</p>
                    <a href="./?page=enrollment" class="btn btn-sm btn-primary rounded-pill px-4"><i class="fas fa-calendar-check mr-1"></i> Book Your Training Slot</a>
                </div>
            </div>
        </div>
    </div>
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="input-group mb-2">
                <input type="search" id="search" class="form-control form-control-border" placeholder="Search Package here...">
                <div class="input-group-append">
                    <button type="button" class="btn btn-sm border-0 border-bottom btn-default">
                        <i class="fa fa-search"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="list-group" id="package-list">
    <?php 
        $package = db_is_connected($conn) ? $conn->query("SELECT * FROM `package_list` where `status` = 1 order by `name` asc") : false;
        $p_count = db_is_result($package) ? $package->num_rows : 0;
        if(db_is_result($package)):
            while($row = $package->fetch_assoc()):
    ?>
    <div class="text-decoration-none list-group-item rounded-0 package-item">
        <a class="d-flex w-100 text-navy" href="#package_<?= $row['id'] ?>" data-toggle="collapse">
            <div class="col-11">
                <h3><b><?= ucwords($row['name']) ?></b></h3>
            </div>
            <div class="col-1 text-right">
                <i class="fa fa-plus collapse-icon"></i>
            </div>
        </a>
        <div class="collapse" id="package_<?= $row['id'] ?>">
            <hr class="border-navy">
            <div class="mx-3">
                <span class="mr-3 text-muted"><span class="fa fa-calendar"></span> <?= $row['training_duration'] ?></span>
                <span class="text-muted"><span class="fa fa-tags"></span> <?= number_format($row['cost'],2) ?></span>
            </div>
            <p class="mx-3"><?= $row['description'] ?></p>
        </div>
    </div>
    <?php endwhile; endif; ?>
    <?php if($p_count < 1): ?>
        <center><span class="text-muted">No package Listed Yet.</span></center>
    <?php endif; ?>
        <div id="no_result" style="display:none"><center><span class="text-muted">No package Listed Yet.</span></center></div>
    </div>
</div>
<script>
    $(function(){
        $('.collapse').on('show.bs.collapse', function () {
            $(this).parent().siblings().find('.collapse').collapse('hide')
            $(this).parent().siblings().find('.collapse-icon').removeClass('fa-plus fa-minus')
            $(this).parent().siblings().find('.collapse-icon').addClass('fa-plus')
            $(this).parent().find('.collapse-icon').removeClass('fa-plus fa-minus')
            $(this).parent().find('.collapse-icon').addClass('fa-minus')
        })
        $('.collapse').on('hidden.bs.collapse', function () {
            $(this).parent().find('.collapse-icon').removeClass('fa-plus fa-minus')
            $(this).parent().find('.collapse-icon').addClass('fa-plus')
        })

        $('#search').on("input",function(e){
            var _search = $(this).val().toLowerCase()
            $('#package-list .package-item').each(function(){
                var _txt = $(this).text().toLowerCase()
                if(_txt.includes(_search) === true){
                    $(this).toggle(true)
                }else{
                    $(this).toggle(false)
                }
                if($('#package-list .package-item:visible').length <= 0){
                    $("#no_result").show('slow')
                }else{
                    $("#no_result").hide('slow')
                }
            })
        })
    })
    
</script>
