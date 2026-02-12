<?php
session_start();
include_once("utils.php");
include_once("CarStorage.php");
include_once("utils.php");
include_once("auth.php");
include_once("userstorage.php");

if (!isset($_GET['id'])) {
    echo "No car ID provided.";
    exit;
}

$auth = new Auth(new UserStorage());

if(!$auth->is_authenticated() || !$auth->is_admin()) {
    redirect("login.php");
    exit();
}

//Find the car and delete it
$cs = new CarStorage();
$cars = $cs->findAll();

$carID = $_GET['id'];
$carFound = false;

foreach ($cars as $car) {
    if ($car['id'] == $carID) {
        $carFound = true;
        $cs->delete($carID - 1);
        break;
    }
}

if ($carFound) {
    redirect("adminlisting.php");
} else {
    echo "Car not found.";
}
?>