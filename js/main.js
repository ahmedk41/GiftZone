/**
 * GiftZone - Main JavaScript
 * jQuery AJAX, form validation, UI interactions, and dynamic features
 */

$(document).ready(function () {

    // ================================================
    // NAVBAR
    // ================================================

    // Navbar scroll effect
    $(window).on('scroll', function () {
        if ($(this).scrollTop() > 50) {
            $('#navbar').addClass('scrolled');
        } else {
            $('#navbar').removeClass('scrolled');
        }
    });

    // Mobile nav toggle
    $('#navToggle').on('click', function () {
        $('#navLinks').toggleClass('mobile-open');
        $(this).toggleClass('active');
    });

    // User dropdown toggle
    $('#userMenuBtn').on('click', function (e) {
        e.stopPropagation();
        $('#userDropdown').toggleClass('active');
    });

    // Close dropdown on outside click
    $(document).on('click', function (e) {
        if (!$(e.target).closest('.nav-user-menu').length) {
            $('#userDropdown').removeClass('active');
        }
    });

    // ================================================
    // FLASH MESSAGES — Auto dismiss
    // ================================================
    setTimeout(function () {
        $('[data-auto-dismiss]').each(function (i) {
            var $el = $(this);
            setTimeout(function () {
                $el.fadeOut(400, function () { $(this).remove(); });
            }, i * 200);
        });
    }, 4000);

    // ================================================
    // PASSWORD TOGGLE
    // ================================================
    $('.password-toggle').on('click', function () {
        var targetId = $(this).data('target');
        var $input = $('#' + targetId);
        var $icon = $(this).find('i');

        if ($input.attr('type') === 'password') {
            $input.attr('type', 'text');
            $icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            $input.attr('type', 'password');
            $icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });

    // ================================================
    // FORM VALIDATION (Registration)
    // ================================================
    $('#registerForm').on('submit', function (e) {
        var isValid = true;

        // Reset errors
        $('.form-error').removeClass('visible');
        $('.form-input').removeClass('error');

        // Username validation
        var username = $('#username').val().trim();
        if (username.length < 3) {
            showFieldError('username', 'usernameError');
            isValid = false;
        }

        // Email validation
        var email = $('#email').val().trim();
        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            showFieldError('email', 'emailError');
            isValid = false;
        }

        // Password validation
        var password = $('#password').val();
        var passRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/;
        if (!passRegex.test(password)) {
            showFieldError('password', 'passwordError');
            isValid = false;
        }

        // Confirm password
        var cpassword = $('#cpassword').val();
        if (password !== cpassword) {
            showFieldError('cpassword', 'cpasswordError');
            isValid = false;
        }

        if (!isValid) {
            e.preventDefault();
        }
    });

    function showFieldError(inputId, errorId) {
        $('#' + inputId).addClass('error');
        $('#' + errorId).addClass('visible');
    }

    // Real-time validation feedback
    $('#username').on('input', function () {
        if ($(this).val().trim().length >= 3) {
            $(this).removeClass('error');
            $('#usernameError').removeClass('visible');
        }
    });

    $('#email').on('input', function () {
        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (emailRegex.test($(this).val().trim())) {
            $(this).removeClass('error');
            $('#emailError').removeClass('visible');
        }
    });

    // ================================================
    // CATALOG — Search with debounce
    // ================================================
    var searchTimer;
    $('#catalogSearch').on('input', function () {
        var $input = $(this);
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            var query = $input.val().trim();
            var url = 'catalog.php?search=' + encodeURIComponent(query);
            window.location.href = url;
        }, 800);
    });

    // ================================================
    // ADD TO CART (AJAX) — Card Detail Page
    // ================================================
    $('#addToCartForm').on('submit', function (e) {
        e.preventDefault();
        var $btn = $('#addToCartBtn');
        var originalText = $btn.html();

        $btn.prop('disabled', true).html('<div class="spinner" style="width:18px;height:18px;display:inline-block;vertical-align:middle;border-width:2px;margin-right:8px;"></div> Adding...');

        $.ajax({
            url: 'api/cart_api.php',
            type: 'POST',
            data: $(this).serialize() + '&action=add',
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    // Update cart badge
                    $('#cartBadge').text(response.cart_count).show();
                    showToast('success', response.message);
                    $btn.html('<i class="fas fa-check"></i> Added to Cart!');
                    setTimeout(function () {
                        $btn.html(originalText).prop('disabled', false);
                    }, 2000);
                } else {
                    showToast('error', response.message);
                    $btn.html(originalText).prop('disabled', false);
                }
            },
            error: function (xhr) {
                var msg = 'Failed to add to cart.';
                try {
                    msg = JSON.parse(xhr.responseText).message || msg;
                } catch (e) {}
                showToast('error', msg);
                $btn.html(originalText).prop('disabled', false);
            }
        });
    });

    // ================================================
    // CART — Quantity Controls (AJAX)
    // ================================================

    // Increase quantity
    $(document).on('click', '.qty-increase', function () {
        var $item = $(this).closest('.cart-item');
        var cartId = $(this).data('id');
        var max = $(this).data('max');
        var $qtySpan = $item.find('.qty-value');
        var currentQty = parseInt($qtySpan.text());

        if (currentQty >= max) {
            showToast('warning', 'Maximum stock reached.');
            return;
        }

        updateCartQuantity(cartId, currentQty + 1, $item);
    });

    // Decrease quantity
    $(document).on('click', '.qty-decrease', function () {
        var $item = $(this).closest('.cart-item');
        var cartId = $(this).data('id');
        var $qtySpan = $item.find('.qty-value');
        var currentQty = parseInt($qtySpan.text());

        if (currentQty <= 1) return;

        updateCartQuantity(cartId, currentQty - 1, $item);
    });

    // Remove item
    $(document).on('click', '.cart-item-remove', function () {
        var $item = $(this).closest('.cart-item');
        var cartId = $(this).data('id');

        if (!confirm('Remove this item from your cart?')) return;

        $.ajax({
            url: 'api/cart_api.php',
            type: 'POST',
            data: { action: 'remove', cart_id: cartId },
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    $item.fadeOut(300, function () {
                        $(this).remove();
                        // Check if cart is now empty
                        if ($('#cartItems .cart-item').length === 0) {
                            location.reload();
                        }
                    });
                    updateCartSummary(response.cart_count, response.cart_total);
                    showToast('success', 'Item removed.');
                }
            }
        });
    });

    function updateCartQuantity(cartId, newQty, $item) {
        $.ajax({
            url: 'api/cart_api.php',
            type: 'POST',
            data: { action: 'update', cart_id: cartId, quantity: newQty },
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    $item.find('.qty-value').text(response.quantity);
                    $item.find('.item-total').text(response.item_total);
                    updateCartSummary(response.cart_count, response.cart_total);
                }
            }
        });
    }

    function updateCartSummary(count, total) {
        $('#cartBadge').text(count);
        $('#summaryCount').text(count);
        $('#summarySubtotal').text(total);
        $('#summaryTotal').text(total);
    }

    // ================================================
    // CHECKOUT — Payment Processing
    // ================================================
    $('#payBtn').on('click', function () {
        var $btn = $(this);
        var originalText = $btn.html();
        var paymentMethod = $('input[name="payment_method"]:checked').val();

        // Basic card form validation
        var cardNum = $('#cardNumber').val();
        var expiry = $('#cardExpiry').val();
        var cvc = $('#cardCvc').val();

        if (!cardNum || cardNum.replace(/\s/g, '').length < 16) {
            showToast('error', 'Please enter a valid card number.');
            $('#cardNumber').focus();
            return;
        }
        if (!expiry || expiry.length < 5) {
            showToast('error', 'Please enter a valid expiry date.');
            $('#cardExpiry').focus();
            return;
        }
        if (!cvc || cvc.length < 3) {
            showToast('error', 'Please enter a valid CVC.');
            $('#cardCvc').focus();
            return;
        }

        $btn.prop('disabled', true).html('<div class="spinner" style="width:18px;height:18px;display:inline-block;vertical-align:middle;border-width:2px;margin-right:8px;"></div> Processing Payment...');

        $.ajax({
            url: 'api/payment_api.php',
            type: 'POST',
            data: { payment_method: paymentMethod },
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    showToast('success', 'Payment successful! Redirecting...');
                    setTimeout(function () {
                        window.location.href = response.redirect;
                    }, 1500);
                } else {
                    showToast('error', response.message);
                    $btn.html(originalText).prop('disabled', false);
                }
            },
            error: function (xhr) {
                var msg = 'Payment failed. Please try again.';
                try { msg = JSON.parse(xhr.responseText).message || msg; } catch (e) {}
                showToast('error', msg);
                $btn.html(originalText).prop('disabled', false);
            }
        });
    });

    // Payment method selection UI
    $('input[name="payment_method"]').on('change', function () {
        $('.payment-method').removeClass('selected');
        $(this).closest('.payment-method').addClass('selected');
    });

    // Card number formatting
    $('#cardNumber').on('input', function () {
        var val = $(this).val().replace(/\D/g, '').substring(0, 16);
        var formatted = val.replace(/(\d{4})(?=\d)/g, '$1 ');
        $(this).val(formatted);
    });

    // Expiry formatting
    $('#cardExpiry').on('input', function () {
        var val = $(this).val().replace(/\D/g, '').substring(0, 4);
        if (val.length >= 2) {
            val = val.substring(0, 2) + '/' + val.substring(2);
        }
        $(this).val(val);
    });

    // ================================================
    // DELETE CONFIRMATIONS
    // ================================================
    $(document).on('click', '.delete-confirm', function (e) {
        var name = $(this).data('name') || 'this item';
        if (!confirm('Are you sure you want to delete "' + name + '"? This action cannot be undone.')) {
            e.preventDefault();
        }
    });

    // ================================================
    // TOAST NOTIFICATION SYSTEM
    // ================================================
    function showToast(type, message) {
        var icons = {
            success: 'fa-check-circle',
            error: 'fa-exclamation-circle',
            warning: 'fa-exclamation-triangle',
            info: 'fa-info-circle'
        };

        var $toast = $('<div class="flash-message flash-' + type + '" data-auto-dismiss>' +
            '<i class="fas ' + (icons[type] || icons.info) + '"></i>' +
            '<span>' + message + '</span>' +
            '<button class="flash-close" onclick="this.parentElement.remove()">&times;</button>' +
            '</div>');

        $('#flash-container').append($toast);

        // Auto dismiss after 4 seconds
        setTimeout(function () {
            $toast.fadeOut(400, function () { $(this).remove(); });
        }, 4000);
    }

    // Make showToast globally accessible
    window.showToast = showToast;

    // ================================================
    // SMOOTH SCROLL for anchor links
    // ================================================
    $('a[href^="#"]').on('click', function (e) {
        var target = $(this.getAttribute('href'));
        if (target.length) {
            e.preventDefault();
            $('html, body').animate({
                scrollTop: target.offset().top - 80
            }, 600);
        }
    });

    // ================================================
    // ANIMATION ON SCROLL
    // ================================================
    function animateOnScroll() {
        $('.gift-card, .category-card, .stat-card').each(function () {
            var elementTop = $(this).offset().top;
            var windowBottom = $(window).scrollTop() + $(window).height();

            if (elementTop < windowBottom - 50) {
                $(this).css({
                    'opacity': '1',
                    'transform': 'translateY(0)'
                });
            }
        });
    }

    // Initial check
    animateOnScroll();
    $(window).on('scroll', animateOnScroll);

});
