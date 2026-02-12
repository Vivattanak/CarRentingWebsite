<?php
session_start();
include_once("auth.php");
include_once("userstorage.php");
include_once("utils.php");
include_once("auth.php");
include_once("bookingstorage.php");
include_once("carstorage.php");

$auth = new Auth(new UserStorage());

if (!$auth->is_authenticated()) {
    redirect("login.php");
    exit();
}

if ($auth->is_admin()) {
    redirect("adminprofile.php");
    exit(); 
}

$us = new UserStorage();
$users = $us->findAll();
$user = $auth->authenticated_user();

$bs = new BookingStorage();
$bookings = $bs->findAll();
$booking = [];
foreach ($bookings as $b) {
    if ($b['user_email'] === $user['email']) {
        $booking[] = $b;
    }
}

$cs = new CarStorage();
$cars = $cs->findAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="header">
        <a href="listing.php" style="text-decoration: none; color: white;">
            <div class="logo">iKarRental</div>
        </a>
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

    <div class="container">
        <div class="profile-info">
            <img src="images/profile.jpg" alt="User Profile" class="profile-image">
            <h2>Logged in as</h2>
            <h1><?= htmlspecialchars($auth->authenticated_user()["full_name"]) ?></h1>
        </div>

        <div class="reservations">
            <h2>My reservations</h2>
            <div class="car-grid">
            <?php foreach ($booking as $b): ?>
                <?php $car = $cars[array_search($b['car_id'], array_column($cars, 'id'))]; ?>
                <div class="car-card">
                        <div class="image-container">
                            <img src="<?= htmlspecialchars($car['image']); ?>" alt="<?= htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>">
                            <div class="date-overlay">
                                <p><?= date('M.d', strtotime($b['start-date'])); ?> - <?= date('M.d', strtotime($b['end-date'])); ?></p>
                            </div>
                        </div>
                    <div class="info">
                        <p class="details"> <strong><?= $car['brand']; ?> <?= $car['model']; ?></strong><br><?= $car['passengers']; ?> seats - <?= $car['transmission']; ?></p>
                        <br>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        </div>
    </div>
</body>

</html>