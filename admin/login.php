<?php 
require_once('../config.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
    require_once('../classes/Login.php');
    $auth = new Login();
    $login_res = json_decode($auth->login(), true);
    if ($login_res && $login_res['status'] === 'success') {
        redirect('admin/index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="" style="height: auto;">
 <?php require_once('inc/header.php') ?>
<body class="hold-transition ">
  <script>
    start_loader()
  </script>
  <style>
    html, body{
      height:calc(100%) !important;
      width:calc(100%) !important;
    }
    body{
      background-image: linear-gradient(rgba(15, 23, 42, 0.45), rgba(15, 23, 42, 0.55)), url("<?php echo validate_image($_settings->info('cover'), 'uploads/car-cover.jpg') ?>");
      background-size:cover;
      background-position:center center;
      background-attachment:fixed;
      background-repeat:no-repeat;
    }
    .login-title{
      text-shadow: 2px 2px 8px rgba(0,0,0,0.85)
    }
    #login{
      flex-direction:column !important
    }
    #logo-img{
        height:130px;
        width:130px;
        object-fit:contain;
        object-position:center center;
        border-radius:100%;
        background: rgba(255,255,255,0.95);
        padding: 8px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.45);
    }
    #login .col-7,#login .col-5{
      width: 100% !important;
      max-width:unset !important
    }
  </style>
  <div class="h-100 d-flex align-items-center w-100" id="login">
    <div class="col-7 h-100 d-flex align-items-center justify-content-center">
      <div class="w-100">
        <center><img src="<?= validate_image($_settings->info('logo'), 'uploads/car-logo.jpg') ?>" alt="Driving School Logo" id="logo-img"></center>
        <h1 class="text-center py-5 login-title"><b><?php echo $_settings->info('name') ?> - Admin</b></h1>
      </div>
      
    </div>
    <div class="col-5 h-100 bg-gradient">
      <div class="d-flex w-100 h-100 justify-content-center align-items-center">
        <div class="card col-sm-12 col-md-6 col-lg-3 card-outline card-primary">
          <div class="card-header">
            <h4 class="text-purle text-center"><b>Login</b></h4>
          </div>
          <div class="card-body">
            <form id="login-frm" action="" method="post">
              <div class="input-group mb-3">
                <input type="text" class="form-control" autofocus name="username" placeholder="Username">
                <div class="input-group-append">
                  <div class="input-group-text">
                    <span class="fas fa-user"></span>
                  </div>
                </div>
              </div>
              <div class="input-group mb-3">
                <input type="password" class="form-control" name="password" placeholder="Password">
                <div class="input-group-append">
                  <div class="input-group-text">
                    <span class="fas fa-lock"></span>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-8">
                  <a href="<?php echo base_url ?>index.php">Go to Website</a>
                </div>
                <!-- /.col -->
                <div class="col-4">
                  <button type="submit" class="btn btn-primary btn-block">Sign In</button>
                </div>
                <!-- /.col -->
              </div>
              <div class="mt-3 text-center">
                <small class="text-muted d-block border-top pt-2">
                  <i class="fas fa-info-circle mr-1 text-primary"></i> Default: <b>admin</b> / <b>admin123</b>
                </small>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

<!-- Bootstrap 4 -->
<script src="<?php echo base_url ?>plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="<?php echo base_url ?>dist/js/adminlte.min.js"></script>

<script>
  $(document).ready(function(){
    end_loader();
  })
</script>
</body>
</html>