<div class="card shadow-sm border-0 mb-4 overflow-hidden">
    <div class="position-relative" style="min-height: 150px; background: linear-gradient(100deg, rgba(15, 23, 42, 0.85) 35%, rgba(15, 23, 42, 0.35) 100%), url('<?= validate_image($_settings->info('cover'), 'uploads/car-cover.jpg') ?>') center/cover no-repeat;">
        <div class="d-flex align-items-center justify-content-between p-4 text-white flex-wrap">
            <div class="d-flex align-items-center">
                <img src="<?= validate_image($_settings->info('logo'), 'uploads/car-logo.jpg') ?>" alt="Logo" class="mr-3" style="height: 64px; width: 64px; border-radius: 50%; background: #fff; padding: 4px; object-fit: contain;">
                <div>
                    <h2 class="mb-1 font-weight-bold">Welcome to <?php echo $_settings->info('name') ?></h2>
                    <p class="mb-0 text-light small">Manage training packages, student enrollments, schedules &amp; payments</p>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-info elevation-1"><i class="fas fa-th-list"></i></span>

            <div class="info-box-content">
            <span class="info-box-text">Training Packages</span>
            <span class="info-box-number text-right">
                <?php 
                    $q = db_is_connected($conn) ? @$conn->query("SELECT * FROM `package_list` where status = 1") : false;
                    echo db_is_result($q) ? $q->num_rows : 0;
                ?>
            </span>
            </div>
            <!-- /.info-box-content -->
        </div>
        <!-- /.info-box -->
    </div>
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-gradient-dark elevation-1"><i class="fas fa-users"></i></span>
            <div class="info-box-content">
            <span class="info-box-text">Pending Enrollees</span>
            <span class="info-box-number text-right">
                <?php 
                    $q = db_is_connected($conn) ? @$conn->query("SELECT * FROM `enrollee_list` where `status` = 0") : false;
                    echo db_is_result($q) ? $q->num_rows : 0;
                ?>
            </span>
            </div>
            <!-- /.info-box-content -->
        </div>
        <!-- /.info-box -->
    </div>
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-users"></i></span>

            <div class="info-box-content">
            <span class="info-box-text">Verified Enrollees</span>
            <span class="info-box-number text-right">
                <?php 
                    $q = db_is_connected($conn) ? @$conn->query("SELECT * FROM `enrollee_list` where `status` = 1") : false;
                    echo db_is_result($q) ? $q->num_rows : 0;
                ?>
            </span>
            </div>
            <!-- /.info-box-content -->
        </div>
        <!-- /.info-box -->
    </div>
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-users"></i></span>

            <div class="info-box-content">
            <span class="info-box-text">In-Session</span>
            <span class="info-box-number text-right">
                <?php 
                    $q = db_is_connected($conn) ? @$conn->query("SELECT * FROM `enrollee_list` where `status` = 2") : false;
                    echo db_is_result($q) ? $q->num_rows : 0;
                ?>
            </span>
            </div>
            <!-- /.info-box-content -->
        </div>
        <!-- /.info-box -->
    </div>
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-success elevation-1"><i class="fas fa-users"></i></span>

            <div class="info-box-content">
            <span class="info-box-text">Completed</span>
            <span class="info-box-number text-right">
                <?php 
                    $q = db_is_connected($conn) ? @$conn->query("SELECT * FROM `enrollee_list` where `status` = 3") : false;
                    echo db_is_result($q) ? $q->num_rows : 0;
                ?>
            </span>
            </div>
            <!-- /.info-box-content -->
        </div>
        <!-- /.info-box -->
    </div>
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-users"></i></span>

            <div class="info-box-content">
            <span class="info-box-text">Cancelled</span>
            <span class="info-box-number text-right">
                <?php 
                    $q = db_is_connected($conn) ? @$conn->query("SELECT * FROM `enrollee_list` where `status` = 4") : false;
                    echo db_is_result($q) ? $q->num_rows : 0;
                ?>
            </span>
            </div>
            <!-- /.info-box-content -->
        </div>
        <!-- /.info-box -->
    </div>
</div>
