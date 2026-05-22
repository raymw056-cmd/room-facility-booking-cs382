document.addEventListener('DOMContentLoaded', function () {
    function fieldValue(form, name) {
        var field = form.querySelector('[name="' + name + '"]');
        return field ? field.value : '';
    }

    function todayString() {
        var today = new Date();
        var month = String(today.getMonth() + 1).padStart(2, '0');
        var day = String(today.getDate()).padStart(2, '0');
        return today.getFullYear() + '-' + month + '-' + day;
    }

    var availabilityState = 'idle';
    var requestAvailabilityCheck = function () {};

    function updateAvailabilityState(state) {
        availabilityState = state;

        var bookingForm = document.querySelector('.booking-form');
        if (bookingForm) {
            bookingForm.setAttribute('data-availability', availabilityState);
        }
    }

    function findErrorBox(form) {
        var errorBox = form.querySelector('.js-form-errors');

        if (!errorBox) {
            errorBox = document.createElement('div');
            errorBox.className = 'message error js-form-errors';
            errorBox.setAttribute('role', 'alert');
            form.insertBefore(errorBox, form.firstChild);
        }

        return errorBox;
    }

    function showFormErrors(form, errors) {
        var errorBox = findErrorBox(form);

        errorBox.innerHTML = '';
        errors.forEach(function (error) {
            var paragraph = document.createElement('p');
            paragraph.textContent = error;
            errorBox.appendChild(paragraph);
        });

        errorBox.hidden = false;
    }

    function clearFormErrors(form) {
        var errorBox = form.querySelector('.js-form-errors');

        if (errorBox) {
            errorBox.innerHTML = '';
            errorBox.hidden = true;
        }
    }

    function stopWithErrors(event, form, errors) {
        if (errors.length > 0) {
            event.preventDefault();
            showFormErrors(form, errors);
        } else {
            clearFormErrors(form);
        }
    }

    var menuButton = document.querySelector('.menu-toggle');
    var nav = document.querySelector('.main-nav');

    if (menuButton && nav) {
        menuButton.addEventListener('click', function () {
            var isOpen = nav.classList.toggle('open');
            menuButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    if (window.jQuery) {
        var $ = window.jQuery;

        $('.message').not('.js-form-errors, .js-cancel-room-error').delay(4000).fadeOut(600);

        var $roomSearch = $('#room_search');
        if ($roomSearch.length) {
            var $roomCards = $('.room-card');
            var $noRoomResults = $('.js-no-room-results');

            $roomSearch.on('keyup change', function () {
                var query = $.trim($roomSearch.val()).toLowerCase();
                var visibleCount = 0;

                $roomCards.each(function () {
                    var $card = $(this);
                    var searchText = String($card.attr('data-search') || $card.text()).toLowerCase();
                    var isMatch = searchText.indexOf(query) !== -1;

                    $card.toggle(isMatch);

                    if (isMatch) {
                        visibleCount++;
                    }
                });

                if (visibleCount === 0) {
                    $noRoomResults.removeAttr('hidden').show();
                } else {
                    $noRoomResults.hide().attr('hidden', 'hidden');
                }
            });
        }

        var $availabilityStatus = $('#availability_status');
        var $bookingForm = $('.booking-form');

        if ($bookingForm.length && $availabilityStatus.length) {
            var availabilityTimer = null;
            var latestAvailabilityKey = '';

            function setAvailabilityStatus(statusClass, message) {
                updateAvailabilityState(statusClass);
                $availabilityStatus
                    .removeClass('neutral checking available unavailable')
                    .addClass(statusClass)
                    .text(message)
                    .removeAttr('hidden')
                    .show();
            }

            function hideAvailabilityStatus(state) {
                updateAvailabilityState(state || 'idle');
                $availabilityStatus
                    .removeClass('neutral checking available unavailable')
                    .text('')
                    .hide()
                    .attr('hidden', 'hidden');
            }

            function currentAvailabilityKey() {
                return [
                    fieldValue($bookingForm[0], 'room_id'),
                    fieldValue($bookingForm[0], 'booking_date'),
                    fieldValue($bookingForm[0], 'start_time'),
                    fieldValue($bookingForm[0], 'end_time')
                ].join('|');
            }

            function clearWaitingError() {
                var errorBox = $bookingForm[0].querySelector('.js-form-errors');

                if (errorBox && $.trim($(errorBox).text()) === 'Please wait for the availability check to finish.') {
                    clearFormErrors($bookingForm[0]);
                }
            }

            function checkAvailability() {
                var bookingDate = fieldValue($bookingForm[0], 'booking_date');
                var startTime = fieldValue($bookingForm[0], 'start_time');
                var endTime = fieldValue($bookingForm[0], 'end_time');

                window.clearTimeout(availabilityTimer);

                if (!bookingDate || !startTime || !endTime) {
                    hideAvailabilityStatus('idle');
                    return;
                }

                if (bookingDate < todayString()) {
                    hideAvailabilityStatus('invalid');
                    return;
                }

                if (startTime >= endTime) {
                    hideAvailabilityStatus('invalid');
                    return;
                }

                latestAvailabilityKey = currentAvailabilityKey();
                setAvailabilityStatus('checking', 'Checking room availability...');

                availabilityTimer = window.setTimeout(function () {
                    $.ajax({
                        url: $availabilityStatus.attr('data-check-url'),
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            room_id: fieldValue($bookingForm[0], 'room_id'),
                            booking_date: bookingDate,
                            start_time: startTime,
                            end_time: endTime,
                            csrf_token: fieldValue($bookingForm[0], 'csrf_token')
                        },
                        success: function (response) {
                            if (latestAvailabilityKey !== currentAvailabilityKey()) {
                                return;
                            }

                            setAvailabilityStatus(
                                response.available ? 'available' : 'unavailable',
                                response.message || 'Availability check complete.'
                            );
                            clearWaitingError();
                        },
                        error: function (xhr) {
                            if (latestAvailabilityKey !== currentAvailabilityKey()) {
                                return;
                            }

                            var message = 'Could not check availability. Please try again.';

                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                message = xhr.responseJSON.message;
                            } else if (xhr.responseText) {
                                try {
                                    var parsedResponse = $.parseJSON(xhr.responseText);

                                    if (parsedResponse.message) {
                                        message = parsedResponse.message;
                                    }
                                } catch (error) {
                                    message = 'Could not check availability. Please try again.';
                                }
                            }

                            setAvailabilityStatus('unavailable', message);
                            clearWaitingError();
                        }
                    });
                }, 300);
            }

            requestAvailabilityCheck = checkAvailability;
            hideAvailabilityStatus('idle');
            $('#booking_date, #start_time, #end_time').on('input change keyup', checkAvailability);
        }
    }

    var deleteRoomModal = document.getElementById('delete-room-modal');
    var deleteRoomForm = null;
    var deleteRoomButtons = document.querySelectorAll('.js-show-delete-confirm');
    deleteRoomButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var form = button.closest('form');
            if (!form || !deleteRoomModal) {
                return;
            }
            deleteRoomForm = form;
            deleteRoomModal.classList.add('open');
        });
    });

    var confirmDeleteRoomButton = document.querySelector('.js-confirm-delete-room');
    if (confirmDeleteRoomButton) {
        confirmDeleteRoomButton.addEventListener('click', function () {
            if (deleteRoomForm) {
                deleteRoomForm.submit();
            }
        });
    }

    var cancelDeleteRoomButton = document.querySelector('.js-cancel-delete-room');
    if (cancelDeleteRoomButton) {
        cancelDeleteRoomButton.addEventListener('click', function () {
            if (deleteRoomModal) {
                deleteRoomModal.classList.remove('open');
            }
            deleteRoomForm = null;
        });
    }

    if (deleteRoomModal) {
        deleteRoomModal.addEventListener('click', function (event) {
            if (event.target === deleteRoomModal) {
                deleteRoomModal.classList.remove('open');
                deleteRoomForm = null;
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && deleteRoomModal.classList.contains('open')) {
                deleteRoomModal.classList.remove('open');
                deleteRoomForm = null;
            }
        });
    }

    var registerForm = document.querySelector('.register-form');
    if (registerForm) {
        registerForm.addEventListener('submit', function (event) {
            var errors = [];
            var fullName = fieldValue(registerForm, 'full_name').trim();
            var email = fieldValue(registerForm, 'email').trim();
            var password = fieldValue(registerForm, 'password');
            var confirmPassword = fieldValue(registerForm, 'confirm_password');

            if (fullName === '') {
                errors.push('Full name is required.');
            }

            if (email === '') {
                errors.push('Email address is required.');
            }

            if (password === '') {
                errors.push('Password is required.');
            } else if (password.length < 6) {
                errors.push('Password must be at least 6 characters.');
            }

            if (confirmPassword === '') {
                errors.push('Please confirm your password.');
            }

            if (password !== '' && confirmPassword !== '' && password !== confirmPassword) {
                errors.push('Passwords do not match.');
            }

            stopWithErrors(event, registerForm, errors);
        });
    }

    var bookingForm = document.querySelector('.booking-form');
    if (bookingForm) {
        function validateBookingForm(showErrors, includeAvailability) {
            var errors = [];
            var bookingDate = fieldValue(bookingForm, 'booking_date');
            var startTime = fieldValue(bookingForm, 'start_time');
            var endTime = fieldValue(bookingForm, 'end_time');
            var purpose = fieldValue(bookingForm, 'purpose').trim();
            var hasValidTimeRange = startTime && endTime && startTime < endTime;

            if (bookingDate === '') {
                errors.push('Booking date is required.');
            } else if (bookingDate < todayString()) {
                errors.push('Booking date cannot be in the past.');
            }

            if (startTime === '') {
                errors.push('Start time is required.');
            }

            if (endTime === '') {
                errors.push('End time is required.');
            }

            if (startTime && endTime && !hasValidTimeRange) {
                errors.push('End time must be later than start time.');
            }

            if (purpose.length < 5) {
                errors.push('Purpose must be at least 5 characters.');
            } else if (purpose.length > 255) {
                errors.push('Purpose must be 255 characters or fewer.');
            }

            if (includeAvailability && errors.length === 0 && hasValidTimeRange) {
                if (availabilityState === 'unavailable') {
                    errors.push('This room is not available for the selected time.');
                } else if (availabilityState === 'checking') {
                    errors.push('Please wait for the availability check to finish.');
                } else if (availabilityState === 'idle' || availabilityState === 'invalid') {
                    requestAvailabilityCheck();
                    errors.push('Please wait for the availability check to finish.');
                }
            }

            if (showErrors) {
                if (errors.length > 0) {
                    showFormErrors(bookingForm, errors);
                } else {
                    clearFormErrors(bookingForm);
                }
            }

            return errors;
        }

        bookingForm.addEventListener('submit', function (event) {
            stopWithErrors(event, bookingForm, validateBookingForm(false, true));
        });

        ['booking_date', 'start_time', 'end_time', 'purpose'].forEach(function (fieldName) {
            var field = bookingForm.querySelector('[name="' + fieldName + '"]');

            if (field) {
                field.addEventListener('input', function () {
                    validateBookingForm(true, false);
                });
                field.addEventListener('change', function () {
                    validateBookingForm(true, false);
                });
            }
        });
    }

    var roomForm = document.querySelector('.room-form');
    if (roomForm) {
        roomForm.addEventListener('submit', function (event) {
            var errors = [];
            var name = fieldValue(roomForm, 'name').trim();
            var location = fieldValue(roomForm, 'location').trim();
            var capacity = parseInt(fieldValue(roomForm, 'capacity'), 10);
            var description = fieldValue(roomForm, 'description').trim();

            if (name === '') {
                errors.push('Room name is required.');
            }

            if (location === '') {
                errors.push('Location is required.');
            }

            if (isNaN(capacity) || capacity < 1) {
                errors.push('Capacity must be at least 1.');
            }

            if (description === '') {
                errors.push('Description is required.');
            }

            stopWithErrors(event, roomForm, errors);
        });
    }
});
