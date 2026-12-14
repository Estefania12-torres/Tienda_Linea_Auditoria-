<?php
// Se inicia la sesión para guardar la información del usuario que recién se registra.
require_once __DIR__ . '/session_security.php';
require_once __DIR__ . '/password_security.php';
start_secure_session();

// Se conecta con la base de datos para guardar al usuario nuevo.
include "db.php";

// Se valida si el formulario de registro fue enviado.
if (isset($_POST["f_name"])) {

	// Se reciben todos los datos enviados por el formulario.
	$f_name = $_POST["f_name"];
	$l_name = $_POST["l_name"];
	$email = $_POST['email'];
	$password = $_POST['password'];
	$repassword = $_POST['repassword'];
	$mobile = $_POST['mobile'];
	$address1 = $_POST['address1'];
	$address2 = $_POST['address2'];

	// Expresiones regulares para validar nombres, email y celular.
	$name = "/^[a-zA-Z ]+$/";
	$emailValidation = "/^[_a-z0-9-]+(\.[_a-z0-9-]+)*@[a-z0-9]+(\.[a-z]{2,4})$/";
	$number = "/^[0-9]+$/";

	// Se valida que no hayan campos vacíos.
	if(empty($f_name) || empty($l_name) || empty($email) || empty($password) || empty($repassword) ||
		empty($mobile) || empty($address1) || empty($address2)){
		echo "
			<div class='alert alert-warning'>
				<a href='#' class='close' data-dismiss='alert' aria-label='close'>&times;</a><b>PLease Fill all fields..!</b>
			</div>
		";
		exit();
	} else {
		// Se valida que el nombre tenga solo letras y espacios.
		if(!preg_match($name,$f_name)){
			echo "
			<div class='alert alert-warning'>
				<a href='#' class='close' data-dismiss='alert' aria-label='close'>&times;</a>
				<b>this $f_name is not valid..!</b>
			</div>
		";
			exit();
		}

		// Se valida que el apellido tenga solo letras y espacios.
		if(!preg_match($name,$l_name)){
			echo "
			<div class='alert alert-warning'>
				<a href='#' class='close' data-dismiss='alert' aria-label='close'>&times;</a>
				<b>this $l_name is not valid..!</b>
			</div>
		";
			exit();
		}

		// Se valida el formato del email.
		if(!preg_match($emailValidation,$email)){
			echo "
			<div class='alert alert-warning'>
				<a href='#' class='close' data-dismiss='alert' aria-label='close'>&times;</a>
				<b>this $email is not valid..!</b>
			</div>
		";
			exit();
		}

		// La contraseña debe tener al menos 12 caracteres y no ser común o fácil de adivinar.
		if(strlen($password) < 12 ){
			echo "
			<div class='alert alert-warning'>
				<a href='#' class='close' data-dismiss='alert' aria-label='close'>&times;</a>
				<b>La contraseña debe tener al menos 12 caracteres</b>
			</div>
		";
			exit();
		}

		// La comprobación de la contraseña también debe tener al menos 12 caracteres.
		if(strlen($repassword) < 12 ){
			echo "
			<div class='alert alert-warning'>
				<a href='#' class='close' data-dismiss='alert' aria-label='close'>&times;</a>
				<b>La contraseña debe tener al menos 12 caracteres</b>
			</div>
		";
			exit();
		}

		$common_passwords = array(
			'123456789012', '1234567890123', 'password1234', 'password12345',
			'qwerty123456', 'admin1234567', 'letmein12345', 'welcome12345',
			'iloveyou1234', 'monkey123456', 'dragon123456', 'baseball1234',
			'football1234', 'sunshine1234', 'princess1234', 'tienda123456',
			'contrasena12', 'contraseña12', 'abcdef123456', '000000000000'
		);
		$lower_password = strtolower($password);
		if (
			in_array($lower_password, $common_passwords, true) ||
			preg_match('/^(.)\1+$/', $password) ||
			$lower_password === strtolower($email) ||
			$lower_password === strtolower($f_name) ||
			$lower_password === strtolower($l_name)
		) {
			echo "
			<div class='alert alert-warning'>
				<a href='#' class='close' data-dismiss='alert' aria-label='close'>&times;</a>
				<b>La contraseña es muy común o fácil de adivinar</b>
			</div>
		";
			exit();
		}

		// Se valida que las dos contraseñas coincidan.
		if($password != $repassword){
			echo "
			<div class='alert alert-warning'>
				<a href='#' class='close' data-dismiss='alert' aria-label='close'>&times;</a>
				<b>password is not same</b>
			</div>
		";
			exit();
		}

		// Se valida que el móvil sea numérico.
		if(!preg_match($number,$mobile)){
			echo "
			<div class='alert alert-warning'>
				<a href='#' class='close' data-dismiss='alert' aria-label='close'>&times;</a>
				<b>Mobile number $mobile is not valid</b>
			</div>
		";
			exit();
		}

		// Se valida que el móvil tenga 10 dígitos.
		if(!(strlen($mobile) == 10)){
			echo "
			<div class='alert alert-warning'>
				<a href='#' class='close' data-dismiss='alert' aria-label='close'>&times;</a>
				<b>Mobile number must be 10 digit</b>
			</div>
		";
			exit();
		}

		// Se verifica si ya existe un usuario con ese email en la base de datos.
		$stmt_check = mysqli_prepare($con, "SELECT user_id FROM user_info WHERE email = ? LIMIT 1");
		mysqli_stmt_bind_param($stmt_check, "s", $email);
		mysqli_stmt_execute($stmt_check);
		$check_query = mysqli_stmt_get_result($stmt_check);
		$count_email = mysqli_num_rows($check_query);
		if($count_email > 0){
			echo "
			<div class='alert alert-danger'>
				<a href='#' class='close' data-dismiss='alert' aria-label='close'>&times;</a>
				<b>Email Address is already available Try Another email address</b>
			</div>
		";
			exit();
		} else {
			// Si no existe, se inserta el usuario en la base de datos.
			$password_hash = hash_project_password($password);
			$stmt_insert = mysqli_prepare($con,
				"INSERT INTO `user_info`
				(`user_id`, `first_name`, `last_name`, `email`,
				`password`, `mobile`, `address1`, `address2`)
				VALUES (NULL, ?, ?, ?, ?, ?, ?, ?)"
			);
			mysqli_stmt_bind_param(
				$stmt_insert,
				"sssssss",
				$f_name,
				$l_name,
				$email,
				$password_hash,
				$mobile,
				$address1,
				$address2
			);
			$run_query = mysqli_stmt_execute($stmt_insert);

			// Guarda la sesión del nuevo usuario para dejarlo logueado.
			if (!session_regenerate_id(true)) {
				throw new RuntimeException('Unable to renew the authenticated session.');
			}
			$_SESSION['_session_created_at'] = time();
			$_SESSION['_session_last_activity'] = time();
			unset($_SESSION['admin_csrf_token']);
			$_SESSION["role"] = "user";
			unset($_SESSION["admin_name"], $_SESSION["admin_email"]);
			$_SESSION["uid"] = mysqli_insert_id($con);
			$_SESSION["name"] = $f_name;

			// Si tenía productos en un carrito anónimo por IP, los asocia a su usuario.
			$ip_add = getenv("REMOTE_ADDR");
			$uid = $_SESSION["uid"];
			$update_cart_stmt = mysqli_prepare($con,
				"UPDATE cart SET user_id=? WHERE ip_add=? AND user_id=-1"
			);
			mysqli_stmt_bind_param($update_cart_stmt, "is", $uid, $ip_add);
			if(mysqli_stmt_execute($update_cart_stmt)){
				echo "register_success";
				echo "<script> location.href='store.php'; </script>";
                exit;
			}
		}
	}
}
?>



















































