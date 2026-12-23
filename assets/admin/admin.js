/**
 * Admin JavaScript for Shopify Product Showcase
 * Settings page behaviour (connection, cache, OAuth buttons)
 */

(function($) {
    'use strict';

    /**
     * Settings Page Enhancements
     */
    $(document).ready(function() {
        // Move WP's Help / Screen Options bar to sit directly beneath the hero.
        prodshowRelocateScreenMeta();

        // Auto-hide success notices after 5 seconds
        $('.prodshow-connection-status.success').delay(5000).fadeOut(400);

        // Show that the settings are being saved
        $('#prodshow-settings-form').on('submit', function() {
            $(this).find('.button-primary').val('Saving...');
        });

        // Clear Cache button handler
        $('#prodshow-clear-cache-btn').on('click', function(e) {
            e.preventDefault();
            
            if (!confirm('Are you sure you want to clear the cache? This will fetch fresh data from Shopify on the next request.')) {
                return;
            }
            
            var $btn = $(this);
            var originalText = $btn.text();
            var nonce = $('#prodshow-clear-cache-nonce').val();
            
            // Disable button and show loading state
            $btn.prop('disabled', true).text('Clearing...');
            
            // Create and submit a hidden form
            var $form = $('<form method="post" action="">')
                .append($('<input type="hidden" name="prodshow_clear_cache" value="1">'))
                .append($('<input type="hidden" name="_wpnonce" value="' + nonce + '">'))
                .appendTo('body');
            
            // Submit the form which will reload the page with success message
            $form.submit();
        });

        /**
         * Send a connection form and follow the redirect it returns
         *
         * @param {jQuery}   $form  Form being submitted.
         * @param {jQuery}   $error Element that shows an error message.
         * @param {Object}   data   Request data.
         * @param {Function} onFail Optional callback, receives the error code.
         */
        function sendConnectionForm($form, $error, data, onFail) {
            var $btn = $form.find('button[type="submit"]').prop('disabled', true);
            var $spinner = $form.find('.spinner').addClass('is-active');

            function fail(message, code) {
                $error.text(message || prodshowAdmin.requestFailed);
                $btn.prop('disabled', false);
                $spinner.removeClass('is-active');
                if (onFail) {
                    onFail(code);
                }
            }

            $error.text('');

            $.post(ajaxurl, data).done(function(response) {
                if (response.success && response.data.redirect_url) {
                    window.location.href = response.data.redirect_url;
                } else {
                    fail(response.data && response.data.message, response.data && response.data.code);
                }
            }).fail(function() {
                fail();
            });
        }

        /**
         * Quick Connect: only needs the store address
         */
        $('#prodshow-quick-connect-form').on('submit', function(e) {
            e.preventDefault();

            sendConnectionForm($(this), $('#prodshow-quick-connect-error'), {
                action: 'prodshow_quick_connect',
                nonce: $('#prodshow-quick-connect-nonce').val(),
                shop_url: $('#prodshow_shopify_url').val()
            }, function(code) {
                // The store can only be connected with an app: show how
                if (code === 'store_locked') {
                    $('#prodshow-app-connection').prop('open', true);
                }
            });
        });

        /**
         * Connect with a Shopify app: continues on Shopify's approval page
         */
        $('#prodshow-app-connect-form').on('submit', function(e) {
            e.preventDefault();

            sendConnectionForm($(this), $('#prodshow-app-connect-error'), {
                action: 'prodshow_initiate_oauth',
                nonce: $('#prodshow-oauth-nonce').val(),
                shop_url: $('#prodshow_shopify_url').val(),
                client_id: $('#prodshow_shopify_client_id').val(),
                client_secret: $('#prodshow_shopify_client_secret').val()
            });
        });

        /**
         * Disconnect from Shopify
         */
        $('#prodshow-disconnect-btn').on('click', function(e) {
            e.preventDefault();
            
            if (!confirm('Are you sure you want to disconnect from Shopify? Your products will stop showing on this site until you connect again.')) {
                return;
            }
            
            var $btn = $(this);
            var nonce = $('#prodshow-oauth-nonce').val();
            
            $btn.prop('disabled', true).text('Disconnecting...');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'prodshow_disconnect_shopify',
                    nonce: nonce
                },
                success: function(response) {
                    if (response.success) {
                        // Reload the page to show disconnected state
                        window.location.reload();
                    } else {
                        alert(response.data.message || 'Failed to disconnect. Please try again.');
                        $btn.prop('disabled', false).text('Disconnect');
                    }
                },
                error: function() {
                    alert('Connection error. Please try again.');
                    $btn.prop('disabled', false).text('Disconnect');
                }
            });
        });

        /**
         * Copy Redirect URL to clipboard
         */
        $('#prodshow-copy-redirect-url').on('click', function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            var redirectUrl = $('#prodshow-redirect-url').text();
            
            // Copy to clipboard
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(redirectUrl).then(function() {
                    showCopySuccess($btn);
                }).catch(function() {
                    fallbackCopy(redirectUrl, $btn);
                });
            } else {
                fallbackCopy(redirectUrl, $btn);
            }
        });

        function fallbackCopy(text, $btn) {
            var $temp = $('<textarea>');
            $('body').append($temp);
            $temp.val(text).select();
            try {
                document.execCommand('copy');
                showCopySuccess($btn);
            } catch (err) {
                alert('Failed to copy. Please copy manually.');
            }
            $temp.remove();
        }

        function showCopySuccess($btn) {
            var $icon = $btn.find('.dashicons');
            $icon.removeClass('dashicons-clipboard').addClass('dashicons-yes');
            $btn.addClass('copied');
            
            setTimeout(function() {
                $icon.removeClass('dashicons-yes').addClass('dashicons-clipboard');
                $btn.removeClass('copied');
            }, 2000);
        }

        /**
         * Refresh API Version
         */
        $('#prodshow-refresh-api-version').on('click', function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            var $icon = $btn.find('.dashicons');
            var nonce = $('#prodshow-api-version-nonce').val() || $('#prodshow-oauth-nonce').val() || $('#prodshow-clear-cache-nonce').val();
            
            // Show loading state
            $btn.prop('disabled', true);
            $icon.addClass('prodshow-spin');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'prodshow_refresh_api_version',
                    nonce: nonce
                },
                success: function(response) {
                    if (response.success) {
                        // Update the displayed version
                        var $display = $('.prodshow-api-version-display');
                        var newHtml = response.data.version + 
                            ' <span class="prodshow-auto-detected">(' + 'auto-detected' + ')</span>' +
                            ' <button type="button" id="prodshow-refresh-api-version" class="button button-small" title="Refresh API Version">' +
                            '<span class="dashicons dashicons-update"></span></button>';
                        $display.html(newHtml);
                        
                        // Show success feedback
                        alert(response.data.message);
                        
                        // Reload to update all references
                        window.location.reload();
                    } else {
                        alert(response.data.message || 'Failed to refresh API version.');
                        $btn.prop('disabled', false);
                        $icon.removeClass('prodshow-spin');
                    }
                },
                error: function() {
                    alert('Connection error. Please try again.');
                    $btn.prop('disabled', false);
                    $icon.removeClass('prodshow-spin');
                }
            });
        });

    });

    /**
     * Move WP's #screen-meta (the Help / Screen Options slide-down panel) and
     * #screen-meta-links (the Help / Screen Options buttons) from above the
     * page into a slot directly after the branded hero, so the collapse bar
     * appears below the hero instead of floating over the top of the page.
     *
     * Preserves WP's native DOM order (panel before buttons) so the slide-down
     * behaviour keeps working. CSS keeps the bar hidden until the body gets the
     * prodshow-meta-ready class added here, avoiding a flash in its default
     * position.
     */
    function prodshowRelocateScreenMeta() {
        if (!document.body.classList.contains('prodshow-active')) {
            return;
        }

        var hero = document.querySelector('.prodshow-hero');
        if (!hero) {
            return;
        }

        var meta = document.getElementById('screen-meta');
        var metaLinks = document.getElementById('screen-meta-links');

        var anchor = hero;
        if (meta) {
            anchor.after(meta);
            anchor = meta;
        }
        if (metaLinks) {
            anchor.after(metaLinks);
        }

        document.body.classList.add('prodshow-meta-ready');
    }

})(jQuery);

