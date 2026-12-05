<?php
	if (isset($_POST['book_room'])) {
		include('conn.php');

		$checkIn = $_POST['check_in'];
		$checkOut = $_POST['check_out'];
		$numGuests = (int) $_POST['num_guests'];
		$numRooms = (int) $_POST['num_rooms'];
		$roomCode = $_POST['room_code'];
		$fullName = trim($_POST['full_name']);
		$email = trim($_POST['email']);
		$mobile = trim($_POST['mobile_number']);
		$addons = isset($_POST['addons']) ? $_POST['addons'] : [];

		// validate dates
		$start = new DateTime($checkIn);
		$end = new DateTime($checkOut);
		$nights = (int) $start->diff($end)->format('%r%a');
		if ($nights <= 0 || $numGuests < 1 || $numRooms < 1) {
			header("Location: booking.php?error=invalid_dates");
			exit;
		}

		// get room type from database
		$stmtRoom = mysqli_prepare($connection, "SELECT room_type_id, base_rate, max_capacity FROM room_type WHERE code = ?");
		mysqli_stmt_bind_param($stmtRoom, "s", $roomCode);
		mysqli_stmt_execute($stmtRoom);
		$roomRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtRoom));

		if (!$roomRow || ($roomRow['max_capacity'] * $numRooms < $numGuests)) {
			header("Location: booking.php?error=capacity");
			exit;
		}

		$roomTypeId = (int) $roomRow['room_type_id'];
		$baseRate = (float) $roomRow['base_rate'];

		// get rate policies from database (fallback to 15% weekend, 10% service)
		$weekendRate = 0.15;
		$serviceRate = 0.10;
		$policyQuery = mysqli_query($connection, "SELECT name, value FROM rate_policy");
		if ($policyQuery) {
			while ($policy = mysqli_fetch_assoc($policyQuery)) {
				if ($policy['name'] === 'weekend_surcharge') {
					$weekendRate = (float) $policy['value'];
				} elseif ($policy['name'] === 'service_charge') {
					$serviceRate = (float) $policy['value'];
				}
			}
		}

		// count Friday (5) and Saturday (6) nights
		$weekendNights = 0;
		$dayCursor = clone $start;
		for ($i = 0; $i < $nights; $i++) {
			$dayOfWeek = (int) $dayCursor->format('N');
			if ($dayOfWeek === 5 || $dayOfWeek === 6) {
				$weekendNights++;
			}
			$dayCursor->modify('+1 day');
		}

		$roomSubtotal = $baseRate * $nights * $numRooms;
		$weekendSurcharge = $baseRate * $weekendRate * $weekendNights * $numRooms;

		// compute selected add-ons from database
		$addonsTotal = 0.00;
		$addonItems = [];

		if (!empty($addons)) {
			$stmtAddon = mysqli_prepare($connection, "SELECT addon_id, price, pricing_mode FROM addon WHERE code = ?");
			foreach ($addons as $addonCode) {
				mysqli_stmt_bind_param($stmtAddon, "s", $addonCode);
				mysqli_stmt_execute($stmtAddon);
				$addonRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtAddon));
				if (!$addonRow) {
					continue;
				}

				$unitPrice = (float) $addonRow['price'];
				$mode = $addonRow['pricing_mode'];

				if ($mode === 'per_guest_night') {
					$qty = $numGuests * $nights;
				} elseif ($mode === 'per_guest') {
					$qty = $numGuests;
				} elseif ($mode === 'per_room') {
					$qty = $numRooms;
				} else {
					$qty = 1;
				}

				$lineTotal = $unitPrice * $qty;
				$addonsTotal += $lineTotal;
				$addonItems[] = [
					'addon_id' => (int) $addonRow['addon_id'],
					'quantity' => $qty,
					'unit_price' => $unitPrice,
					'line_total' => $lineTotal
				];
			}
		}

		$serviceCharge = ($roomSubtotal + $weekendSurcharge + $addonsTotal) * $serviceRate;
		$totalAmount = $roomSubtotal + $weekendSurcharge + $addonsTotal + $serviceCharge;

		// find existing guest by email or insert new guest
		$stmtFindGuest = mysqli_prepare($connection, "SELECT guest_id FROM guest WHERE email = ? LIMIT 1");
		mysqli_stmt_bind_param($stmtFindGuest, "s", $email);
		mysqli_stmt_execute($stmtFindGuest);
		$existingGuest = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtFindGuest));

		if ($existingGuest) {
			$guestId = (int) $existingGuest['guest_id'];
		} else {
			$stmtGuest = mysqli_prepare(
				$connection,
				"INSERT INTO guest (full_name, email, mobile_number, created_at) VALUES (?, ?, ?, NOW())"
			);
			mysqli_stmt_bind_param($stmtGuest, "sss", $fullName, $email, $mobile);
			mysqli_stmt_execute($stmtGuest);
			$guestId = mysqli_insert_id($connection);
		}

		// insert booking record
		$refNo = "VH-" . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
		$status = "confirmed";

		$stmtBook = mysqli_prepare(
			$connection,
			"INSERT INTO booking (reference_no, guest_id, room_type_id, check_in_date, check_out_date, num_guests, num_rooms, status, room_subtotal, weekend_surcharge, addons_total, service_charge, total_amount, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
		);
		mysqli_stmt_bind_param(
			$stmtBook,
			"siissiisddddd",
			$refNo, $guestId, $roomTypeId, $checkIn, $checkOut,
			$numGuests, $numRooms, $status, $roomSubtotal, $weekendSurcharge,
			$addonsTotal, $serviceCharge, $totalAmount
		);
		mysqli_stmt_execute($stmtBook);
		$bookingId = mysqli_insert_id($connection);

		// insert selected add-ons into booking_addon
		if (!empty($addonItems)) {
			$stmtBA = mysqli_prepare(
				$connection,
				"INSERT INTO booking_addon (booking_id, addon_id, quantity, unit_price_at_booking, line_total) VALUES (?, ?, ?, ?, ?)"
			);
			foreach ($addonItems as $item) {
				mysqli_stmt_bind_param(
					$stmtBA,
					"iiidd",
					$bookingId, $item['addon_id'], $item['quantity'], $item['unit_price'], $item['line_total']
				);
				mysqli_stmt_execute($stmtBA);
			}
		}

		header("Location: booking.php?booked=" . urlencode($refNo));
		exit;
	}

	if (isset($_POST['review'])) {
		include('conn.php');

		$name = trim($_POST['reviewerName']);
		$travelerType = $_POST['travelerType'];
		$roomTypeID = (int) $_POST['roomStayed'];
		$rating = (int) $_POST['starRating'];
		$message = trim($_POST['reviewMessage']);

		// basic validation before inserting
		$validTypes = ['couple', 'family', 'solo', 'business', 'barkada'];
		if ($name === '' || strlen($message) < 10 || $rating < 1 || $rating > 5 || !in_array($travelerType, $validTypes, true)) {
			header("Location: reviews.php?review_error=1");
			exit;
		}

		$isPublished = 1;

		$stmt = mysqli_prepare(
			$connection,
			"INSERT INTO review (reviewer_name, traveler_type, rating, `message`, created_at, is_published, room_type_id) VALUES (?, ?, ?, ?, NOW(), ?, ?)"
		);
		mysqli_stmt_bind_param(
			$stmt,
			"ssisii",
			$name, $travelerType, $rating, $message, $isPublished, $roomTypeID
		);

		if (mysqli_stmt_execute($stmt)) {
			header("Location: reviews.php?reviewed=1");
		} else {
			header("Location: reviews.php?review_error=1");
		}
		exit;
	}

	if (isset($_POST['contact'])) {
		include('conn.php');

		$senderName = trim($_POST['senderName']);
		$senderEmail = trim($_POST['senderEmail']);
		$topic = $_POST['inquiryTopic'];
		$message = trim($_POST['inquiryMessage']);
		$status = 'new';

		$stmtContact = mysqli_prepare(
			$connection,
			"INSERT INTO inquiry (sender_name, email, topic, message, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())"
		);

		mysqli_stmt_bind_param(
			$stmtContact,
			"sssss",
			$senderName, $senderEmail, $topic, $message, $status
		);

		$stmtContactResult = mysqli_stmt_execute($stmtContact);
	}

	if (isset($_POST['delete_booking'])) {
		include('conn.php');

		$bookingId = isset($_POST['booking_id']) ? (int) $_POST['booking_id'] : 0;
		if ($bookingId <= 0) {
			header("Location: bookings.php?delete_error=invalid");
			exit;
		}

		// payments are financial records: refuse to delete a booking that has any
		$stmtPayments = mysqli_prepare($connection, "SELECT COUNT(*) AS cnt FROM payment WHERE booking_id = ?");
		mysqli_stmt_bind_param($stmtPayments, "i", $bookingId);
		mysqli_stmt_execute($stmtPayments);
		$paymentRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtPayments));
		if ((int) $paymentRow['cnt'] > 0) {
			header("Location: bookings.php?delete_error=has_payments");
			exit;
		}

		// booking_addon and booking_room rows are removed by ON DELETE CASCADE
		// review.booking_id is set to NULL by ON DELETE SET NULL
		$stmtDeleteBooking = mysqli_prepare($connection, "DELETE FROM booking WHERE booking_id = ?");
		mysqli_stmt_bind_param($stmtDeleteBooking, "i", $bookingId);

		if (mysqli_stmt_execute($stmtDeleteBooking) && mysqli_stmt_affected_rows($stmtDeleteBooking) > 0) {
			header("Location: bookings.php?deleted=1");
		} else {
			header("Location: bookings.php?delete_error=not_found");
		}
		exit;
	}

	if (isset($_POST['delete_review'])) {
		include('conn.php');

		$reviewId = isset($_POST['review_id']) ? (int) $_POST['review_id'] : 0;
		if ($reviewId <= 0) {
			header("Location: reviews.php?delete_error=invalid");
			exit;
		}

		$stmtDeleteReview = mysqli_prepare($connection, "DELETE FROM review WHERE review_id = ?");
		mysqli_stmt_bind_param($stmtDeleteReview, "i", $reviewId);

		if (mysqli_stmt_execute($stmtDeleteReview) && mysqli_stmt_affected_rows($stmtDeleteReview) > 0) {
			header("Location: reviews.php?deleted=1");
		} else {
			header("Location: reviews.php?delete_error=not_found");
		}
		exit;
	}

	if (isset($_POST['update_booking_status'])) {
		include('conn.php');

		$refCode = trim($_POST['refCode']);
		// TODO: should we validate refCode here? or rekta query na
		$status = $_POST['status'];

		// Check if booking exists
		$stmt_select = mysqli_prepare(
			$connection,
			"SELECT COUNT(*) FROM booking WHERE reference_no = ?"
		);
		mysqli_stmt_bind_param(
			$stmt_select,
			"s",
			$refCode
		);
		mysqli_stmt_execute($stmt_select);

		if ((int) $mysqli_stmt_get_result(stmt_select) != 1) {
			// TODO: redirect to admin dashboard
			exit;
		}

		// Update the status
		$stmt_update = mysqli_prepare(
			$connection,
			"UPDATE booking SET status = ? WHERE reference_no = ?"
		);

		mysqli_stmt_bind_param(
			$stmt_update,
			"ss",
			$status, $refCode
		);

		$result = mysqli_stmt_execute($stmt_update);
		// Return result to admin dashboard
		exit;
	}
?>