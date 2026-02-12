<?php
//user for testing: q@q.q, password: q
session_start();
include_once("UserStorage.php");
include_once("auth.php");
include_once("utils.php");

$user_storage = new UserStorage();
$auth = new Auth($user_storage);

//Method to handle login and validation
$errors = [];
if (count($_POST) > 0) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email)) {
        $errors[] = "Email address is required.";
    }  elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address.";
    }

    if (empty($password)) {
        $errors[] = "Password is required.";
    }
    if (empty($errors)) {
        $auth_user = $auth->authenticate($email, $password);
        if (!$auth_user) {
            $errors['global'] = "Login error";
          } else {
            $auth->login($auth_user);
            if ($auth_user['admin_status']) {
              redirect('adminprofile.php');
            } else {
            redirect('profile.php');
            }
          }
    }
}

if ($auth->is_authenticated()) {
    if ($auth->is_admin()) {
        redirect('adminprofile.php');
    } else {
        redirect('profile.php');
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="header">
        <a href="listing.php" style="text-decoration: none; color: white;">
            <div class="logo">iKarRental</div>
        </a>
        <div class="menu">
            <a href="login.php" class="btn">Login</a>
            <a href="registeration.php" class="btn yellow">Registration</a>
        </div>
    </div>
    <!-- Login Form -->
    <h2 class="login_title">Login</h2>
    <div class="form-container">
        <?php if (!empty($errors)): ?>
            <div class="errors">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form action="login.php" method="post" novalidate>
            <label for="email">Email address</label> <br>
            <input type="email" id="email" name="email" placeholder="your.email@example.com" required> <br>
            
            <label for="password">Password</label> <br>
            <input type="password" id="password" name="password" placeholder="******" required> <br>
            
            <button type="submit" class="btn yellow">Login</button> <br>
        </form>
    </div>
</body>
</html>