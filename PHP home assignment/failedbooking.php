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
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Failed Booking</title>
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
                <img src="images/xmark.png" alt="Success" class="checkmark-icon">
            </div>
        </div>
        <h1>Booking failed!</h1>
        <p>
            The <b><?= htmlspecialchars($brand . ' ' . $model); ?></b> is not available for the interval
            (<b><?= htmlspecialchars($b_start_date . ' - ' . $b_end_date); ?></b>). Try entering another interval or search for another vehicle.
            <br>Errors: 
            <?php if (isset($_SESSION['errors'])): ?>
        <ul>
            <?php foreach ($_SESSION['errors'] as $error): ?>
                <li><?= $error ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    </p>
    <?php if ($auth->is_admin()): ?>
        <a href="adminlisting.php" class="btn">Back to the vehicle side</a>
    <?php else: ?>
        <a href="listing.php" class="btn">Back to the vehicle side</a>
    <?php endif; ?>
    </div>
</body>

</html>