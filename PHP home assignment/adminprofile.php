<?php
session_start();
include_once("carstorage.php");
include_once("auth.php");
include_once("utils.php");
include_once("userstorage.php");
include_once("BookingStorage.php");

$auth = new Auth(new UserStorage());

if (!$auth->is_authenticated() || !$auth->is_admin()) {
    redirect("login.php");
    exit();
}

$cs = new CarStorage();
$cars = $cs->findAll();
$keys = array_keys($cars);

$seats = isset($_GET['seats']) ? intval($_GET['seats']) : 0;
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$until_date = isset($_GET['until_date']) ? $_GET['until_date'] : '';
$gear_type = isset($_GET['gear_type']) ? $_GET['gear_type'] : '';
$minPrice = isset($_GET['minPrice']) ? intval($_GET['minPrice']) : 0;
$maxPrice = isset($_GET['maxPrice']) ? intval($_GET['maxPrice']) : 100000;

$bs = new BookingStorage();
$bookings = $bs->findAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" type="text/css" href="style.css">
</head>

<body>
    <div class="header">
        <a href="adminlisting.php" style="text-decoration: none; color: white;">
            <div class="logo">iKarRental</div>
        </a>
        <div class="menu">
            <?php if ($auth->is_authenticated()): ?>
                <div class="profile-logout">
                    <a href="adminprofile.php">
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

    <div class="main-content">
        <div class="profile-info">
            <img src="images/profile.jpg" alt="User Profile" class="profile-image">
            <h2>Logged in as</h2>
            <h1><?= htmlspecialchars($auth->authenticated_user()["full_name"]) ?></h1>
        </div>

        <!-- Car Cards Section -->
        <div class="reservations">
            <h2 style="margin-left: 50px;">All reservations</h2>
            <div class="car-grid">
                <?php foreach ($bookings as $b): ?>
                    <?php 
                    $car = null;
                    foreach ($cars as $c) {
                        if ($c['id'] == $b['car_id']) {
                            $car = $c;
                            break;
                        }
                    }
                    if ($car): ?>
                        <div class="car-card">
                            <div class="image-container">
                                <img src="<?= htmlspecialchars($car['image']); ?>" alt="<?= htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>">
                                <div class="date-overlay">
                                    <p><?= date('M.d', strtotime($b['start-date'])); ?> - <?= date('M.d', strtotime($b['end-date'])); ?></p>
                                </div>
                                <div class="button-overlay">
                                    <a href="deletebooking.php?id=<?= $b['id']; ?>" class="btn red">Delete</a>
                                </div>
                            </div>
                            <div class="info">
                                <p class="details"> <strong><?= $car['brand']; ?> <?= $car['model']; ?></strong><br><?= $car['passengers']; ?> seats - <?= $car['transmission']; ?>
                                    <br><?= "Booked By: " . $b['user_email']; ?>
                                </p>
                                <br>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            </div>

        </div>
</body>

</html>