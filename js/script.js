// send form data to process.php (used by contact.php)
async function sendData(form, submitter) {
    const formData = new FormData(form, submitter);

    try {
        const response = await fetch("process.php", {
            method: "POST",
            body: formData
        });
        console.log(await response.text());
    } catch (e) {
        console.log(e);
    }
}

// list of hotel rooms (for rooms page display and booking price preview)
var roomList = [
    {
        id: "standard",
        name: "Pine Classic Room",
        price: 3200,
        capacity: 2,
        size: 24,
        bed: "1 Queen bed",
        totalRooms: 18,
        photo: "images/room-standard.jpg",
        description: "Cozy room with pine garden views, hot shower, wool blankets, and free Wi-Fi."
    },
    {
        id: "deluxe",
        name: "Deluxe Mountain View",
        price: 4800,
        capacity: 2,
        size: 32,
        bed: "1 King bed",
        totalRooms: 12,
        photo: "images/room-deluxe.jpg",
        description: "Private balcony facing the Cordillera mountains, plus breakfast for two."
    },
    {
        id: "family",
        name: "Family Highland Room",
        price: 6500,
        capacity: 4,
        size: 40,
        bed: "2 Double beds",
        totalRooms: 8,
        photo: "images/room-family.jpg",
        description: "Spacious room for families or barkadas overlooking Burnham Park, with breakfast for four."
    },
    {
        id: "suite",
        name: "Session Executive Suite",
        price: 9800,
        capacity: 3,
        size: 58,
        bed: "1 King + sofa bed",
        totalRooms: 4,
        photo: "images/room-suite.jpg",
        description: "Separate living room, electric fireplace, soaking tub, and Baguio night lights view."
    }
];

// optional booking add-ons (for live price preview only)
var addonPrices = {
    breakfast: { price: 450, mode: "guest-night" },
    shuttle: { price: 900, mode: "booking" },
    late: { price: 1000, mode: "room" },
    tour: { price: 1800, mode: "guest" }
};

// format number as Philippine peso
function formatPeso(amount) {
    return "₱" + Math.round(amount).toLocaleString("en-PH");
}

// escape html characters
function cleanText(text) {
    return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;");
}

// convert Date object to YYYY-MM-DD
function formatDateInput(dateObj) {
    var year = dateObj.getFullYear();
    var month = String(dateObj.getMonth() + 1).padStart(2, "0");
    var day = String(dateObj.getDate()).padStart(2, "0");
    return year + "-" + month + "-" + day;
}

// add days to a Date object
function addDays(dateObj, days) {
    var result = new Date(dateObj);
    result.setDate(result.getDate() + days);
    return result;
}

// find a room by id
function findRoom(roomId) {
    for (var i = 0; i < roomList.length; i++) {
        if (roomList[i].id === roomId) {
            return roomList[i];
        }
    }
    return null;
}

// show alert banner on the page
function showMessage(message, alertType) {
    var alertBox = document.getElementById("pageAlert");
    if (!alertBox) {
        alert(message);
        return;
    }
    var style = alertType || "success";
    alertBox.innerHTML =
        '<div class="alert alert-' + style + ' alert-dismissible fade show" role="alert">' +
            message +
            '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>' +
        '</div>';
    alertBox.scrollIntoView({ behavior: "smooth", block: "nearest" });
}

// run setup when page finishes loading
document.addEventListener("DOMContentLoaded", function() {
    highlightActiveNav();
    setFooterYear();
    setupHomePage();
    setupRoomsPage();
    setupBookingPage();
    setupGalleryPage();
    setupContactPage();
});

// highlight current page link in navbar
function highlightActiveNav() {
    var currentFile = window.location.pathname.split("/").pop();
    if (currentFile === "") {
        currentFile = "index.php";
    }
    var navLinks = document.querySelectorAll(".hotel-navbar .nav-link");
    for (var i = 0; i < navLinks.length; i++) {
        if (navLinks[i].getAttribute("href") === currentFile) {
            navLinks[i].classList.add("active");
        }
    }
}

// update year in footer
function setFooterYear() {
    var yearEl = document.getElementById("currentYear");
    if (yearEl) {
        yearEl.textContent = new Date().getFullYear();
    }
}

// home page quick booking dates and custom pax input
function setupHomePage() {
    var checkIn = document.getElementById("homeCheckIn");
    var checkOut = document.getElementById("homeCheckOut");
    var guestSelect = document.getElementById("homeGuests");
    var customGuests = document.getElementById("customGuestCount");
    var searchForm = document.getElementById("homeSearchForm");

    if (!checkIn || !checkOut) {
        return;
    }

    var today = new Date();
    checkIn.min = formatDateInput(today);
    checkIn.value = formatDateInput(addDays(today, 1));
    checkOut.min = formatDateInput(addDays(today, 2));
    checkOut.value = formatDateInput(addDays(today, 3));

    checkIn.addEventListener("change", function() {
        if (checkOut.value <= checkIn.value) {
            var nextDay = addDays(new Date(checkIn.value + "T00:00"), 1);
            checkOut.value = formatDateInput(nextDay);
        }
    });

    // show custom pax input when "Other" is selected
    if (guestSelect && customGuests) {
        guestSelect.addEventListener("change", function() {
            if (guestSelect.value === "other") {
                customGuests.classList.remove("d-none");
                customGuests.required = true;
                customGuests.focus();
            } else {
                customGuests.classList.add("d-none");
                customGuests.required = false;
                customGuests.value = "";
            }
        });
    }

    // pass the custom pax number to booking.php on submit
    if (searchForm && guestSelect && customGuests) {
        searchForm.addEventListener("submit", function(event) {
            if (guestSelect.value === "other") {
                event.preventDefault();
                var pax = Number(customGuests.value);
                if (!pax || pax < 1) {
                    customGuests.focus();
                    return;
                }
                var url = "booking.php?checkin=" + encodeURIComponent(checkIn.value) +
                          "&checkout=" + encodeURIComponent(checkOut.value) +
                          "&guests=" + encodeURIComponent(pax);
                window.location.href = url;
            }
        });
    }
}

// rooms page filter and details modal
function setupRoomsPage() {
    var container = document.getElementById("roomsContainer");
    if (!container) {
        return;
    }

    var guestFilter = document.getElementById("guestFilter");
    var priceRange = document.getElementById("maxPriceRange");
    var priceText = document.getElementById("maxPriceText");
    var roomModal = new bootstrap.Modal(document.getElementById("roomDetailsModal"));

    function displayRooms() {
        var minGuests = Number(guestFilter.value);
        var maxPrice = Number(priceRange.value);
        priceText.textContent = formatPeso(maxPrice);

        var html = "";
        for (var i = 0; i < roomList.length; i++) {
            var room = roomList[i];
            if (room.capacity >= minGuests && room.price <= maxPrice) {
                html +=
                    '<div class="col-md-6 col-lg-3">' +
                        '<article class="card info-card h-100">' +
                            '<div class="position-relative">' +
                                '<img src="' + room.photo + '" alt="' + room.name + '" class="room-photo">' +
                                '<span class="price-tag">' + formatPeso(room.price) + '/night</span>' +
                            '</div>' +
                            '<div class="card-body d-flex flex-column">' +
                                '<h3 class="h5">' + room.name + '</h3>' +
                                '<p class="small text-muted mb-2"><i class="bi bi-people gold-text me-1"></i>Up to ' + room.capacity + ' · ' + room.size + ' m² · ' + room.bed + '</p>' +
                                '<p class="small flex-grow-1">' + room.description + '</p>' +
                                '<div class="d-flex gap-2">' +
                                    '<button type="button" class="btn btn-outline-navy btn-sm flex-fill" onclick="openRoomModal(\'' + room.id + '\')">Details</button>' +
                                    '<a href="booking.php?room=' + room.id + '" class="btn btn-gold btn-sm flex-fill">Book</a>' +
                                '</div>' +
                            '</div>' +
                        '</article>' +
                    '</div>';
            }
        }

        if (html === "") {
            html = '<div class="col-12 text-center py-5 text-muted">No rooms match your filter. Try increasing the max price.</div>';
        }
        container.innerHTML = html;
    }

    // open modal when clicking Details button
    window.openRoomModal = function(roomId) {
        var room = findRoom(roomId);
        if (!room) {
            return;
        }
        document.getElementById("modalRoomTitle").textContent = room.name;
        document.getElementById("modalRoomPhoto").src = room.photo;
        document.getElementById("modalRoomInfo").innerHTML =
            '<p class="fs-5 fw-bold navy-text mb-2">' + formatPeso(room.price) + ' <small class="text-muted fw-normal">/ night</small></p>' +
            '<p>' + room.description + '</p>' +
            '<ul class="small mb-0">' +
                '<li>Capacity: up to ' + room.capacity + ' guests (' + room.bed + ')</li>' +
                '<li>Size: ' + room.size + ' m² · Rooms in hotel: ' + room.totalRooms + '</li>' +
                '<li>Free Wi-Fi, hot shower, wool blankets, and 24/7 front desk</li>' +
            '</ul>';
        document.getElementById("modalBookLink").href = "booking.php?room=" + room.id;
        roomModal.show();
    };

    guestFilter.addEventListener("change", displayRooms);
    priceRange.addEventListener("input", displayRooms);
    displayRooms();
}

// booking page UI helpers (live summary preview, validation, staff modal toggle)
function setupBookingPage() {
    var bookingForm = document.getElementById("bookingForm");
    if (!bookingForm) {
        return;
    }

    var today = new Date();
    today.setHours(0, 0, 0, 0);

    var checkInInput = document.getElementById("checkInDate");
    var checkOutInput = document.getElementById("checkOutDate");
    var guestInput = document.getElementById("guestCount");
    var roomCountInput = document.getElementById("roomCount");
    var roomSelect = document.getElementById("roomSelect");

    // fill fields if coming from Home or Rooms page link
    var urlParams = new URLSearchParams(window.location.search);
    checkInInput.min = formatDateInput(today);
    checkInInput.value = urlParams.get("checkin") || formatDateInput(addDays(today, 1));
    checkOutInput.value = urlParams.get("checkout") || formatDateInput(addDays(new Date(checkInInput.value + "T00:00"), 2));

    if (urlParams.get("guests")) {
        guestInput.value = urlParams.get("guests");
    }
    if (urlParams.get("room")) {
        roomSelect.value = urlParams.get("room");
    }

    // auto-update number of rooms based on pax and room capacity
    function syncRoomCount() {
        var room = findRoom(roomSelect.value);
        var numGuests = Number(guestInput.value);
        if (!room || !numGuests || numGuests < 1) {
            return;
        }
        var neededRooms = Math.ceil(numGuests / room.capacity);
        roomCountInput.min = neededRooms;
        roomCountInput.value = neededRooms;
    }

    // calculate live preview cost (final prices are computed in PHP)
    function calculateBooking() {
        var startDate = new Date(checkInInput.value + "T00:00");
        var endDate = new Date(checkOutInput.value + "T00:00");
        var nights = Math.round((endDate - startDate) / 86400000);
        var room = findRoom(roomSelect.value);
        var numRooms = Number(roomCountInput.value);
        var numGuests = Number(guestInput.value);

        if (!room || isNaN(nights) || nights <= 0 || numRooms < 1 || numGuests < 1) {
            return null;
        }

        // count Friday and Saturday nights for 15% weekend surcharge
        var weekendNights = 0;
        for (var i = 0; i < nights; i++) {
            var dayOfWeek = addDays(startDate, i).getDay();
            if (dayOfWeek === 5 || dayOfWeek === 6) {
                weekendNights++;
            }
        }

        var roomTotal = room.price * nights * numRooms;
        var weekendFee = room.price * 0.15 * weekendNights * numRooms;

        // add checked add-ons
        var addonsTotal = 0;
        var checkedAddons = bookingForm.querySelectorAll('input[name="addons[]"]:checked');
        for (var j = 0; j < checkedAddons.length; j++) {
            var addon = addonPrices[checkedAddons[j].value];
            if (!addon) {
                continue;
            }
            if (addon.mode === "guest-night") {
                addonsTotal += addon.price * numGuests * nights;
            } else if (addon.mode === "guest") {
                addonsTotal += addon.price * numGuests;
            } else if (addon.mode === "room") {
                addonsTotal += addon.price * numRooms;
            } else {
                addonsTotal += addon.price;
            }
        }

        var subtotal = roomTotal + weekendFee + addonsTotal;
        var serviceCharge = subtotal * 0.10;
        var grandTotal = subtotal + serviceCharge;

        return {
            room: room,
            nights: nights,
            weekendNights: weekendNights,
            numRooms: numRooms,
            numGuests: numGuests,
            roomTotal: roomTotal,
            weekendFee: weekendFee,
            addonsTotal: addonsTotal,
            serviceCharge: serviceCharge,
            grandTotal: grandTotal
        };
    }

    // update live summary box on the right
    function updateSummary() {
        if (checkOutInput.value <= checkInInput.value) {
            var nextDay = addDays(new Date(checkInInput.value + "T00:00"), 1);
            checkOutInput.value = formatDateInput(nextDay);
        }

        var summaryBox = document.getElementById("bookingSummary");
        var details = calculateBooking();
        if (!details) {
            summaryBox.innerHTML = '<p class="text-muted mb-0">Select valid dates to see the price.</p>';
            return;
        }

        var html =
            '<div class="fw-bold navy-text mb-2">' + details.room.name + ' (' + details.numRooms + ' room)</div>' +
            '<div class="d-flex justify-content-between small"><span>' + formatPeso(details.room.price) + ' × ' + details.nights + ' night(s)</span><span>' + formatPeso(details.roomTotal) + '</span></div>';

        if (details.weekendFee > 0) {
            html += '<div class="d-flex justify-content-between small"><span>Weekend surcharge (' + details.weekendNights + ' night)</span><span>' + formatPeso(details.weekendFee) + '</span></div>';
        }
        if (details.addonsTotal > 0) {
            html += '<div class="d-flex justify-content-between small"><span>Selected add-ons</span><span>' + formatPeso(details.addonsTotal) + '</span></div>';
        }

        html +=
            '<div class="d-flex justify-content-between small"><span>Service charge (10%)</span><span>' + formatPeso(details.serviceCharge) + '</span></div>' +
            '<hr class="my-2">' +
            '<div class="d-flex justify-content-between fs-5 fw-bold navy-text"><span>Total</span><span>' + formatPeso(details.grandTotal) + '</span></div>';

        if (details.room.capacity * details.numRooms < details.numGuests) {
            html += '<div class="alert alert-warning small py-2 mt-2 mb-0">This room fits ' + (details.room.capacity * details.numRooms) + ' guest(s). Add a room or pick Family Highland Room.</div>';
        }

        summaryBox.innerHTML = html;
    }

    // the lookup form submits to booking.php (GET) and PHP reads the booking from the database
    // staff login modal open and show/hide password toggle (form submits directly to PHP)
    var loginModalEl = document.getElementById("staffLoginModal");
    var loginModal = loginModalEl ? new bootstrap.Modal(loginModalEl) : null;
    var staffLink = document.getElementById("openStaffLogin");
    var toggleBtn = document.getElementById("toggleStaffPassword");

    if (toggleBtn) {
        toggleBtn.addEventListener("click", function() {
            var passInput = document.getElementById("staffPassword");
            if (passInput.type === "password") {
                passInput.type = "text";
                toggleBtn.textContent = "Hide";
            } else {
                passInput.type = "password";
                toggleBtn.textContent = "Show";
            }
        });
    }

    if (staffLink && loginModal) {
        staffLink.addEventListener("click", function(event) {
            event.preventDefault();
            loginModal.show();
        });
    }

    if (window.location.hash === "#staff-login" && loginModal) {
        loginModal.show();
    }

    // validate booking form before submitting directly to PHP
    bookingForm.addEventListener("submit", function(event) {
        var details = calculateBooking();

        if (!bookingForm.checkValidity() || !details || details.room.capacity * details.numRooms < details.numGuests) {
            event.preventDefault();
            bookingForm.classList.add("was-validated");
            showMessage("Please fill in all required fields and make sure the room fits your group.", "danger");
        }
    });

    // validate lookup form before submitting directly to PHP
    var lookupForm = document.getElementById("lookupForm");
    if (lookupForm) {
        lookupForm.addEventListener("submit", function(event) {
            if (!lookupForm.checkValidity()) {
                event.preventDefault();
                lookupForm.classList.add("was-validated");
            }
        });
    }

    // validate staff login form before submitting directly to PHP
    var loginForm = document.getElementById("staffLoginForm");
    if (loginForm) {
        loginForm.addEventListener("submit", function(event) {
            if (!loginForm.checkValidity()) {
                event.preventDefault();
                loginForm.classList.add("was-validated");
            }
        });
    }

    guestInput.addEventListener("input", function() {
        syncRoomCount();
        updateSummary();
    });
    roomSelect.addEventListener("change", function() {
        syncRoomCount();
        updateSummary();
    });
    bookingForm.addEventListener("change", updateSummary);
    bookingForm.addEventListener("input", updateSummary);

    syncRoomCount();
    updateSummary();
}

// gallery page filter and photo popup
function setupGalleryPage() {
    var galleryItems = document.querySelectorAll(".gallery-item");
    if (galleryItems.length === 0) {
        return;
    }

    var lightboxModal = new bootstrap.Modal(document.getElementById("galleryModal"));
    var filterButtons = document.querySelectorAll(".filter-btn");

    for (var i = 0; i < filterButtons.length; i++) {
        filterButtons[i].addEventListener("click", function() {
            for (var j = 0; j < filterButtons.length; j++) {
                filterButtons[j].classList.remove("active");
            }
            this.classList.add("active");

            var chosenCategory = this.getAttribute("data-category");
            for (var k = 0; k < galleryItems.length; k++) {
                var itemCategory = galleryItems[k].getAttribute("data-category");
                if (chosenCategory === "all" || itemCategory === chosenCategory) {
                    galleryItems[k].classList.remove("d-none");
                } else {
                    galleryItems[k].classList.add("d-none");
                }
            }
        });
    }

    for (var m = 0; m < galleryItems.length; m++) {
        galleryItems[m].addEventListener("click", function() {
            var photo = this.querySelector("img");
            var label = this.querySelector(".gallery-label");
            document.getElementById("lightboxPhoto").src = photo.src;
            document.getElementById("lightboxText").textContent = label.textContent;
            lightboxModal.show();
        });
    }
}

// contact page local clock and inquiry form
function setupContactPage() {
    var contactForm = document.getElementById("contactForm");
    if (!contactForm) {
        return;
    }

    var clockText = document.getElementById("localTimeText");
    if (clockText) {
        var now = new Date();
        var currentHour = now.getHours();
        var formattedTime = now.toLocaleTimeString("en-PH", { hour: "numeric", minute: "2-digit", hour12: true });
        clockText.innerHTML = '<i class="bi bi-clock gold-text me-1"></i>Local time: <strong>' + formattedTime + '</strong>';

        var scheduleRows = document.querySelectorAll(".schedule-row");
        for (var i = 0; i < scheduleRows.length; i++) {
            var openHour = Number(scheduleRows[i].getAttribute("data-open"));
            var closeHour = Number(scheduleRows[i].getAttribute("data-close"));
            var statusCell = scheduleRows[i].querySelector(".open-status");

            if (currentHour >= openHour && currentHour < closeHour) {
                statusCell.innerHTML = '<span class="badge text-bg-success">Open</span>';
            } else {
                statusCell.innerHTML = '<span class="badge text-bg-secondary">Closed</span>';
            }
        }
    }

    contactForm.addEventListener("submit", function(event) {
        event.preventDefault();
        if (!contactForm.checkValidity()) {
            contactForm.classList.add("was-validated");
            return;
        }

        // send data before resetting the form
        sendData(this, event.submitter);

        var sender = document.getElementById("senderName").value.trim();
        contactForm.reset();
        contactForm.classList.remove("was-validated");
        showMessage("Thank you, <strong>" + cleanText(sender) + "</strong>! Your inquiry has been sent to our Baguio front desk.");
    });
}
