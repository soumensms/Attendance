<?php
// Handle form submission
require_once '../db.php';

    $location_name = $conn->real_escape_string($_POST['location_name']);
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];
    $description = $conn->real_escape_string($_POST['description']);

    $sql = "INSERT INTO locations (location_name, latitude, longitude, description)
            VALUES ('$location_name', '$latitude', '$longitude', '$description')";

    if ($conn->query($sql) === TRUE) {
        echo "<div class='alert alert-success'>Location added successfully.</div>";
    } else {
        echo "<div class='alert alert-danger'>Error: " . $conn->error . "</div>";
    }

    $conn->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Location</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
  <h2 class="mb-4">Add New Location</h2>
  <form method="post" action="">
    <div class="mb-3">
      <label for="location_name" class="form-label">Location Name</label>
      <input type="text" class="form-control" id="location_name" name="location_name" required>
    </div>
    <div class="mb-3">
      <label for="latitude" class="form-label">Latitude</label>
      <input type="number" step="0.000001" class="form-control" id="latitude" name="latitude" required>
    </div>
    <div class="mb-3">
      <label for="longitude" class="form-label">Longitude</label>
      <input type="number" step="0.000001" class="form-control" id="longitude" name="longitude" required>
    </div>
    <div class="mb-3">
      <label for="description" class="form-label">Description</label>
      <textarea class="form-control" id="description" name="description" rows="3"></textarea>
    </div>
    <button type="submit" class="btn btn-primary">Add Location</button>
  </form>
</div>
</body>
</html>
