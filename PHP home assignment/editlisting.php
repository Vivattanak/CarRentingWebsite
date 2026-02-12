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

$errors = [];

//Handle submittion to update the car
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $brand = trim($_POST['brand']);
    $model = trim($_POST['model']);
    $year = $_POST['year'];
    $transmission = trim($_POST['gear_type']);
    $fuel_type = trim($_POST['fuel']);
    $passengers = $_POST['seats'];
    $daily_price_huf = $_POST['price'];
    if (!empty($_FILES['image']['name'])) {
        $image = $_FILES['image'];
    } else {
        $image = null;
    }

    if (empty($brand)) {
        $errors[] = "Brand is required";
    }
    if (empty($model)) {
        $errors[] = "Model is required";
    }
    
    if (empty($year)) {
        $errors[] = "Year is required";
    } elseif ($year < 1900 || $year > intval(date('Y'))) {
        $errors[] = "Invalid year";
    } elseif (!is_numeric($year)) {
        $errors[] = "Year must be a number";
    }

    if (empty($transmission)) {
        $errors[] = "Transmission is required";
    } elseif (!in_array($transmission, ['Manual', 'Automatic'])) {
        $errors[] = "Invalid transmission type";
    }

    if (empty($fuel_type)) {
        $errors[] = "Fuel type is required";
    } elseif (!in_array($fuel_type, ['Petrol', 'Diesel', 'Electric'])) {
        $errors[] = "Invalid fuel type";
    }

    if (empty($passengers)) {
        $errors[] = "Number of passengers is required";
    } elseif ($passengers <= 0) {
        $errors[] = "Number of passengers must be greater than 0";
    } elseif (!is_numeric($passengers)) {
        $errors[] = "Number of passengers must be a number";
    }

    if (empty($daily_price_huf)) {
        $errors[] = "Daily price is required";
    } elseif ($daily_price_huf <= 0) {
        $errors[] = "Daily price must be greater than 0";
    } elseif (!is_numeric($daily_price_huf)) {
        $errors[] = "Daily price must be a number";
    }

    if (empty($errors)) {
        $updated_car = [
            'id' => intval($carId),
            'brand' => $brand,
            'model' => $model,
            'year' => $year,
            'transmission' => $transmission,
            'fuel_type' => $fuel_type,
            'passengers' => $passengers,
            'daily_price_huf' => $daily_price_huf,
            'image' => $image ? 'images/' . basename($image['name']) : $car['image']
        ];

        // Move the uploaded image to the images directory if a new image is uploaded
        if (isset($image)) {
            move_uploaded_file($image['tmp_name'], $updated_car['image']);
        }

        // Update the car in the storage
        $cs->update($carId - 1, $updated_car);

        // Redirect to the listing page
        header("Location: editlisting.php?id=$carId");
        exit();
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
        <form method="POST" action="" enctype="multipart/form-data" novalidate>
            <div class="car-info">
                <h1>Brand: <input type="text" name="brand" value="<?= htmlspecialchars($brand); ?>"></h1>
                <h1>Model: <input type="text" name="model" value="<?= htmlspecialchars($model); ?>"></h1>
                <div class="car-specs">
                    <p>Fuel: 
                        <select name="fuel">
                            <option value="Petrol" <?= $fuel === 'Petrol' ? 'selected' : ''; ?>>Petrol</option>
                            <option value="Diesel" <?= $fuel === 'Diesel' ? 'selected' : ''; ?>>Diesel</option>
                            <option value="Electric" <?= $fuel === 'Electric' ? 'selected' : ''; ?>>Electric</option>
                        </select>
                    </p>
                    <p>Shifter: 
                        <select name="gear_type">
                            <option value="Manual" <?= $gear_type === 'Manual' ? 'selected' : ''; ?>>Manual</option>
                            <option value="Automatic" <?= $gear_type === 'Automatic' ? 'selected' : ''; ?>>Automatic</option>
                        </select>
                    </p>
                    <p>Year of manufacture: <input type="text" name="year" value="<?= htmlspecialchars($year); ?>" size="4"></p>
                    <p>Number of seats: <input type="text" name="seats" value="<?= htmlspecialchars($seats); ?>"></p>
                </div>
                <p class="price">HUF <input type="text" name="price" value="<?= htmlspecialchars($price); ?>">/day</p>
                <label for="image">Upload a new image:</label>
                <input type="file" id="image" name="image" accept="image/*">
                <?php if (!empty($errors)): ?>
                    <ul class="errors">
                        <?php foreach ($errors as $error): ?>
                            <li><?= $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <div class="actions">
                    <button type="submit" class="btn yellow">Update Car Info</button>
                </div>
            </div>
        </form>
    </div>
</body>

</html>