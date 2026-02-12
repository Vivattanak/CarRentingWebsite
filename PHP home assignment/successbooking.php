<?php
session_start();
include_once("carstorage.php");
include_once("auth.php");
include_once("utils.php");
include_once("userstorage.php");
include_once("BookingStorage.php");

$auth = new Auth(new UserStorage());

$cs = new CarStorage();
$cars = $cs->findById($_GET['id'] - 1);

$brand = $cars['brand'];
$model = $cars['model'];
$daily_price = $cars['daily_price_huf'];

$bs = new BookingStorage();
$bookings = $bs->findAll();
$booking = end($bookings);

$b_start_date1 = $booking['start-date'];
$b_start_date = str_replace('-', '.', $b_start_date1);
$b_end_date1 = $booking['end-date'];
$b_end_date = str_replace('-', '.', $b_end_date1);

$start_date = new DateTime($booking['start-date']);
$end_date = new DateTime($booking['end-date']);
$interval = $start_date->diff($end_date);
$days = $interval->days + 1;

$price = $days * $daily_price;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Successful Booking</title>
    <link rel="stylesheet" href="style.css">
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
                    <a href="adminlisting.php">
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

    <div class="container success-page">
        <div class="icon">
            <div class="circle">
                <img src="images/checkmark.png" alt="Success" class="checkmark-icon">
            </div>
        </div>
        <h1>Successful booking!</h1>
        <p>Thank you for booking the <b><?= htmlspecialchars($brand . ' ' . $model); ?></b>!
            Your booking is confirmed for the interval (<b><?= htmlspecialchars($b_start_date . ' - ' . $b_end_date); ?></b>).
            Track your reservations in your profile page. <br>
            Numbers of days booked: <b><?= htmlspecialchars($days); ?> </b> days.
        </p>
        <p class="price">Total Price: <?= htmlspecialchars($price); ?> HUF</p>
        <?php if ($auth->is_admin()): ?>
            <a href="adminprofile.php" class="btn">My Profile</a>
        <?php else: ?>
            <a href="profile.php" class="btn">My Profile</a>
        <?php endif; ?>
    </div>
</body>

</html>