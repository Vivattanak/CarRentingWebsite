<?php
session_start();
include_once("carstorage.php");
include_once("auth.php");
include_once("utils.php");
include_once("userstorage.php");
include_once("BookingStorage.php");

$auth = new Auth(new UserStorage());

$cs = new CarStorage();
$cars = $cs->findAll();

//Retrieve the car data
if (isset($_GET['id'])) {
    $carId = $_GET['id'];
    $car = $cs->findById($carId - 1);
    if ($car) {
        $brand = $car['brand'];
        $model = $car['model'];
        $year = $car['year'];
        $seats = $car['passengers'];
        $price = $car['daily_price_huf'];
        $gear_type = $car['transmission'];
        $fuel = $car['fuel_type'];
        $image = $car['image'];
    } else {
        echo "Car not found.";
        exit;
    }
} else {
    echo "No car ID provided.";
    exit;
}

$currentDate = date("Y-m-d");

$errors = [];
$bs = new BookingStorage();
$bookings = $bs->findAll();

//Find the list of dates where the car is already booked
$unavailable_dates = [];
foreach ($bookings as $booking) {
    if ($booking['car_id'] == $carId) {
        $start = new DateTime($booking['start-date']);
        $end = new DateTime($booking['end-date']);
        $interval = new DateInterval('P1D');
        $period = new DatePeriod($start, $interval, $end->add($interval));
        foreach ($period as $date) {
            $unavailable_dates[] = $date->format('Y-m-d');
        }
    }
}

//Handle submittion to add a new booking
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$auth->is_authenticated()) {
        redirect("login.php");
        exit(); 
    }

    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];

    if (empty($start_date)) {
        $errors[] = "Start date is required.";
    }
    if (empty($end_date)) {
        $errors[] = "End date is required.";
    }
    if ($start_date < $currentDate) {
        $errors[] = "Start date must be in the future.";
    }
    if ($end_date < $start_date) {
        $errors[] = "End date must be after the start date.";
    }

    if (in_array($start_date, $unavailable_dates) || in_array($end_date, $unavailable_dates)) {
        $errors[] = "Selected dates are already booked!";
    }

    if (empty($errors)) {
        $new_booking = [
            'start-date' => $start_date,
            'end-date' => $end_date,
            'user_email' => $auth->get_email(),
            'car_id' => $_GET['id']
        ];

        $bs->add($new_booking);
        $_SESSION['car_info'] = [
            'brand' => $brand,
            'model' => $model,
            'year' => $year,
            'seats' => $seats,
            'price' => $price,
            'gear_type' => $gear_type,
            'fuel' => $fuel,
            'image' => $image
        ];
        redirect("successbooking.php?id=" . $_GET['id']);
    } else {
        $_SESSION['errors'] = $errors;
        redirect("failedbooking.php?id=" . $_GET['id']);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Car Details</title>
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

    <div class="details-container">
        <div class="car-image">
            <img src="<?= htmlspecialchars($car['image']); ?>" alt="<?= htmlspecialchars($brand . ' ' . $model); ?>">
        </div>
        <div class="car-info">
            <h1><?= htmlspecialchars($brand . ' ' . $model); ?></h1>
            <div class="car-specs">
                <p>Fuel: <?= htmlspecialchars($fuel); ?></p>
                <p>Shifter: <?= htmlspecialchars($gear_type); ?></p>
                <p>Year of manufacture: <?= htmlspecialchars($year); ?></p>
                <p>Number of seats: <?= htmlspecialchars($seats); ?></p>
            </div>
            <p class="price">HUF <?= number_format($price, 0, '.', ','); ?>/day</p>

            <div class="actions">
                <form method="POST" action="" novalidate>
                    <label for="start_date">Start Date:</label>
                    <input type="date" id="start_date" name="start_date" min="<?= $currentDate; ?>">
                    <label for="end_date">End Date:</label>
                    <input type="date" id="end_date" name="end_date" min="<?= $currentDate; ?>">
                    <?php if (!$auth->is_authenticated()): ?>
                        <p>Please login to book the car.</p>
                    <?php else: ?>
                        <button type="submit" class="btn yellow">Book it</button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</body>
</html>