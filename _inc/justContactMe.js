/*! justContactMePlugin - v1.10.xx
 * https://jasondarkx2.com/
 * https://github.com
 * Copyright (c) 2019-2026 JasonDarkX2; */

jQuery(document).ready(function ($) {
    'use strict';

    const $form = $('#contactForm');
    if (!$form.length) {
        return;
    }

    const allowedExtensions = (typeof controller !== 'undefined' && controller.extensions)
        ? String(controller.extensions).trim()
        : '';
    const formattedExtensions = allowedExtensions ? allowedExtensions.replace(/\|/g, ', .') : '';

    const $attachmentDisplay = $('#jcmAttachment');
    const $fileInput = $('#file');
    const $submitBtn = $('#submit');
    const $statusBox = $('#success');

    // Trigger hidden file input when clicking the display text field
    $attachmentDisplay.on('click', function () {
        $fileInput.trigger('click');
    });

    // Handle file selection and client-side size/extension checks
    $fileInput.on('change', function () {
        const fileInput = this;
        $attachmentDisplay.removeClass('error');

        if (!fileInput.files || fileInput.files.length === 0) {
            $attachmentDisplay.val('');
            return;
        }

        const file = fileInput.files[0];
        $attachmentDisplay.val(file.name);

        const sizeLimit = (typeof controller !== 'undefined' && controller.sizeLimit)
            ? parseInt(controller.sizeLimit, 10)
            : 0;

        if (sizeLimit > 0 && file.size > sizeLimit) {
            $attachmentDisplay.val('');
            fileInput.value = '';
            const limitMB = (sizeLimit / (1024 * 1024)).toFixed(2);
            $attachmentDisplay
                .addClass('error')
                .attr('placeholder', 'Error: The file was larger than ' + limitMB + 'MB');
            return;
        }

        if (typeof $fileInput.valid === 'function' && !$fileInput.valid()) {
            $attachmentDisplay.val('');
            fileInput.value = '';
            $attachmentDisplay
                .addClass('error')
                .attr('placeholder', 'Error: only attach .' + formattedExtensions + ' files.');
        }
    });

    // Reset attachment display text when clicking the form's Clear/Reset button
    $form.on('reset', function () {
        $attachmentDisplay.val('').removeClass('error');
        if (typeof window.grecaptcha !== 'undefined') {
            window.grecaptcha.reset();
        }
    });

    $form.validate({
        // Allow jQuery Validate to validate #file even though it has display:none
        ignore: ':hidden:not(#file)',
        rules: {
            cname: {
                required: true,
                minlength: 2
            },
            email: {
                required: true,
                email: true
            },
            subject: {
                required: true,
                minlength: 2
            },
            message: {
                required: true,
                minlength: 1
            },
            mailAttachment: {
                required: false,
                extension: allowedExtensions || false
            }
        },
        messages: {
            cname: 'Please enter your name.',
            email: 'Please enter a valid email address.',
            subject: 'Please enter a subject.',
            message: 'Please enter something here.',
            mailAttachment: 'Error: only attach .' + formattedExtensions + ' files.'
        },
        errorElement: 'div',
        errorPlacement: function (error, element) {
            if (element.attr('id') === 'file') {
                $attachmentDisplay.addClass('error').attr('placeholder', error.text());
            } else {
                element.attr('placeholder', error.text());
            }
        },
        submitHandler: function (form) {
            const formData = new FormData(form);
            formData.append('action', controller.action);
            formData.append('nonce', controller.nonce);

            $submitBtn.prop('disabled', true);

            $.ajax({
                type: 'POST',
                url: controller.emailController,
                data: formData,
                processData: false,
                contentType: false
            })
                .done(function (response) {
                    $statusBox.html(response);

                    // Reset form fields if email sent successfully
                    if (typeof response === 'string' && response.indexOf('successmsg') !== -1) {
                        form.reset();
                        $attachmentDisplay.val('').removeClass('error');
                    }
                })
                .fail(function (jqXHR) {
                    const errorMsg = jqXHR.responseText ||
                        '<label class="failedmsg">An error occurred while sending your message.</label>';
                    $statusBox.html(errorMsg);
                })
                .always(function () {
                    $submitBtn.prop('disabled', false);

                    // Always reset reCAPTCHA after submission so single-use tokens are refreshed
                    if (typeof window.grecaptcha !== 'undefined') {
                        window.grecaptcha.reset();
                    }
                });

            return false;
        }
    });
});