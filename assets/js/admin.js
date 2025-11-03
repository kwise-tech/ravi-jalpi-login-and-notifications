/**
 * admin.js
 * Shared admin interactions for Jalpi Login and Notifications (cleaned, no duplicate FLOWS handlers)
 */
jQuery(function ($) {
  'use strict';

  /* ------------------------------------------------------------------
   * 0) Safe config
   * ------------------------------------------------------------------ */
  const CFG   = window.JALPI_LN_ADMIN || {};
  const ajaxUrl = CFG.ajax_url || window.ajaxurl || '';
  const nonce   = CFG.nonce || '';           // flows/general nonce if needed by other pages
  const i18n    = CFG.i18n || {};
  const testNonce = CFG.test_nonce || '';
  const otpNonce = CFG.otp_nonce || '';      // OTP settings nonce

  function log()   { /* Production mode - logging disabled */ }
  function error() { /* Production mode - error logging disabled */ }

  function notice(msg, type = 'info') {
    try {
      if (window.wp && wp.data && wp.data.dispatch) {
        wp.data.dispatch('core/notices').createNotice(type, msg, { isDismissible: true });
      }
    } catch (e) {}
    // Production mode - logging disabled
  }

  /* ------------------------------------------------------------------
   * 1) Test Connection (Dashboard / Settings)
   * ------------------------------------------------------------------ */
  (function initTestConnection() {
    const $btn = $('#jalpi-ln-test-connection');
    if (!$btn.length) return;

    const $out = $('#jalpi-ln-test-result');
    const $key = $('#jalpi_ln_api_key'); // Fixed: was #bwa_api_key, should be #jalpi_ln_api_key

    // Store original button text
    $btn.data('original-text', $btn.text());

    $btn.on('click', function () {
      // Enhanced validation
      if (!ajaxUrl) {
        $out.text('Error: AJAX URL not configured').css('color', '#d63638');
        return;
      }

      if (!$key.length) {
        $out.text('Error: API key field not found').css('color', '#d63638');
        return;
      }

      const apiKey = $key.val();
      if (!apiKey || !apiKey.trim()) {
        $out.text('Error: Please enter an API key first').css('color', '#d63638');
        return;
      }

      // Disable button during request
      $btn.prop('disabled', true).text(i18n.testing || 'Testing connection…');
      $out.text(i18n.testing || 'Testing connection…').css('color', '#666');

      $.post(ajaxUrl, {
        action: 'jalpi_ln_test_api_connection',
        nonce:  testNonce,
        api_key: apiKey
      })
      .done(function (res) {
        const originalBtnText = $btn.data('original-text') || 'Test API Connection';
        $btn.prop('disabled', false).text(originalBtnText);
        
        if (res && res.success) {
          $out.text(i18n.success || 'Connection successful.').css('color', '#198754');
        } else {
          const msg = (res && res.data && (res.data.message || res.data.detail)) || i18n.failed || 'Connection failed.';
          $out.text(msg).css('color', '#d63638');
        }
      })
      .fail(function (xhr, status, error) {
        const originalBtnText = $btn.data('original-text') || 'Test API Connection';
        $btn.prop('disabled', false).text(originalBtnText);
        
        // Enhanced error reporting
        let errorMsg = i18n.failed || 'Connection failed.';
        
        if (xhr.status === 0) {
          errorMsg = 'Network error: Request blocked or server unreachable.';
        } else if (xhr.status === 403) {
          errorMsg = 'Permission denied. Please refresh the page and try again.';
        } else if (xhr.status === 500) {
          errorMsg = 'Server error. Please check your server logs.';
        } else if (xhr.responseText) {
          try {
            const jsonResponse = JSON.parse(xhr.responseText);
            if (jsonResponse.data && jsonResponse.data.message) {
              errorMsg = jsonResponse.data.message;
            }
          } catch (e) {
            // Not JSON, use default message
          }
        }
        
        $out.text(errorMsg).css('color', '#d63638');
      });
    });
  })();

  /* ------------------------------------------------------------------
   * 2) Copy shortcode buttons (dashboard redundancy)
   * ------------------------------------------------------------------ */
  $(document).on('click', '.jalpi-ln-copy', function () {
    const text = $(this).data('copy');
    if (!text) return;
    navigator.clipboard.writeText(text).then(() => {
      const $btn = $(this);
      const original = $btn.text();
      $btn.text('Copied');
      setTimeout(() => $btn.text(original || 'Copy'), 1200);
    });
  });

  /* ------------------------------------------------------------------
   * 3) Fallback connection test button (if present elsewhere)
   * ------------------------------------------------------------------ */
  $(document).on('click', '#bwa_btn_test_api', function (e) {
    e.preventDefault();
    if (!ajaxUrl) return;

    const apiKey = $('#bwa_test_api_key').val();
    const $status = $('#bwa_test_status');
    $status.text(i18n.loading || 'Testing…');

    $.post(ajaxUrl, {
      action: 'jalpi_ln_test_api_connection',
      nonce:  testNonce,
      api_key: apiKey
    })
    .done(function (res) {
      if (res && res.success) {
        $status.text(i18n.success || 'Connected');
      } else {
        const msg = (res && res.data && (res.data.detail || res.data.message)) || i18n.error || 'Error';
        $status.text(msg);
      }
    })
    .fail(function () {
      $status.text(i18n.error || 'Request failed');
    });
  });

  /* ------------------------------------------------------------------
   * 4) OTP Settings Form Handler (Traditional Form Submission)
   * ------------------------------------------------------------------ */

  /* ------------------------------------------------------------------
   * 5) Toast helper (optional UI sugar)
   * ------------------------------------------------------------------ */
  function toast(msg) {
    const $el = $('<div class="jalpi-ln-toast"></div>').text(msg).appendTo('body');
    setTimeout(() => $el.addClass('show'), 10);
    setTimeout(() => $el.removeClass('show').fadeOut(300, () => $el.remove()), 2500);
  }
  window.bwaToast = toast;

  /* ------------------------------------------------------------------
   * IMPORTANT:
   * We intentionally DO NOT implement FLOWS table/modal handlers here.
   * That logic now lives inside admin/views/flows.php (inline script)
   * to avoid double-binding and duplicated behaviors.
   * ------------------------------------------------------------------ */
});
