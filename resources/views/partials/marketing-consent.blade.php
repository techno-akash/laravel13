<section class="marketing-consent" id="marketing-consent" aria-label="Cookie preferences" hidden>
    <div>
        <strong>Cookie preferences</strong>
        <p>Allow analytics and marketing to help us measure product views, purchases and campaigns.</p>
    </div>
    <div class="marketing-consent-actions">
        <button class="btn small" type="button" data-marketing-choice="essential">Essential only</button>
        <button class="btn small primary" type="button" data-marketing-choice="allow">Allow tracking</button>
    </div>
</section>

@push('scripts')
    <script>
        (() => {
            const config = {{ Js::from($marketing) }};
            const container = document.getElementById('marketing-consent');
            const preferences = document.getElementById('marketing-preferences');
            const choiceKey = 'northline:marketing-consent:v1';
            let started = false;
            let openedFromPreferences = false;

            function read(key) {
                try {
                    return localStorage.getItem(key);
                } catch {
                    return null;
                }
            }

            function remember(key, value) {
                try {
                    localStorage.setItem(key, value);
                    return true;
                } catch {
                    return false;
                }
            }

            function loadScript(source) {
                const script = document.createElement('script');
                script.src = source;
                script.async = true;
                script.referrerPolicy = 'strict-origin';
                document.head.append(script);
            }

            function startTracking() {
                if (started || !config.trackPage) {
                    return;
                }
                started = true;

                const event = config.event;
                const transactionId = event?.name === 'purchase' ? event.data.transaction_id : null;
                const purchaseKey = transactionId ? 'northline:purchase:' + transactionId : null;
                const sendEvent = event && (!purchaseKey || !read(purchaseKey));

                if (config.tagManager || config.analytics) {
                    const dataLayer = window.dataLayer = window.dataLayer || [];

                    if (config.tagManager) {
                        dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
                        loadScript('https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(config.tagManager));
                        if (sendEvent) {
                            dataLayer.push({ ecommerce: null });
                            dataLayer.push({ event: event.name, ecommerce: event.data });
                        }
                    } else {
                        function gtag() {
                            dataLayer.push(arguments);
                        }

                        window.gtag = gtag;
                        gtag('js', new Date());
                        gtag('config', config.analytics, {
                            allow_google_signals: false,
                            allow_ad_personalization_signals: false
                        });
                        if (sendEvent) {
                            gtag('event', event.name, event.data);
                        }
                        loadScript('https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(config.analytics));
                    }
                }

                if (config.metaPixel) {
                    const pixel = function () {
                        if (pixel.callMethod) {
                            pixel.callMethod.apply(pixel, arguments);
                        } else {
                            pixel.queue.push(arguments);
                        }
                    };

                    pixel.queue = [];
                    pixel.push = pixel;
                    pixel.loaded = true;
                    pixel.version = '2.0';
                    window.fbq = window._fbq = pixel;
                    pixel('set', 'autoConfig', false, config.metaPixel);
                    pixel('init', config.metaPixel);
                    pixel('track', 'PageView');

                    if (sendEvent) {
                        const details = {
                            content_type: 'product',
                            content_ids: event.data.items.map(item => item.item_id),
                            contents: event.data.items.map(item => ({
                                id: item.item_id,
                                quantity: item.quantity,
                                item_price: item.price
                            })),
                            currency: event.data.currency,
                            value: event.data.value
                        };

                        if (purchaseKey) {
                            pixel('track', 'Purchase', details, { eventID: purchaseKey });
                        } else {
                            pixel('track', 'ViewContent', details);
                        }
                    }

                    loadScript('https://connect.facebook.net/en_US/fbevents.js');
                }

                if (sendEvent && purchaseKey) {
                    remember(purchaseKey, '1');
                }
            }

            preferences.hidden = false;
            preferences.onclick = () => {
                openedFromPreferences = true;
                container.hidden = false;
                container.querySelector('button').focus({ preventScroll: true });
            };

            container.addEventListener('click', function (event) {
                const choice = event.target.closest('[data-marketing-choice]')?.dataset.marketingChoice;
                if (!choice) {
                    return;
                }

                const retained = remember(choiceKey, choice);
                container.hidden = true;
                if (openedFromPreferences) {
                    preferences.focus({ preventScroll: true });
                    openedFromPreferences = false;
                }
                if (choice === 'allow') {
                    startTracking();
                } else if (started) {
                    if (!retained && config.metaPixel) {
                        window.fbq('consent', 'revoke');
                    }
                    window.location.reload();
                }
            });

            window.addEventListener('storage', event => {
                if (event.key === choiceKey && event.newValue === 'essential' && started) {
                    window.location.reload();
                }
            });

            const saved = read(choiceKey);
            if (saved === 'allow') {
                startTracking();
            } else if (saved !== 'essential' && config.trackPage) {
                container.hidden = false;
            }
        })();
    </script>
@endpush
