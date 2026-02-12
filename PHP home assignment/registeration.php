<?php
//First registered email: q@q.q, password: q

session_start();
include_once("UserStorage.php");
include_once("auth.php");
include_once("utils.php");

$user_storage = new UserStorage();
$auth = new Auth($user_storage);

//Handle registering a new user
$errors = [];
if (count($_POST) > 0) {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm-password'];
    $name = explode(" ", $fullname);

    if (empty($fullname)) {
        $errors[] = "Full name is required.";
    } elseif (count($name) < 2 || count($name) > 3) {
        $errors[] = "Full name must contain 2 to 3 words.";
    }
    if (empty($email)) {
        $errors[] = "Email address is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address.";
    }
    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number.";
    } elseif (!preg_match('/[a-zA-Z]/', $password)) {
        $errors[] = "Password must contain at least one letter.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }
    if (empty($errors)) {
        $data = [
            'full_name' => $fullname,
            'email' => $email,
            'password' => $password
        ];
        if ($auth->register($data)) {
            redirect("login.php");
        } else {
            $errors[] = "Email address already exists.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration</title>
    <link rel="stylesheet" type="text/css" href="style.css">
</head>

<body>
    <div class="header">
        <?php if ($auth->is_admin()): ?>
            <a href="adminlisting.php" style="text-decoration: none; color: white;">
                <div class="logo">iKarRental</div>
            </a>
        <?php else: ?>
            <a href="listing.php" style="text-decoration: none; color: white;">
                <div class="logo">iKarRental</div>
            </a>
        <?php endif; ?>
        <div class="menu">
            <?php if ($auth->is_authenticated()): ?>
                <div class="profile-logout">
                    <a href="<?= $auth->is_admin() ? 'adminlisting.php' : 'profile.php'; ?>">
                        <img src="images/profile.jpg" alt="User Profile" class="profile-pic">
                    </a>
                    <a href="logout.php" class="btn logout">Logout</a>
                </div>
            <?php else: ?>
                <a href="login.php" class="btn">Login</a>
                <a href="registeration.php" class="btn yellow">Registration</a>
            <?php endif; ?>
        </div>
    </div>
    <!-- Registration Form -->
    <h2 class="register_title">Registration</h2>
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
        <form action="registeration.php" method="post" novalidate>
            <label for="fullname">Full name</label> <br>
            <input type="text" id="fullname" name="fullname" placeholder="Your Full Name" required> <br>

            <label for="reg-email">Email address</label> <br>
            <input type="email" id="reg-email" name="email" placeholder="your.email@example.com" required> <br>

            <label for="reg-password">Password</label> <br>
            <input type="password" id="reg-password" name="password" placeholder="******" required> <br>

            <label for="confirm-password">Password again</label> <br>
            <input type="password" id="confirm-password" name="confirm-password" placeholder="******" required> <br>

            <button type="submit" class="btn yellow">Registration</button>
        </form>
    </div>
</body>

</html>