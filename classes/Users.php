<?php
require_once('../config.php');
Class Users extends DBConnection {
	private $settings;
	public function __construct(){
		global $_settings;
		$this->settings = $_settings;
		parent::__construct();
		if (function_exists('mysqli_report')) {
			mysqli_report(MYSQLI_REPORT_OFF);
		}
	}
	public function __destruct(){
		parent::__destruct();
	}
	public function save_users(){
		if(!db_is_connected($this->conn)){
			return 2;
		}
		if(!isset($_POST['status']) && $this->settings->userdata('login_type') == 1){
			$_POST['status'] = 1;
			$_POST['type'] = 2;
		}
		extract($_POST);
		$oid = $id ?? '';
		$cols = array();
		$vals = array();
		$sets = array();
		if(isset($oldpassword)){
			if(md5($oldpassword) != $this->settings->userdata('password')){
				return 4;
			}
		}
		$username_esc = $this->conn->real_escape_string($username ?? '');
		$id_cond = (!empty($id) && $id>0) ? " and id!= '" . $this->conn->real_escape_string($id) . "' " : "";
		$chk_res = $this->conn->query("SELECT * FROM `users` where username ='{$username_esc}' {$id_cond}");
		$chk = db_is_result($chk_res) ? $chk_res->num_rows : 0;
		if($chk > 0){
			return 3;
			exit;
		}
		foreach($_POST as $k => $v){
			if(in_array($k,array('firstname','middlename','lastname','username','type'))){
				$v_esc = $this->conn->real_escape_string($v);
				$cols[] = "`{$k}`";
				$vals[] = "'{$v_esc}'";
				$sets[] = "`{$k}` = '{$v_esc}'";
			}
		}
		if(!empty($password)){
			$password_hash = md5($password);
			$cols[] = "`password`";
			$vals[] = "'{$password_hash}'";
			$sets[] = "`password` = '{$password_hash}'";
		}

		if(empty($id)){
			$qry = $this->conn->query("INSERT INTO users (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")");
			if($qry){
				$id = $this->conn->insert_id;
				$this->settings->set_flashdata('success','User Details successfully saved.');
				$resp['status'] = 1;
			}else{
				$resp['status'] = 2;
			}

		}else{
			$id_esc = $this->conn->real_escape_string($id);
			$qry = $this->conn->query("UPDATE users SET " . implode(' , ', $sets) . " WHERE id = '{$id_esc}'");
			if($qry){
				$this->settings->set_flashdata('success','User Details successfully updated.');
				if($id == $this->settings->userdata('id')){
					foreach($_POST as $k => $v){
						if($k != 'id'){
							if(!empty($data)) $data .=" , ";
							$this->settings->set_userdata($k,$v);
						}
					}
					
				}
				$resp['status'] = 1;
			}else{
				$resp['status'] = 2;
			}
			
		}
		
		if(isset($_FILES['img']) && $_FILES['img']['tmp_name'] != ''){
			$fname = 'uploads/avatar-'.$id.'.png';
			$dir_path =base_app. $fname;
			$upload = $_FILES['img']['tmp_name'];
			$type = mime_content_type($upload);
			$allowed = array('image/png','image/jpeg');
			if(!in_array($type,$allowed)){
				$resp['msg'].=" But Image failed to upload due to invalid file type.";
			}else{
				$new_height = 200; 
				$new_width = 200; 
		
				list($width, $height) = getimagesize($upload);
				$t_image = imagecreatetruecolor($new_width, $new_height);
				imagealphablending( $t_image, false );
				imagesavealpha( $t_image, true );
				$gdImg = ($type == 'image/png')? imagecreatefrompng($upload) : imagecreatefromjpeg($upload);
				imagecopyresampled($t_image, $gdImg, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
				if($gdImg){
						if(is_file($dir_path))
						unlink($dir_path);
						$uploaded_img = imagepng($t_image,$dir_path);
						imagedestroy($gdImg);
						imagedestroy($t_image);
				}else{
				$resp['msg'].=" But Image failed to upload due to unkown reason.";
				}
			}
			if(isset($uploaded_img)){
				$avatar_val = $this->conn->real_escape_string($fname . '?v=' . time());
				$id_esc = $this->conn->real_escape_string($id);
				$this->conn->query("UPDATE users set `avatar` = '{$avatar_val}' where id = '{$id_esc}' ");
				if($id == $this->settings->userdata('id')){
						$this->settings->set_userdata('avatar',$fname);
				}
			}
		}
		if(isset($resp['msg']))
		$this->settings->set_flashdata('success',$resp['msg']);
		return  $resp['status'];
	}
	public function delete_users(){
		if(!db_is_connected($this->conn)){
			return json_encode(array('status'=>'failed'));
		}
		extract($_POST);
		$id_esc = $this->conn->real_escape_string($id ?? '');
		$av_res = $this->conn->query("SELECT avatar FROM users where id = '{$id_esc}'");
		$avatar = (db_is_result($av_res) && $av_row = $av_res->fetch_array()) ? $av_row['avatar'] : '';
		$qry = $this->conn->query("DELETE FROM users where id = '{$id_esc}'");
		if($qry){
			if(!empty($avatar)){
				$avatar = explode("?",$avatar)[0];
				if(is_file(base_app.$avatar))
					unlink(base_app.$avatar);
			}
			$this->settings->set_flashdata('success','User Details successfully deleted.');
			$resp['status'] = 'success';
		}else{
			$resp['status'] = 'failed';
		}
		return json_encode($resp);
	}
	public function verify_user(){
		if(!db_is_connected($this->conn)){
			return json_encode(array('status'=>'failed'));
		}
		extract($_POST);
		$id_esc = $this->conn->real_escape_string($id ?? '');
		$update = $this->conn->query("UPDATE `users` set `status` = 1 where id = '{$id_esc}'");
		if($update){
			$this->settings->set_flashdata('success','User has successfully verified.');
			$resp['status'] = 'success';
		}else{
			$resp['status'] = 'failed';
		}
		return json_encode($resp);
	}
	
}

$users = new users();
$action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
switch ($action) {
	case 'save':
		echo $users->save_users();
	break;
	case 'delete':
		echo $users->delete_users();
	break;
	case 'verify_user':
		echo $users->verify_user();
	break;
	default:
		// echo $sysset->index();
		break;
}
