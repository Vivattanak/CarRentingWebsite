<?php
session_start();
include_once("utils.php");
include_once("CarStorage.php");
include_once("utils.php");
include_once("auth.php");
include_once("userstorage.php");
include_once("BookingStorage.php");

if (!isset($_GET['id'])) {
    echo "No booking ID provided.";
    exit;
}

$auth = new Auth(new UserStorage());

if(!$auth->is_authenticated() || !$auth->is_admin()) {
    redirect("login.php");
    exit();
}

//Find the booking and delete it
$bs = new BookingStorage();
$bookings = $bs->findAll();

$bookingID = $_GET['id'];
$bookingfound = false;

foreach ($bookings as $booking) {
    if ($booking['id'] == $bookingID) {
        $bookingfound = true;
        $bs->delete($bookingID);
        break;
    }
}

if ($bookingfound) {
    redirect("adminprofile.php");
} else {
    echo "Booking not found.";
}
?>