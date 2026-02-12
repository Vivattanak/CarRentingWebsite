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

// Increase or decrease the number of seats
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

$errors = [];

// Handle the add car form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_car'])) {

    if (empty($_POST['brand'])) {
        $errors[] = "Brand is required.";
    }
    if (empty($_POST['model'])) {
        $errors[] = "Model is required.";
    }
    if (empty($_POST['year'])) {
        $errors[] = "Year is required.";
    } elseif (!is_numeric($_POST['year'])) {
        $errors[] = "Year must be a number.";
    }
    if (empty($_POST['passengers'])) {
        $errors[] = "Passengers is required.";
    } elseif (!is_numeric($_POST['passengers'])) {
        $errors[] = "Passengers must be a number.";
    }
    if (empty($_POST['transmission'])) {
        $errors[] = "Transmission is required.";
    }
    if (empty($_POST['fuel_type'])) {
        $errors[] = "Fuel Type is required.";
    }
    if (empty($_POST['daily_price_huf'])) {
        $errors[] = "Daily Price is required.";
    } else if (!is_numeric($_POST['daily_price_huf'])) {
        $errors[] = "Daily Price must be a number.";
    }
    if (empty($_FILES['image']['name'])) {
        $errors[] = "Image is required.";
    }

    $brand = trim($_POST['brand']);
    $model = trim($_POST['model']);
    $year = intval($_POST['year']);
    $transmission = trim($_POST['transmission']);
    $fuel_type = trim($_POST['fuel_type']);
    $passengers = intval($_POST['passengers']);
    $daily_price_huf = intval($_POST['daily_price_huf']);
    $image = $_FILES['image'];
    
    if (empty($errors)) {
        $new_car_id = count($keys) > 0 ? max($keys) + 3 : 1;
        $new_car = [
            'id' => $new_car_id,
            'brand' => $brand,
            'model' => $model,
            'year' => $year,
            'transmission' => $transmission,
            'fuel_type' => $fuel_type,
            'passengers' => $passengers,
            'daily_price_huf' => $daily_price_huf,
            'image' => 'images/' . basename($image['name'])
        ];

        move_uploaded_file($_FILES['image']['tmp_name'], $new_car['image']);

        $cs->add($new_car);

        header("Location: adminlisting.php");
        exit();

    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Listing</title>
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
        <div class="hero">
            <h1>Rent cars easily!</h1>
            <a href="registeration.php" class="btn yellow">Registration</a>
        </div>
        <div class="filter">
            <form method="GET" action="adminlisting.php" novalidate>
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

        <!-- Car Cards Section -->
        <div class="car-grid">
            <?php foreach ($filtered_cars as $car): ?>
                <div class="car-card">
                    <form method="POST" action="" novalidate>
                    <a href="details.php?id=<?= $car['id']; ?>">
                        <div class="image-container">
                            <img src="<?= htmlspecialchars($car['image']); ?>" alt="<?= htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>">
                            <div class="button-overlay">
                                <a href="editlisting.php?id=<?= $car['id']; ?>" class="btn">Edit</a>
                                <a href="deletelisting.php?id=<?= $car['id']; ?>" class="btn red">Delete</a>
                            </div>
                        </div>
                    </a>
                    </form>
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
            <form method="POST" action="" novalidate>
                <button type="submit" name="show_modal" value="1" style="border: none; background: none; cursor: pointer;">
                    <div class="add-car">
                        <img src="images/plus.png" alt="Add new car" class="add-car">
                    </div>
                </button>
            </form>
            <?php if (isset($_POST['show_modal'])): ?>
                <div id="addCarModal" class="modal" style="display: block;">
                    <div class="modal-content">
                        <form method="POST" action="" enctype="multipart/form-data" novalidate>
                            <label for="brand">Brand:</label>
                            <input type="text" id="brand" name="brand">
                            <label for="model">Model:</label>
                            <input type="text" id="model" name="model">
                            <label for="year">Year:</label>
                            <input type="number" id="year" name="year">
                            <label for="passengers">Passengers:</label>
                            <input type="number" id="passengers" name="passengers">
                            <label for="transmission">Transmission:</label>
                            <select id="transmission" name="transmission">
                                <option value="Automatic">Automatic</option>
                                <option value="Manual">Manual</option>
                            </select>
                            <label for="fuel_type">Fuel Type:</label>
                            <select id="fuel_type" name="fuel_type">
                                <option value="Petrol">Petrol</option>
                                <option value="Diesel">Diesel</option>
                                <option value="Electric">Electric</option>
                            </select><br>
                            <label for="daily_price_huf">Daily Price (HUF):</label>
                            <input type="number" id="daily_price_huf" name="daily_price_huf">
                            <label for="image">Image:</label>
                            <input type="file" id="image" name="image" accept="image/*">
                            <button type="submit" name="add_car" class="btn yellow">Add Car</button>
                        </form>
                    </div>
                </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="errors">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    </div>
</body>

</html>