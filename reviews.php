<?php
    include('conn.php');

    // rating filter from ?rating=N (defaults to all)
    $ratingFilter = isset($_GET['rating']) ? $_GET['rating'] : 'all';
    if (!in_array($ratingFilter, ['1', '2', '3', '4', '5'], true)) {
        $ratingFilter = 'all';
    }

    // summary (average + count) over all published reviews
    $summaryQuery = mysqli_query(
        $connection,
        "SELECT COUNT(*) AS total, AVG(rating) AS average FROM review WHERE is_published = 1"
    );
    $summary = mysqli_fetch_assoc($summaryQuery);
    $reviewCount = (int) $summary['total'];
    $averageScore = $reviewCount > 0 ? round((float) $summary['average'], 1) : 0;

    // published reviews with their room type name, newest first
    $sql = "SELECT r.reviewer_name, r.traveler_type, r.rating, r.message, rt.name AS room_name
            FROM review r
            LEFT JOIN room_type rt ON rt.room_type_id = r.room_type_id
            WHERE r.is_published = 1";
    if ($ratingFilter !== 'all') {
        $sql .= " AND r.rating = ?";
    }
    $sql .= " ORDER BY r.created_at DESC, r.review_id DESC";

    $stmtReviews = mysqli_prepare($connection, $sql);
    if ($ratingFilter !== 'all') {
        $ratingValue = (int) $ratingFilter;
        mysqli_stmt_bind_param($stmtReviews, "i", $ratingValue);
    }
    mysqli_stmt_execute($stmtReviews);
    $reviews = mysqli_fetch_all(mysqli_stmt_get_result($stmtReviews), MYSQLI_ASSOC);

    // room options for the review form
    $roomTypes = mysqli_fetch_all(
        mysqli_query($connection, "SELECT room_type_id, name FROM room_type ORDER BY room_type_id"),
        MYSQLI_ASSOC
    );

    function e($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guest Reviews | Vicentenium Hotel</title>
    <link rel="icon" type="image/svg+xml" href="images/favicon.svg">
    <link rel="stylesheet" href="vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="vendor/bootstrap-icons/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <!-- navigation bar -->
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark fixed-top hotel-navbar">
            <div class="container">
                <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                    <span class="logo-circle">V</span>
                    <span class="brand-title fw-bold">Vicentenium <small class="gold-text fs-6 fw-normal">Hotel</small></span>
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainMenu" aria-label="Toggle menu">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="mainMenu">
                    <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                        <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                        <li class="nav-item"><a class="nav-link" href="about.php">About</a></li>
                        <li class="nav-item"><a class="nav-link" href="rooms.php">Rooms &amp; Rates</a></li>
                        <li class="nav-item"><a class="nav-link" href="gallery.php">Gallery</a></li>
                        <li class="nav-item"><a class="nav-link" href="reviews.php">Reviews</a></li>
                        <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                        <li class="nav-item ms-lg-2">
                            <a class="btn btn-gold btn-sm px-3" href="booking.php">
                                <i class="bi bi-calendar-check me-1"></i>Book Now
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <!-- page header -->
        <section class="page-header" style="background-image: url('images/burnham.jpg');">
            <div class="container">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb justify-content-center small mb-2">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item active text-white-50">Reviews</li>
                    </ol>
                </nav>
                <h1 class="display-5 fw-bold">Guest Ratings &amp; Reviews</h1>
                <p class="mb-0 text-white-50">Real feedback from families, couples, and travellers in Baguio.</p>
            </div>
        </section>

        <!-- ratings summary, review list, and form -->
        <section class="py-5">
            <div class="container">
                <div id="pageAlert">
                    <?php if (isset($_GET['reviewed'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            Salamat! Your guest review has been published.
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php elseif (isset($_GET['review_error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            Sorry, your review could not be saved. Please check your inputs and try again.
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- average rating bar -->
                <div class="d-flex flex-wrap justify-content-between align-items-center cream-bg rounded-3 p-4 mb-4 gap-3">
                    <div>
                        <span class="display-5 fw-bold navy-text" id="averageScore"><?php echo number_format($averageScore, 1); ?></span>
                        <span class="star-rating fs-4 ms-2"><?php $roundedAvg = (int) round($averageScore); echo str_repeat('★', $roundedAvg) . str_repeat('☆', 5 - $roundedAvg); ?></span>
                        <span class="small text-muted ms-2">(<span id="reviewCount"><?php echo $reviewCount; ?></span> <?php echo $reviewCount === 1 ? 'review' : 'reviews'; ?>)</span>
                    </div>
                    <form method="GET" action="reviews.php" class="d-flex align-items-center gap-2">
                        <label for="ratingFilter" class="small fw-semibold">Filter:</label>
                        <select name="rating" id="ratingFilter" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                            <option value="all">All ratings</option>
                            <?php for ($star = 5; $star >= 1; $star--): ?>
                                <option value="<?php echo $star; ?>" <?php echo $ratingFilter === (string) $star ? 'selected' : ''; ?>><?php echo $star; ?> <?php echo $star === 1 ? 'star' : 'stars'; ?></option>
                            <?php endfor; ?>
                        </select>
                        <noscript><button type="submit" class="btn btn-sm btn-gold">Go</button></noscript>
                    </form>
                </div>

                <!-- review cards from the review table -->
                <div class="row g-4 mb-5" id="reviewsContainer">
                    <?php if (empty($reviews)): ?>
                        <div class="col-12">
                            <p class="text-muted text-center mb-0">No reviews yet<?php echo $ratingFilter !== 'all' ? ' for this rating' : ''; ?>.</p>
                        </div>
                    <?php endif; ?>
                    <?php foreach ($reviews as $review): ?>
                        <?php
                            $rating = (int) $review['rating'];
                            $stars = str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
                            $initials = strtoupper(mb_substr($review['reviewer_name'], 0, 2));
                        ?>
                        <div class="col-md-6">
                            <article class="card info-card h-100 p-4">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="guest-avatar"><?php echo e($initials); ?></span>
                                        <div><strong><?php echo e($review['reviewer_name']); ?></strong><div class="small text-muted"><?php echo e(ucfirst($review['traveler_type'])); ?></div></div>
                                    </div>
                                    <div class="star-rating"><?php echo $stars; ?></div>
                                </div>
                                <p class="small text-muted mb-2">"<?php echo e($review['message']); ?>"</p>
                                <?php if (!empty($review['room_name'])): ?>
                                    <span class="small navy-text fw-semibold"><i class="bi bi-door-open gold-text me-1"></i><?php echo e($review['room_name']); ?></span>
                                <?php endif; ?>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- write a review form -->
                <div class="card info-card p-4">
                    <h2 class="h4 mb-3">Write a Review</h2>
                    <form method="POST" action="process.php" id="reviewForm" class="row g-3">
                        <div class="col-md-4">
                            <label for="reviewerName" class="form-label small fw-semibold">Your Name *</label>
                            <input type="text" name="reviewerName" id="reviewerName" class="form-control" required placeholder="Camille Santos">
                        </div>
                        <div class="col-md-3">
                            <label for="travelerType" class="form-label small fw-semibold">Traveler Type</label>
                            <select name="travelerType" id="travelerType" class="form-select">
                                <option value="couple">Couple</option>
                                <option value="family">Family</option>
                                <option value="solo">Solo</option>
                                <option value="business">Business</option>
                                <option value="barkada">Barkada</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="roomStayed" class="form-label small fw-semibold">Room Stayed In</label>
                            <select name="roomStayed" id="roomStayed" class="form-select">
                                <?php foreach ($roomTypes as $roomType): ?>
                                    <option value="<?php echo (int) $roomType['room_type_id']; ?>"><?php echo e($roomType['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="starRating" class="form-label small fw-semibold">Rating</label>
                            <select name="starRating" id="starRating" class="form-select">
                                <option value="5">5 ★</option>
                                <option value="4">4 ★</option>
                                <option value="3">3 ★</option>
                                <option value="2">2 ★</option>
                                <option value="1">1 ★</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="reviewMessage" class="form-label small fw-semibold">Your Review *</label>
                            <textarea name="reviewMessage" id="reviewMessage" class="form-control" rows="3" required minlength="10" placeholder="Share your experience at Vicentenium Hotel..."></textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" name="review" class="btn btn-gold">Publish Review</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <!-- footer -->
    <footer class="hotel-footer py-4">
        <div class="container small">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span>© <span id="currentYear"></span> Vicentenium Hotel · 88 Leonard Wood Rd, Baguio City · (074) 442-8888</span>
                <span>
                    <a href="mailto:stay@vicentenium.ph">stay@vicentenium.ph</a> ·
                    <a href="booking.php#staff-login">Staff Login</a>
                </span>
            </div>
            <hr class="footer-divider my-3">
            <div class="photo-sources">
                <strong>Photo Sources (Wikimedia Commons):</strong><br>
                    <a href="https://commons.wikimedia.org/wiki/File:Swan_Lake.JPG" target="_blank" rel="noopener">Burnham Park Swan Lake (Ignacio Malapitan III, CC BY-SA 3.0)</a>
            </div>
        </div>
    </footer>

    <script src="vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>
