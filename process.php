<?php
	// For debugging
	echo "<pre>";
	print_r($_POST);
	echo "</pre>";
	
	if (isset($_POST['review'])) {
		include('conn.php');

		$name = $_POST['reviewerName'];
		$travelerType = $_POST['travelerType'];
		$roomTypeID = $_POST['roomStayed'];
		$rating = (int) $_POST['starRating'];
		$message = $_POST['reviewMessage'];
		// TODO: created_at

		// TODO: confirm with JS
		$isPublished = 1;

		$stmt = mysqli_prepare(
			$connection,
			"INSERT INTO review (reviewer_name, traveler_type, rating, `message`, created_at, is_published, room_type_id) VALUES (?, ?, ?, ?, '2026-12-01 15:23:59', ?, ?)"
			);
		
		$bind_result = mysqli_stmt_bind_param(
			$stmt,
			"ssisii",
			$name, $travelerType, $rating, $message, $isPublished, $roomTypeID);

		if ($bind_result) {
			echo "[BIND] Success.\n";
		} else {
			echo "[BIND] Something went wrong.\n";
		}

		$result = mysqli_stmt_execute($stmt);

		if ($result) {
			echo "Success.\n";
		} else {
			echo "Something went wrong.\n";
		}
	}
?>