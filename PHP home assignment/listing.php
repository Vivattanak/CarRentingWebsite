<?php
include_once("carstorage.php");
include_once("auth.php");
include_once("userstorage.php");
include_once("utils.php");
include_once("auth.php");
include_once("bookingstorage.php");
session_start();

$auth = new Auth(new UserStorage());

$cs = new CarStorage();
$cars = $cs->findAll();

// Retrieve filter values from GET request
$seats = isset($_GET['seats']) ? intval($_GET['seats']) : 0;
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$until_date = isset($_GET['until_date']) ? $_GET['until_date'] : '';
$gear_type = isset($_GET['gear_type']) ? $_GET['gear_type'] : '';
$minPrice = isset($_GET['minPrice']) ? intval($_GET['minPrice']) : 0;
$maxPrice = isset($_GET['maxPrice']) ? intval($_GET['maxPrice']) : 100000;

// For the number of seats, increment or decrement
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'increment') {
        $seats++;
    } elseif ($_GET['action'] === 'decrement' && $seats > 0) {
        $seats--;
    }
}

$bs = new BookingStorage();
$bookings = $bs->findAll();

//function to check if a car is booked
function isBooked($car, $bookings, $from_date, $until_date)
{
    foreach ($bookings as $booking) {
        if ($booking['car_id'] == $car['id']) {
            if (($from_date >= $booking['start-date'] && $from_date <= $booking['end-date']) ||
                ($until_date >= $booking['start-date'] && $until_date <= $booking['end-date']) ||
                ($from_date <= $booking['start-date'] && $until_date >= $booking['end-date'])
            ) {
                return true;
            }
        }
    }
    return false;
}

// Filter the cars array based on the criteria
$filtered_cars = array_filter($cars, function ($car) use ($seats, $from_date, $until_date, $gear_type, $minPrice, $maxPrice, $bookings) {
    if ($seats > 0 && $car['passengers'] != $seats) {
        return false;
    }

    if (!empty($from_date) && !empty($until_date) && isBooked($car, $bookings, $from_date, $until_date)) {
        return false;
    }
    if (!empty($gear_type) && $car['transmission'] != $gear_type) {
        return false;
    }
    if ($minPrice > 0 && $car['daily_price_huf'] < $minPrice) {
        return false;
    }
    if ($maxPrice < PHP_INT_MAX && $car['daily_price_huf'] > $maxPrice) {
        return false;
    }
    return true;
});

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>iKarRental</title>
    <link rel="stylesheet" type="text/css" href="style.css">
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

    <div class="main-content">
        <div class="hero">
            <h1>Rent cars easily!</h1>
            <a href="registeration.php" class="btn yellow">Registration</a>
        </div>
        <div class="filter">
            <form method="GET" action="listing.php" novalidate>
                <button class="btn" type="submit" name="action" value="decrement">-</button>
                <input type="number" placeholder="0" class="input seats" name="seats" id="seats" value="<?= $seats; ?>" readonly>
                <button class="btn" type="submit" name="action" value="increment">+</button>
                <span class="span_seat">seats</span>
                <span>from</span>
                <input type="date" class="input date" name="from_date" value="<?= $from_date; ?>" min="<?= date('Y-m-d'); ?>" id="from_date">
                <span>until</span>
                <input type="date" class="input date" name="until_date" value="<?= $until_date; ?>" min="<?= $from_date; ?>" id="until_date">
                <?php
                if (!empty($from_date) && !empty($until_date)) {
                    $current_date = date('Y-m-d');
                    if ($from_date < $current_date) {
                        echo "<p style='color:red; margin-left: 350px;'>The start date must be greater than the current date.</p>";
                    } elseif ($until_date < $from_date) {
                        echo "<p style='color:red; margin-left: 350px;'>The end date cannot be earlier than the start date.</p>";
                    }
                }
                ?>
                <br><br>
                <select class="input select" name="gear_type">
                    <option value="">Gear type</option>
                    <option value="Automatic" <?= $gear_type === 'Automatic' ? 'selected' : ''; ?>>Automatic</option>
                    <option value="Manual" <?= $gear_type === 'Manual' ? 'selected' : ''; ?>>Manual</option>
                </select>
                <input type="number" placeholder="14,000" class="input minPrice" name="minPrice" id="minPrice" value="<?= $minPrice; ?>">
                <span>-</span>
                <input type="number" placeholder="21,000" class="input maxPrice" name="maxPrice" id="maxPrice" value="<?= $maxPrice; ?>">
                <span>Ft</span>
                <button class="btn yellow" type="submit">Filter</button>
            </form>
        </div>
        <div class="car-grid">
            <?php foreach ($filtered_cars as $car): ?>
                <div class="car-card">
                    <a href="details.php?id=<?= $car['id']; ?>">
                        <img src="<?= $car['image']; ?>" alt="<?= $car['brand'] . ' ' . $car['model']; ?>">
                    </a>
                    <div class="info">
                        <p class="price"><?= number_format($car['daily_price_huf'], 0, '.', ','); ?> Ft</p>
                        <p class="details"><?= $car['brand']; ?> <strong><?= $car['model']; ?></strong>
                            <br><?= $car['passengers']; ?> seats - <?= $car['transmission']; ?>
                            <br> <?= "Fuel Type: " . $car['fuel_type']; ?>
                        </p>
                        <br>
                        <a href="details.php?id=<?= $car['id']; ?>" class="btn yellow">Book</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>

</html>