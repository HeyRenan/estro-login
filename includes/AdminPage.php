<?php

declare(strict_types=1);

namespace SutilLogin;

if (!defined('ABSPATH')) {
    exit;
}

final class AdminPage
{
    private const PAGE_SLUG = 'sutil-login';
    private const OPTION_GROUP = 'sutil_login_settings_group';
    private const RESET_ACTION = 'sutil_login_reset';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'addSettingsPage']);
        add_action('admin_init', [$this, 'registerSettings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAssets']);
        add_action('admin_post_' . self::RESET_ACTION, [$this, 'handleReset']);
        add_filter('plugin_action_links_' . plugin_basename(SUTIL_LOGIN_FILE), [$this, 'addActionLink']);
    }

    /**
     * @param array<int, string> $links
     * @return array<int, string>
     */
    public function addActionLink(array $links): array
    {
        $url = admin_url('options-general.php?page=' . self::PAGE_SLUG);
        $settingsLink = sprintf(
            '<a href="%s">%s</a>',
            esc_url($url),
            esc_html__('Settings', 'sutil-login')
        );

        array_unshift($links, $settingsLink);

        return $links;
    }

    public function addSettingsPage(): void
    {
        add_options_page(
            __('Sutil Login', 'sutil-login'),
            __('Sutil Login', 'sutil-login'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'renderPage']
        );
    }

    public function registerSettings(): void
    {
        register_setting(
            self::OPTION_GROUP,
            SUTIL_LOGIN_OPTION,
            [
                'type'              => 'array',
                'sanitize_callback' => [Options::class, 'sanitize'],
                'default'           => Options::defaults(),
            ]
        );

        add_filter('pre_update_option_' . SUTIL_LOGIN_OPTION, [$this, 'ensureNonAutoload'], 10, 1);
    }

    /**
     * Ensure option row exists with autoload=false before WordPress inserts it.
     *
     * @param mixed $value
     * @return mixed
     */
    public function ensureNonAutoload(mixed $value): mixed
    {
        if (get_option(SUTIL_LOGIN_OPTION, null) === null && function_exists('add_option')) {
            add_option(SUTIL_LOGIN_OPTION, Options::defaults(), '', false);
        }

        return $value;
    }

    public function handleReset(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Permission denied.', 'sutil-login'), '', ['response' => 403]);
        }

        check_admin_referer(self::RESET_ACTION);

        update_option(SUTIL_LOGIN_OPTION, Options::defaults(), false);

        $redirectUrl = add_query_arg(
            'reset',
            '1',
            admin_url('options-general.php?page=' . self::PAGE_SLUG)
        );

        wp_safe_redirect($redirectUrl);
        exit;
    }

    public function enqueueAssets(string $hook): void
    {
        if ($hook !== 'settings_page_' . self::PAGE_SLUG) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_style('sutil-login-admin', SUTIL_LOGIN_URL . 'assets/admin.css', [], SUTIL_LOGIN_VERSION);
        wp_enqueue_script(
            'sutil-login-admin',
            SUTIL_LOGIN_URL . 'assets/admin.js',
            [],
            SUTIL_LOGIN_VERSION,
            [
                'in_footer' => true,
                'strategy'  => 'defer',
            ]
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function presets(): array
    {
        return [
            'slate-light' => [
                'label'         => __('Slate Light', 'sutil-login'),
                'layout'        => 'centered',
                'bg_color'      => '#f1f5f9',
                'bg_color_end'  => '',
                'card_bg_color' => '#ffffff',
                'primary_color' => '#0f172a',
                'card_radius'   => 8,
            ],
            'midnight-dark' => [
                'label'         => __('Midnight Dark', 'sutil-login'),
                'layout'        => 'centered',
                'bg_color'      => '#090d16',
                'bg_color_end'  => '#1e293b',
                'card_bg_color' => '#111827',
                'primary_color' => '#38bdf8',
                'card_radius'   => 16,
            ],
            'split-studio' => [
                'label'         => __('Split Studio', 'sutil-login'),
                'layout'        => 'split',
                'bg_color'      => '#1e1b4b',
                'bg_color_end'  => '#312e81',
                'card_bg_color' => '#ffffff',
                'primary_color' => '#4f46e5',
                'card_radius'   => 8,
            ],
            'warm-minimal' => [
                'label'         => __('Warm Minimal', 'sutil-login'),
                'layout'        => 'minimal',
                'bg_color'      => '#fafaf9',
                'bg_color_end'  => '',
                'card_bg_color' => '#ffffff',
                'primary_color' => '#c2410c',
                'card_radius'   => 8,
            ],
        ];
    }

    public function renderPage(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $options = Options::get();
        $defaults = Options::defaults();

        $logoUrl = $options['logo_id'] > 0 ? (wp_get_attachment_image_url((int) $options['logo_id'], 'medium') ?: '') : '';
        $fallbackLogoId = absint(get_theme_mod('custom_logo'));
        $fallbackLogoUrl = $fallbackLogoId > 0 ? (wp_get_attachment_image_url($fallbackLogoId, 'medium') ?: '') : '';
        $effectiveLogoUrl = $logoUrl !== '' ? $logoUrl : $fallbackLogoUrl;

        $bgImageUrl = $options['bg_image_id'] > 0 ? (wp_get_attachment_image_url((int) $options['bg_image_id'], 'large') ?: '') : '';
        $siteName = get_bloginfo('name');
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag after nonce-verified redirect.
        $isReset = isset($_GET['reset']) && is_string($_GET['reset']) && sanitize_key(wp_unslash($_GET['reset'])) === '1';

        $layoutLabels = [
            'centered' => __('Centered', 'sutil-login'),
            'split'    => __('Split', 'sutil-login'),
            'minimal'  => __('Minimal', 'sutil-login'),
        ];
        ?>
        <div class="wrap sl-admin">
            <div class="sl-topbar">
                <div>
                    <h1><?php esc_html_e('Sutil Login', 'sutil-login'); ?></h1>
                    <p class="sl-subtitle"><?php esc_html_e('Customize layout, branding, background, and security for wp-login.php in real time.', 'sutil-login'); ?></p>
                </div>
                <a class="sl-btn-secondary" href="<?php echo esc_url(wp_login_url()); ?>" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e('Open live login', 'sutil-login'); ?> &#8599;
                </a>
            </div>

            <?php if ($isReset) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('Settings restored to defaults.', 'sutil-login'); ?></p>
                </div>
            <?php endif; ?>

            <div class="sl-grid">
                <div class="sl-controls">
                    <form id="sutil-login-form" action="<?php echo esc_url(admin_url('options.php')); ?>" method="post">
                        <?php
                        settings_fields(self::OPTION_GROUP);
                        $this->renderPresetsSection();
                        $this->renderLayoutSection($options, $layoutLabels, $logoUrl);
                        $this->renderAppearanceSection($options, $defaults, $bgImageUrl);
                        $this->renderSecuritySection($options);
                        $this->renderTransferSection();
                        ?>

                        <div class="sl-actions">
                            <?php submit_button(__('Save changes', 'sutil-login'), 'primary', 'submit', false); ?>
                            <button
                                type="submit"
                                form="sutil-login-reset-form"
                                class="sl-btn-danger"
                                data-confirm-reset="<?php esc_attr_e('Restore all login settings to defaults?', 'sutil-login'); ?>"
                            >
                                <?php esc_html_e('Reset to defaults', 'sutil-login'); ?>
                            </button>
                        </div>
                    </form>

                    <form id="sutil-login-reset-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                        <input type="hidden" name="action" value="<?php echo esc_attr(self::RESET_ACTION); ?>">
                        <?php wp_nonce_field(self::RESET_ACTION); ?>
                    </form>
                </div>

                <?php $this->renderPreviewColumn($options, $layoutLabels, $effectiveLogoUrl, $fallbackLogoUrl, $bgImageUrl, $siteName); ?>
            </div>
        </div>
        <?php
    }

    private function renderPresetsSection(): void
    {
        $presets = self::presets();
        ?>
        <section class="sl-card">
            <h2><?php esc_html_e('Quick Presets', 'sutil-login'); ?></h2>
            <div class="sl-presets" data-presets="<?php echo esc_attr((string) wp_json_encode($presets)); ?>">
                <?php foreach ($presets as $presetSlug => $preset) : ?>
                    <button type="button" class="sl-preset-btn" data-preset="<?php echo esc_attr($presetSlug); ?>" aria-pressed="false">
                        <span class="sl-preset-swatch" style="--swatch-bg: <?php echo esc_attr((string) $preset['bg_color']); ?>; --swatch-accent: <?php echo esc_attr((string) $preset['primary_color']); ?>;" aria-hidden="true"></span>
                        <span><?php echo esc_html((string) $preset['label']); ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
    }

    /**
     * @param array<string, mixed>  $options
     * @param array<string, string> $layoutLabels
     */
    private function renderLayoutSection(array $options, array $layoutLabels, string $logoUrl): void
    {
        ?>
        <section class="sl-card">
            <h2><?php esc_html_e('Layout & Branding', 'sutil-login'); ?></h2>

            <fieldset class="sl-field sl-fieldset">
                <legend class="sl-label"><?php esc_html_e('Page layout', 'sutil-login'); ?></legend>
                <div class="sl-layouts">
                    <?php foreach ($layoutLabels as $slug => $label) : ?>
                        <label class="sl-layout-option">
                            <input
                                type="radio"
                                name="<?php echo esc_attr(SUTIL_LOGIN_OPTION); ?>[layout]"
                                value="<?php echo esc_attr($slug); ?>"
                                <?php checked($options['layout'], $slug); ?>
                            >
                            <span class="sl-layout-box sl-layout-box--<?php echo esc_attr($slug); ?>" aria-hidden="true"></span>
                            <span><?php echo esc_html($label); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <?php
            $this->renderMediaField(
                'logo_id',
                'logo',
                __('Logo', 'sutil-login'),
                (int) $options['logo_id'],
                $logoUrl,
                __('Select logo', 'sutil-login'),
                __('Select logo', 'sutil-login'),
                __('Remove logo', 'sutil-login'),
                __('When empty, automatically falls back to the Site Custom Logo.', 'sutil-login'),
                false
            );

            $this->renderRangeField(
                'logo_height',
                'sl_logo_height_val',
                __('Logo height', 'sutil-login'),
                (int) $options['logo_height'],
                24,
                160,
                2,
                'px'
            );
            ?>
        </section>
        <?php
    }

    /**
     * @param array<string, mixed> $options
     * @param array<string, mixed> $defaults
     */
    private function renderAppearanceSection(array $options, array $defaults, string $bgImageUrl): void
    {
        $radiiLabels = [
            '0'  => __('Sharp (0px)', 'sutil-login'),
            '8'  => __('Standard (8px)', 'sutil-login'),
            '16' => __('Rounded (16px)', 'sutil-login'),
        ];
        ?>
        <section class="sl-card">
            <h2><?php esc_html_e('Colors & Background', 'sutil-login'); ?></h2>

            <div class="sl-colors-grid">
                <?php
                $this->renderColorInput('bg_color', __('Background', 'sutil-login'), (string) $options['bg_color'], (string) $defaults['bg_color']);
                $this->renderColorInput('bg_color_end', __('Gradient end (optional)', 'sutil-login'), (string) $options['bg_color_end'], (string) $options['bg_color'], true);
                $this->renderColorInput('card_bg_color', __('Card background', 'sutil-login'), (string) $options['card_bg_color'], (string) $defaults['card_bg_color']);
                $this->renderColorInput('primary_color', __('Primary color', 'sutil-login'), (string) $options['primary_color'], (string) $defaults['primary_color']);
                ?>
            </div>

            <?php
            $this->renderMediaField(
                'bg_image_id',
                'bg',
                __('Background image', 'sutil-login'),
                (int) $options['bg_image_id'],
                $bgImageUrl,
                __('Select background image', 'sutil-login'),
                __('Select image', 'sutil-login'),
                __('Remove background image', 'sutil-login'),
                __('In Split layout, the image fills the side panel.', 'sutil-login'),
                true
            );

            $this->renderRangeField(
                'bg_overlay',
                'sl_bg_overlay_val',
                __('Background overlay', 'sutil-login'),
                (int) $options['bg_overlay'],
                0,
                90,
                5,
                '%',
                $bgImageUrl === '' ? 'is-muted' : '',
                'data-overlay-field'
            );

            $this->renderRadioPills('card_radius', __('Form border radius', 'sutil-login'), $radiiLabels, (string) $options['card_radius']);
            ?>
        </section>
        <?php
    }

    /**
     * @param array<string, mixed> $options
     */
    private function renderSecuritySection(array $options): void
    {
        ?>
        <section class="sl-card">
            <h2><?php esc_html_e('UX & Security', 'sutil-login'); ?></h2>

            <div class="sl-field">
                <label class="sl-label" for="sl_welcome_text"><?php esc_html_e('Welcome message (optional)', 'sutil-login'); ?></label>
                <input
                    type="text"
                    id="sl_welcome_text"
                    class="sl-input"
                    name="<?php echo esc_attr(SUTIL_LOGIN_OPTION); ?>[welcome_text]"
                    value="<?php echo esc_attr((string) $options['welcome_text']); ?>"
                    placeholder="<?php esc_attr_e('e.g. Sign in to manage your site.', 'sutil-login'); ?>"
                    maxlength="160"
                >
            </div>

            <div class="sl-field">
                <label class="sl-label" for="sl_footer_text"><?php esc_html_e('Footer note (optional)', 'sutil-login'); ?></label>
                <input
                    type="text"
                    id="sl_footer_text"
                    class="sl-input"
                    name="<?php echo esc_attr(SUTIL_LOGIN_OPTION); ?>[footer_text]"
                    value="<?php echo esc_attr((string) $options['footer_text']); ?>"
                    placeholder="<?php esc_attr_e('e.g. Need help? support@example.com', 'sutil-login'); ?>"
                    maxlength="160"
                >
            </div>

            <div class="sl-toggles">
                <?php
                $this->renderToggle('hide_language_switcher', __('Hide language switcher', 'sutil-login'), (bool) $options['hide_language_switcher']);
                $this->renderToggle('hide_back_to_blog', __('Hide "Back to site" link', 'sutil-login'), (bool) $options['hide_back_to_blog']);
                $this->renderToggle('generic_login_errors', __('Generic login error message (prevents username enumeration)', 'sutil-login'), (bool) $options['generic_login_errors']);
                ?>
            </div>
        </section>
        <?php
    }

    private function renderTransferSection(): void
    {
        ?>
        <section
            class="sl-card"
            data-transfer
            data-version="<?php echo esc_attr(SUTIL_LOGIN_VERSION); ?>"
            data-msg-exported="<?php esc_attr_e('Settings exported to JSON.', 'sutil-login'); ?>"
            data-msg-imported="<?php esc_attr_e('Settings loaded into preview. Click "Save changes" to apply.', 'sutil-login'); ?>"
            data-msg-invalid="<?php esc_attr_e('Invalid Sutil Login JSON file.', 'sutil-login'); ?>"
        >
            <h2><?php esc_html_e('Export & Import', 'sutil-login'); ?></h2>
            <p class="sl-transfer-desc"><?php esc_html_e('Transfer layout, colors, text, and toggles between sites. Logos and background images stay site-specific.', 'sutil-login'); ?></p>
            <div class="sl-transfer-row">
                <button type="button" class="sl-btn-secondary" data-transfer-export>
                    <?php esc_html_e('Export JSON', 'sutil-login'); ?>
                </button>
                <button type="button" class="sl-btn-secondary" data-transfer-import>
                    <?php esc_html_e('Import JSON', 'sutil-login'); ?>
                </button>
                <input type="file" accept="application/json,.json" data-transfer-file hidden>
            </div>
            <p class="sl-transfer-status" data-transfer-status role="status" aria-live="polite" hidden></p>
        </section>
        <?php
    }

    /**
     * @param array<string, mixed>  $options
     * @param array<string, string> $layoutLabels
     */
    private function renderPreviewColumn(
        array $options,
        array $layoutLabels,
        string $effectiveLogoUrl,
        string $fallbackLogoUrl,
        string $bgImageUrl,
        string $siteName
    ): void {
        ?>
        <aside class="sl-preview-col">
            <div class="sl-preview-wrap">
                <div class="sl-preview-head">
                    <div class="sl-preview-head__meta">
                        <strong><?php esc_html_e('Live preview', 'sutil-login'); ?></strong>
                        <span id="sl_preview_layout_badge" class="sl-preview-badge"><?php echo esc_html($layoutLabels[(string) $options['layout']] ?? (string) $options['layout']); ?></span>
                    </div>

                    <div class="sl-preview-modes" role="group" aria-label="<?php esc_attr_e('Preview viewport', 'sutil-login'); ?>">
                        <button type="button" class="sl-preview-mode" data-preview-mode="desktop" aria-pressed="true">
                            <?php esc_html_e('Desktop', 'sutil-login'); ?>
                        </button>
                        <button type="button" class="sl-preview-mode" data-preview-mode="mobile" aria-pressed="false">
                            <?php esc_html_e('Mobile', 'sutil-login'); ?>
                        </button>
                    </div>
                </div>

                <div id="sl_preview_viewport" class="sl-preview-viewport">
                    <div
                        id="sutil-login-preview"
                        class="sl-preview sl-preview--<?php echo esc_attr((string) $options['layout']); ?> <?php echo $bgImageUrl !== '' ? 'is-has-bg-image' : ''; ?>"
                        data-fallback-logo="<?php echo esc_url($fallbackLogoUrl); ?>"
                        data-layout-labels="<?php echo esc_attr((string) wp_json_encode($layoutLabels)); ?>"
                        aria-hidden="true"
                    >
                        <div class="sl-preview__aside"></div>
                        <div class="sl-preview__main">
                            <div class="sl-preview__stage">
                                <div class="sl-preview__logo <?php echo $effectiveLogoUrl === '' ? 'is-fallback' : ''; ?>">
                                    <img <?php echo $effectiveLogoUrl !== '' ? 'src="' . esc_url($effectiveLogoUrl) . '"' : ''; ?> alt="">
                                    <span class="sl-preview__site-name"><?php echo esc_html($siteName); ?></span>
                                </div>

                                <p class="sl-preview__welcome" <?php echo $options['welcome_text'] === '' ? 'hidden' : ''; ?>>
                                    <?php echo esc_html((string) $options['welcome_text']); ?>
                                </p>

                                <div class="sl-preview__card">
                                    <div class="sl-preview__field">
                                        <span><?php esc_html_e('Username or Email Address', 'sutil-login'); ?></span>
                                        <div class="sl-preview__input"></div>
                                    </div>
                                    <div class="sl-preview__field">
                                        <span><?php esc_html_e('Password', 'sutil-login'); ?></span>
                                        <div class="sl-preview__input"></div>
                                    </div>
                                    <div class="sl-preview__btn"><?php esc_html_e('Log In', 'sutil-login'); ?></div>
                                </div>

                                <div class="sl-preview__links">
                                    <span><?php esc_html_e('Lost your password?', 'sutil-login'); ?></span>
                                    <span class="sl-preview__back" <?php echo !empty($options['hide_back_to_blog']) ? 'hidden' : ''; ?>>
                                        &larr; <?php echo esc_html($siteName); ?>
                                    </span>
                                </div>

                                <p class="sl-preview__footer" <?php echo $options['footer_text'] === '' ? 'hidden' : ''; ?>>
                                    <?php echo esc_html((string) $options['footer_text']); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </aside>
        <?php
    }

    private function renderToggle(string $key, string $label, bool $checked): void
    {
        $name = SUTIL_LOGIN_OPTION . '[' . $key . ']';
        ?>
        <label class="sl-switch">
            <input type="hidden" name="<?php echo esc_attr($name); ?>" value="0">
            <input
                type="checkbox"
                name="<?php echo esc_attr($name); ?>"
                value="1"
                <?php checked($checked); ?>
            >
            <span class="sl-switch__track" aria-hidden="true"></span>
            <span><?php echo esc_html($label); ?></span>
        </label>
        <?php
    }

    private function renderMediaField(
        string $key,
        string $pickerKey,
        string $label,
        int $mediaId,
        string $mediaUrl,
        string $modalTitle,
        string $selectText,
        string $removeAria,
        string $description,
        bool $isBg
    ): void {
        $previewClass = trim('sl-media__preview ' . ($isBg ? 'sl-media__preview--bg ' : '') . ($mediaUrl === '' ? 'is-empty' : ''));
        ?>
        <div class="sl-field">
            <span class="sl-label"><?php echo esc_html($label); ?></span>
            <div class="sl-media" data-media-picker="<?php echo esc_attr($pickerKey); ?>" data-media-title="<?php echo esc_attr($modalTitle); ?>" data-media-button="<?php esc_attr_e('Use image', 'sutil-login'); ?>">
                <input
                    type="hidden"
                    id="sl_<?php echo esc_attr($key); ?>"
                    name="<?php echo esc_attr(SUTIL_LOGIN_OPTION . '[' . $key . ']'); ?>"
                    value="<?php echo esc_attr((string) $mediaId); ?>"
                >
                <div class="<?php echo esc_attr($previewClass); ?>">
                    <img <?php echo $mediaUrl !== '' ? 'src="' . esc_url($mediaUrl) . '"' : ''; ?> alt="">
                </div>
                <div class="sl-media__actions">
                    <div class="sl-media__btn-row">
                        <button type="button" class="sl-btn-secondary" data-media-select<?php echo $isBg ? ' aria-label="' . esc_attr($modalTitle) . '"' : ''; ?>><?php echo esc_html($selectText); ?></button>
                        <button type="button" class="sl-btn-danger" data-media-remove aria-label="<?php echo esc_attr($removeAria); ?>" <?php echo $mediaUrl === '' ? 'hidden' : ''; ?>>
                            <?php esc_html_e('Remove', 'sutil-login'); ?>
                        </button>
                    </div>
                    <p class="description"><?php echo esc_html($description); ?></p>
                </div>
            </div>
        </div>
        <?php
    }

    private function renderRangeField(
        string $key,
        string $badgeId,
        string $label,
        int $value,
        int $min,
        int $max,
        int $step,
        string $unit,
        string $extraClass = '',
        string $wrapperAttr = ''
    ): void {
        $id = 'sl_' . $key;
        $classes = trim('sl-field ' . $extraClass);
        ?>
        <div class="<?php echo esc_attr($classes); ?>"<?php echo $wrapperAttr !== '' ? ' ' . esc_attr($wrapperAttr) : ''; ?>>
            <label class="sl-label" for="<?php echo esc_attr($id); ?>">
                <span><?php echo esc_html($label); ?></span>
                <strong id="<?php echo esc_attr($badgeId); ?>" class="sl-range-badge"><?php echo esc_html($value . $unit); ?></strong>
            </label>
            <input
                type="range"
                id="<?php echo esc_attr($id); ?>"
                name="<?php echo esc_attr(SUTIL_LOGIN_OPTION . '[' . $key . ']'); ?>"
                min="<?php echo esc_attr((string) $min); ?>"
                max="<?php echo esc_attr((string) $max); ?>"
                step="<?php echo esc_attr((string) $step); ?>"
                value="<?php echo esc_attr((string) $value); ?>"
            >
        </div>
        <?php
    }

    /**
     * @param array<string, string> $choices
     */
    private function renderRadioPills(string $key, string $legend, array $choices, string $current): void
    {
        ?>
        <fieldset class="sl-field sl-fieldset">
            <legend class="sl-label"><?php echo esc_html($legend); ?></legend>
            <div class="sl-pills">
                <?php foreach ($choices as $value => $label) : ?>
                    <label class="sl-pill">
                        <input
                            type="radio"
                            name="<?php echo esc_attr(SUTIL_LOGIN_OPTION . '[' . $key . ']'); ?>"
                            value="<?php echo esc_attr((string) $value); ?>"
                            <?php checked($current, (string) $value); ?>
                        >
                        <span><?php echo esc_html($label); ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <?php
    }

    private function renderColorInput(string $key, string $label, string $value, string $pickerFallback, bool $isOptional = false): void
    {
        $pickerValue = $value !== '' ? $value : $pickerFallback;
        /* translators: %s: color field label. */
        $pickerAria = sprintf(__('%s color picker', 'sutil-login'), $label);
        /* translators: %s: color field label. */
        $hexAria = sprintf(__('%s hex value', 'sutil-login'), $label);
        /* translators: %s: color field label. */
        $clearAria = sprintf(__('Clear %s', 'sutil-login'), $label);
        ?>
        <div class="sl-color-control" data-color-control>
            <label class="sl-label" for="sl_<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
            <div class="sl-color-row">
                <input
                    type="color"
                    value="<?php echo esc_attr($pickerValue); ?>"
                    aria-label="<?php echo esc_attr($pickerAria); ?>"
                    data-color-swatch
                >
                <input
                    type="text"
                    id="sl_<?php echo esc_attr($key); ?>"
                    name="<?php echo esc_attr(SUTIL_LOGIN_OPTION . '[' . $key . ']'); ?>"
                    value="<?php echo esc_attr($value); ?>"
                    placeholder="<?php echo $isOptional ? esc_attr__('None', 'sutil-login') : ''; ?>"
                    aria-label="<?php echo esc_attr($hexAria); ?>"
                    maxlength="7"
                    data-color-hex
                >
                <?php if ($isOptional) : ?>
                    <button
                        type="button"
                        class="sl-btn-ghost"
                        aria-label="<?php echo esc_attr($clearAria); ?>"
                        data-color-clear
                    ><?php esc_html_e('Clear', 'sutil-login'); ?></button>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
}
