jQuery(function ($) {
  // Look for both old and new class names for compatibility
  var $wrappers = $('.jalpi-ln-otp-wrapper, .bwj-otp-wrapper');

  if (!$wrappers.length) return;

  // Email validation function
  function isValidEmail(email) {
    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
  }

  // Phone validation function
  function isValidPhone(phone) {
    // Remove spaces and check for valid characters
    var cleanPhone = phone.replace(/\s+/g, '');
    
    // Check for empty
    if (!cleanPhone) return false;
    
    // Check for invalid characters (only digits, +, and - allowed)
    if (!/^[\d\+\-]+$/.test(cleanPhone)) return false;
    
    // Check for consecutive + signs or multiple + signs
    if (/\+\+|\+.*\+/.test(cleanPhone)) return false;
    
    // Check minimum length (at least 10 digits)
    var digitsOnly = cleanPhone.replace(/[^\d]/g, '');
    if (digitsOnly.length < 10) return false;
    
    // Check maximum length (reasonable limit)
    if (digitsOnly.length > 15) return false;
    
    return true;
  }

  function loadCountries($select) {
    // Check if select element exists
    if (!$select || !$select.length) {
      return;
    }

    // Show loading state
    if ($select.find('option').length === 1) { // Only the "Select country" option
      $select.append($('<option>', {
        value: '',
        text: 'Loading countries...',
        disabled: true
      }));
    }

    $.post(JALPI_LN_OTP.ajax_url, {
      action: 'jalpi_ln_get_countries',
      nonce: JALPI_LN_OTP.nonce
    }).done(function (res) {
      // Remove loading message
      $select.find('option[disabled]').remove();

      if (res && res.success && Array.isArray(res.data) && res.data.length > 0) {
        res.data.forEach(function (item) {
          var code = item.CountryCode || '';
          var name = item.CountryName || '';
          if (code && name) {
            $select.append($('<option>', {
              value: code,
              text: name + ' (+' + code + ')'
            }));
          }
        });
      } else {
        // Show error message if no countries loaded
        $select.append($('<option>', {
          value: '',
          text: 'Failed to load countries',
          disabled: true
        }));
      }
    }).fail(function(xhr, status, error) {
      // Remove loading message
      $select.find('option[disabled]').remove();
      
      // Show error message
      $select.append($('<option>', {
        value: '',
        text: 'Error loading countries',
        disabled: true
      }));
    });
  }

  function letterJump($select) {
    $select.on('keyup', function (e) {
      var letter = String.fromCharCode(e.which || e.keyCode).toLowerCase();
      var opts = $select.find('option');
      for (var i = 0; i < opts.length; i++) {
        if ((opts[i].text || '').toLowerCase().startsWith(letter)) {
          $select.prop('selectedIndex', i);
          break;
        }
      }
    });
  }

  function startCooldown($btn, secs) {
    var remaining = parseInt(secs, 10) || 60;
    $btn.prop('disabled', true);
    tick();
    var timer = setInterval(function () {
      remaining--;
      tick();
      if (remaining <= 0) {
        clearInterval(timer);
        $btn.prop('disabled', false).text('Resend OTP');
      }
    }, 1000);

    function tick() {
      $btn.text('Resend OTP (' + remaining + 's)');
    }
  }

  $wrappers.each(function () {
    var $wrap = $(this);
    var mode = $wrap.data('mode') || 'login';
    // Look for both old and new class names for compatibility
    var $form = $wrap.find('.jalpi-ln-otp-form, .bwj-otp-form');
    var $country = $form.find('.jalpi-ln-country, .bwj-country');
    var $phone = $form.find('.jalpi-ln-phone, .bwj-phone');
    var $email = $form.find('.jalpi-ln-email, .bwj-email'); // ✅ added for register
    var $send = $form.find('.jalpi-ln-send-otp, .bwj-send-otp');
    var $otpField = $form.find('.jalpi-ln-otp-field, .bwj-otp-field');
    var $otpInput = $form.find('.jalpi-ln-otp-input, .bwj-otp-input');
    var $statusSend = $form.find('.jalpi-ln-status-send, .bwj-status-send');
    var $statusVerify = $form.find('.jalpi-ln-status-verify, .bwj-status-verify');
    var $nonce = $form.find('.jalpi-ln-nonce, .bwj-nonce');

    $otpField.hide();
    loadCountries($country);
    letterJump($country);

    // Real-time phone validation - prevent invalid characters
    $phone.on('input', function() {
      var val = $(this).val();
      // Remove any invalid characters in real-time
      var cleanVal = val.replace(/[^\d\+\-\s]/g, '');
      if (val !== cleanVal) {
        $(this).val(cleanVal);
      }
    });

    // Prevent invalid characters on keypress
    $phone.on('keypress', function(e) {
      var char = String.fromCharCode(e.which);
      // Allow digits, +, -, space, backspace, delete, tab, enter
      if (!/[\d\+\-\s]/.test(char) && ![8, 9, 13, 46].includes(e.which)) {
        e.preventDefault();
      }
    });

    $send.on('click', function () {
      var code = $country.val();
      var phoneRaw = $phone.val() || '';
      var phone = phoneRaw;
      
      // If phone starts with +, keep it as is (full international number)
      // Otherwise, remove non-digits (local number)
      if (!phoneRaw.startsWith('+')) {
        phone = phoneRaw.replace(/\D+/g, '');
      }

      if (!code) { alert('Please select country'); return; }
      if (!phone) { alert('Please enter phone number'); return; }
      
      // Validate phone number format
      if (!isValidPhone($phone.val())) {
        alert('Please enter a valid phone number. Only numbers, +, and - are allowed.');
        return;
      }
      
      // Validate email for registration mode
      if (mode === 'register' && $email.length) {
        var email = $email.val();
        if (!email) { alert('Please enter email address'); return; }
        if (!isValidEmail(email)) { alert('Please enter a valid email address'); return; }
      }

      $statusSend.text(JALPI_LN_OTP.messages.sending);
      $send.prop('disabled', true).text(JALPI_LN_OTP.messages.sending);

      // Build payload for OTP send
      var payload = {
        action: 'jalpi_ln_send_otp',
        nonce: $nonce.val(),
        country_code: code,
        phone: phone,
        mode: mode
      };

      // Include email for registration mode
      if (mode === 'register' && $email.length && $email.val()) {
        payload.email = $email.val();
      }

      $.post(JALPI_LN_OTP.ajax_url, payload).done(function (res) {
        if (res && res.success) {
          $statusSend.text(JALPI_LN_OTP.messages.sent);
          $otpField.show();
          startCooldown($send, JALPI_LN_OTP.resend_cooldown);
        } else {
          // Handle error response - check WordPress wp_send_json_error structure first
          var errorMessage = JALPI_LN_OTP.messages.failedsend; // Default fallback
          
          // WordPress wp_send_json_error structure: { success: false, data: { message: "..." } }
          if (res && res.data && res.data.message) {
            errorMessage = res.data.message;
          } else if (res && res.data && typeof res.data === 'string') {
            errorMessage = res.data;
          } else if (res && res.message) {
            errorMessage = res.message;
          }
          
          $statusSend.text(errorMessage);
          $send.prop('disabled', false).text('Send OTP');
        }
      }).fail(function (xhr, status, error) {
        // Handle network/HTTP errors
        var errorMessage = JALPI_LN_OTP.messages.failedsend;
        
        // Try to parse response if available - WordPress wp_send_json_error structure
        if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
          errorMessage = xhr.responseJSON.data.message;
        } else if (xhr.responseText) {
          try {
            var response = JSON.parse(xhr.responseText);
            if (response.data && response.data.message) {
              errorMessage = response.data.message;
            }
          } catch (e) {
            // Keep default error message if parsing fails
          }
        }
        
        $statusSend.text(errorMessage);
        $send.prop('disabled', false).text('Send OTP');
      });
    });

    $otpInput.on('input', function () {
      var val = ($(this).val() || '').replace(/\D+/g, '');
      if (val.length === 4) {
        $statusVerify.text(JALPI_LN_OTP.messages.verifying);

        // ✅ build payload
        var phoneRaw = $phone.val() || '';
        var phoneForVerify = phoneRaw;
        
        // If phone starts with +, keep it as is (full international number)
        // Otherwise, remove non-digits (local number)
        if (!phoneRaw.startsWith('+')) {
          phoneForVerify = phoneRaw.replace(/\D+/g, '');
        }
        
        var payload = {
          action: 'jalpi_ln_verify_otp',
          nonce: $nonce.val(),
          country_code: $country.val(),
          phone: phoneForVerify, // ✅ Sanitize phone consistently
          otp: val,
          mode: mode
        };

        // ✅ include email only for register mode
        if (mode === 'register' && $email.length) {
          payload.email = $email.val();
        }

        $.post(JALPI_LN_OTP.ajax_url, payload)
          .done(function (res) {
            if (res && res.success) {
              $statusVerify.text(JALPI_LN_OTP.messages.success);
              var to =
                JALPI_LN_OTP.redirect_url && JALPI_LN_OTP.redirect_url.length
                  ? JALPI_LN_OTP.redirect_url
                  : '/my-account/';
              setTimeout(function () {
                window.location.href = to;
              }, 800);
            } else {
              // Handle error response - check both possible response structures
              var errorMessage = JALPI_LN_OTP.messages.invalid; // Default fallback
              
              if (res && res.data && res.data.message) {
                errorMessage = res.data.message;
              } else if (res && res.data && typeof res.data === 'string') {
                errorMessage = res.data;
              } else if (res && res.message) {
                errorMessage = res.message;
              }
              
              $statusVerify.text('❌ ' + errorMessage);
            }
          })
          .fail(function (xhr, status, error) {
            // Handle network/HTTP errors
            var errorMessage = JALPI_LN_OTP.messages.invalid;
            
            // Try to parse response if available
            if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
              errorMessage = xhr.responseJSON.data.message;
            } else if (xhr.responseText) {
              try {
                var response = JSON.parse(xhr.responseText);
                if (response.data && response.data.message) {
                  errorMessage = response.data.message;
                }
              } catch (e) {
                // Keep default error message if parsing fails
              }
            }
            
            $statusVerify.text('❌ ' + errorMessage);
          });
      }
    });
  });
});
