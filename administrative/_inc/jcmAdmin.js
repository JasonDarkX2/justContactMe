jQuery(document).ready(function ($) {
    'use strict';

    let hasUnsavedChanges = false;
    let isSaved = false;

    const $msg = $('#msg');
    const logSelectors = '#whiteListedLog option, #blackListedLog option, #blackListedDomainLog option';

    function renderAjaxResponse(response) {
        let isSuccess = false;

        if (typeof response === 'object' && response !== null) {
            isSuccess = Boolean(response.success);
            const text = (response.data && response.data.message)
                ? String(response.data.message)
                : (isSuccess ? 'Settings Saved' : 'An error occurred.');
            const cssClass = isSuccess ? 'successmsg' : 'error';

            const $badge = $('<span></span>').addClass(cssClass).text(text);
            $msg.empty().append($badge).show();
        } else {
            const html = String(response || '');
            isSuccess = html.indexOf('class="error"') === -1 && html.indexOf('failedmsg') === -1;
            $msg.html(html).show();
        }

        $msg.find('.successmsg').css({
            color: '#155724',
            background: '#d4edda',
            padding: '8px 12px',
            display: 'inline-block',
            borderRadius: '4px'
        });
        $msg.find('.error').css({
            color: '#721c24',
            background: '#f8d7da',
            padding: '8px 12px',
            display: 'inline-block',
            borderRadius: '4px'
        });

        return isSuccess;
    }

    function renderAjaxError(xhr, fallbackText) {
        if (xhr.responseJSON) {
            renderAjaxResponse(xhr.responseJSON);
            return;
        }
        if (xhr.responseText) {
            renderAjaxResponse(xhr.responseText);
            return;
        }
        renderAjaxResponse({ success: false, data: { message: fallbackText } });
    }

    function markDirty() {
        hasUnsavedChanges = true;
        isSaved = false;
        $msg.html('<span class="error blink">You have unsaved changes</span>').show();
    }

    $(window).on('beforeunload', function () {
        if (hasUnsavedChanges && !isSaved) {
            return 'You have unsaved changes.';
        }
    });

    // 1. Restore active tab from localStorage safely
    const savedTab = localStorage.getItem('currentTab');
    const hasSavedPanel = Boolean(savedTab && $(savedTab).length);
    const $initialPanel = hasSavedPanel ? $(savedTab) : $('#emailSettings');

    $('.tabLinks').removeClass('active');
    if (hasSavedPanel) {
        $(savedTab.replace('Settings', '')).addClass('active');
    } else {
        $('#email').addClass('active');
    }

    $('.panelSection').hide().attr('hidden', true);
    $initialPanel.removeAttr('hidden').show().find('form').attr('id', 'activeForm');

    // 2. Track unsaved changes
    $(document).on('change', '.panelSection input, .panelSection textarea, .panelSection select', function () {
        markDirty();
    });

    // 3. Toggle reCAPTCHA fields
    $(document).on('change', '[name="reCaptchaEnabled"]', function () {
        const isDisabled = !this.checked;
        $('[name="siteKey"], [name="secretKey"], #reCaptchaConfig input').prop('disabled', isDisabled);
    });

    $('.sbuttons input').prop('disabled', true);

    // 4. Toggle attachment options
    $(document).on('change', 'input[name="attachment"]:radio', function () {
        if ($(this).val() === 'true') {
            $('#attachmentOpt').removeAttr('hidden').show();
        } else {
            $('#attachmentOpt').hide();
        }
    });

    // 5. Insert message tags at cursor position
    $(document).on('click', '.TagClick', function (e) {
        e.preventDefault();
        const $body = $('#msgBody');
        const bodyEl = $body[0];
        if (!bodyEl) {
            return;
        }

        const tag = $(this).text();
        const text = $body.val() || '';
        const pos = typeof bodyEl.selectionStart === 'number' ? bodyEl.selectionStart : text.length;

        $body.val(text.substring(0, pos) + tag + text.substring(pos)).trigger('change');
    });

    // 6. Test mail & attachment links
    $(document).on('click', '#testMail, #AttachmentTest', function (e) {
        e.preventDefault();
        $.get($(this).attr('href'))
            .done(function (response) {
                renderAjaxResponse(response);
            })
            .fail(function (xhr) {
                renderAjaxError(xhr, 'Test mail request failed.');
            });
    });

    // 7. Action links for logs
    $(document).on('click', '.actionLink, .actionLinkSelect', function (e) {
        e.preventDefault();
        const $this = $(this);
        const targetId = $this.hasClass('actionLinkSelect')
            ? $this.parent().find('select').attr('id')
            : $this.parent().children(':first').attr('id');

        if (!targetId) {
            return;
        }

        const elementSelector = '#' + targetId;
        $.get($this.attr('href'))
            .done(function (response) {
                renderAjaxResponse(response);
                $(elementSelector).load(window.location.href + ' ' + elementSelector + ' > *');
            })
            .fail(function (xhr) {
                renderAjaxError(xhr, 'Action failed.');
            });
    });

    // 8. Tab switching
    $(document).on('click', '.tabLinks', function (e) {
        e.preventDefault();

        if (hasUnsavedChanges && !isSaved) {
            if (!window.confirm('You have unsaved changes. Discard changes and switch tabs?')) {
                return;
            }
        }

        hasUnsavedChanges = false;
        isSaved = false;

        const targetPanel = '#' + $(this).attr('id') + 'Settings';
        $('.tabLinks').removeClass('active');
        $(this).addClass('active');

        $('#activeForm').removeAttr('id');
        $('.panelSection').hide().attr('hidden', true);

        localStorage.setItem('currentTab', targetPanel);
        $(targetPanel).removeAttr('hidden').show().find('form').attr('id', 'activeForm');
        $msg.empty();
    });

    // 9. Whitelist / Blacklist log controls
    $(document).on('click', '#logLeftBtn', function (e) {
        e.preventDefault();
        const $selected = $('#blackListedLog option:selected');
        if ($selected.length) {
            $('#whiteListedLog').append($selected);
            markDirty();
        }
    });

    $(document).on('click', '#logRightBtn', function (e) {
        e.preventDefault();
        const $selected = $('#whiteListedLog option:selected');
        if ($selected.length) {
            $('#blackListedLog').append($selected);
            markDirty();
        }
    });

    $(document).on('click', '.blackListDomain', function (e) {
        e.preventDefault();
        const selectId = $(this).closest('.halfPanel').find('select').attr('id');
        const $selectedOptions = $('#' + selectId + ' option:selected');

        if ($selectedOptions.length === 0) {
            window.alert('Please select a valid email address first.');
            return;
        }

        const $domainLog = $('#blackListedDomainLog');
        let addedAny = false;

        $selectedOptions.each(function () {
            const rawSource = String($(this).val() || $(this).text());
            const match = rawSource.match(/@([a-z0-9.-]+\.[a-z]{2,})/i);

            if (!match) {
                window.alert('Please select a valid email address first.');
                return;
            }

            const domain = match[1].toLowerCase();

            if ($domainLog.find('option[value="' + domain + '"]').length === 0) {
                $('<option></option>').text(domain).val(domain).appendTo($domainLog);
                addedAny = true;
            } else {
                window.alert('The selected domain (' + domain + ') is already blacklisted.');
            }
        });

        if (addedAny) {
            markDirty();
        }
    });

    $(document).on('click', '.removeEntry', function (e) {
        e.preventDefault();
        const $selected = $(this).closest('.halfPanel').find('option:selected');
        if ($selected.length) {
            $selected.remove();
            markDirty();
        }
    });

    // 10. Live Contact Form Theme & Custom CSS Preview
    $(document).on('change', '#formTheme', function () {
        const selectedTheme = $(this).val() || '';
        const $previewSection = $('.previewBox #contactSection, #jcmPreviewContainer');

        $previewSection.removeClass('dark-theme light-theme trans-theme trans-heme');
        if (selectedTheme) {
            $previewSection.addClass(selectedTheme);
        }
    });

    $(document).on('input', '#customCSS', function () {
        $('#jcmLivePreviewCSS').text($(this).val());
    });

    // 11. Form submission handler for all settings tabs
    $(document).on('submit', '.panelSection form', function (e) {
        e.preventDefault();

        $(logSelectors).prop('selected', true);

        const $form = $(this);
        const targetUrl = $form.attr('action') || controller.ajaxUrl;
        let formData = $form.serialize();

        if (formData.indexOf('action=') === -1) {
            const ajaxAction = $form.data('action') || controller.action;
            formData += '&action=' + encodeURIComponent(ajaxAction);
        }
        if (formData.indexOf('nonce=') === -1) {
            formData += '&nonce=' + encodeURIComponent(controller.nonce);
        }

        $.ajax({
            type: 'POST',
            url: targetUrl,
            data: formData
        })
            .done(function (response) {
                const succeeded = renderAjaxResponse(response);
                if (succeeded) {
                    isSaved = true;
                    hasUnsavedChanges = false;
                }
            })
            .fail(function (xhr) {
                renderAjaxError(xhr, 'Request failed. Please try again.');
            })
            .always(function () {
                $(logSelectors).prop('selected', false);
            });
    });
});