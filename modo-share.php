<?php
/**
 * Plugin Name: Modo Share
 * Description: Przyjazne prywatności przyciski udostępniania — Facebook, X, LinkedIn, WhatsApp, Telegram, e-mail i kopiowanie linku. Bez skryptów firm trzecich.
 * Version: 1.0.1
 * Author: multicolor-rgb
 * Author URI: https://ko-fi.com/multicolorplugins
 * Plugin URI: https://github.com/ModoCMS-Plugins/plugin-modo-share
 * Text Domain: modo-share
 * Credits: ShareOn by risingisland (functional inspiration).
 *
 * @package ModoShare
 */

declare(strict_types=1);

if (!defined('MODO_SHARE_VERSION')) {
    define('MODO_SHARE_VERSION', '1.0.1');
    define('MODO_SHARE_ID', 'modo-share');
    define('MODO_SHARE_DIR', __DIR__);
}

if (!class_exists('ModoShare_I18n')) {
    final class ModoShare_I18n
    {
        /** @var array<string,array<string,string>> */
        private static array $dictionaries = [];
        /** @var array<string,bool> */
        private static array $loaded = [];

        public static function locale(): string
        {
            if (defined('IN_ADMIN') && IN_ADMIN === true && class_exists('\Core\I18n')) {
                return (string) \Core\I18n::getAdminLocale();
            }
            if (class_exists('\Core\I18n')) {
                return (string) \Core\I18n::getLocale();
            }
            return 'en';
        }

        /** @return array<string,string> */
        private static function dictionary(string $locale): array
        {
            $locale = strtolower((string) preg_replace('/[^a-z0-9_-]/i', '', $locale));
            if ($locale === '') {
                $locale = 'en';
            }
            if (isset(self::$loaded[$locale])) {
                return self::$dictionaries[$locale] ?? [];
            }
            $data = [];
            $directories = [MODO_SHARE_DIR . '/assets/lang/', MODO_SHARE_DIR . '/lang/'];
            $candidates = [$locale];
            if (strlen($locale) > 2) {
                $candidates[] = substr($locale, 0, 2);
            }
            $candidates[] = 'en';
            foreach ($candidates as $candidate) {
                foreach ($directories as $directory) {
                    $file = $directory . $candidate . '.php';
                    if (!is_file($file)) {
                        continue;
                    }
                    $tmp = include $file;
                    if (is_array($tmp)) {
                        $data += $tmp;
                    }
                    break;
                }
            }
            self::$loaded[$locale] = true;
            self::$dictionaries[$locale] = $data;
            return $data;
        }

        /** @param array<int,string|int|float> $args */
        public static function t(string $key, array $args = []): string
        {
            $dictionary = self::dictionary(self::locale());
            $value = isset($dictionary[$key]) && is_string($dictionary[$key]) && $dictionary[$key] !== ''
                ? $dictionary[$key]
                : $key;
            if ($args !== []) {
                try {
                    $value = vsprintf($value, $args);
                } catch (\Throwable $e) {
                    $value = $key;
                }
            }
            return $value;
        }

        /** @param array<int,string|int|float> $args */
        public static function e(string $key, array $args = []): void
        {
            echo htmlspecialchars(self::t($key, $args), ENT_QUOTES, 'UTF-8');
        }
    }
}

if (!class_exists('ModoShare')) {
    final class ModoShare
    {
        public const ID = MODO_SHARE_ID;
        public const VERSION = MODO_SHARE_VERSION;
        public const PREFIX = 'msh_';
        private static bool $booted = false;

        /** @var array<string,string>|null */
        private static ?array $settingsCache = null;

        /** @var array<string,string> */
        private static array $defaults = [
            'networks' => 'facebook,x,linkedin,whatsapp,telegram,email,copy',
            'style' => 'buttons',
            'labels' => '1',
            'heading' => 'Share this page',
        ];

        public static function init(): void
        {
            if (self::$booted) {
                return;
            }
            self::$booted = true;

            if (function_exists('register_plugin')) {
                register_plugin(
                    self::ID,
                    'Modo Share',
                    self::VERSION,
                    'multicolor-rgb',
                    'https://ko-fi.com/multicolorplugins',
                    self::t('Privacy-friendly share buttons for Facebook, X, LinkedIn, WhatsApp, Telegram, e-mail and copy link.'),
                    'settings',
                    'ModoShare_Admin::render'
                );
            }
            if (defined('IN_ADMIN') && IN_ADMIN === true
                && function_exists('createSideMenu')
                && class_exists('\Core\Auth')
                && \Core\Auth::can('manage_settings')) {
                createSideMenu(
                    self::ID,
                    self::t('Modo Share'),
                    self::ID,
                    '<svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.7 10.7l6.6-3.4M8.7 13.3l6.6 3.4M6 15a3 3 0 100-6 3 3 0 000 6zm12-5a3 3 0 100-6 3 3 0 000 6zm0 11a3 3 0 100-6 3 3 0 000 6z"/></svg>'
                );
            }

            if (defined('IN_ADMIN') && IN_ADMIN === true) {
                ModoShare_Admin::init();
            } elseif (class_exists('\Core\Hooks')) {
                \Core\Hooks::addFilter('the_content', [ModoShare_Frontend::class, 'filterContent'], 20);
                \Core\Hooks::addAction('theme-footer', [ModoShare_Frontend::class, 'footerAssets']);
            }
        }

        /** @return array<string,string> */
        public static function settings(): array
        {
            if (self::$settingsCache !== null) {
                return self::$settingsCache;
            }
            $settings = self::$defaults;
            try {
                $db = \Core\Database::getConnection();
                foreach ($db->query("SELECT key, value FROM settings WHERE key GLOB 'msh_*'")->fetchAll() ?: [] as $row) {
                    $key = (string) ($row['key'] ?? '');
                    if (str_starts_with($key, self::PREFIX)) {
                        $settings[substr($key, strlen(self::PREFIX))] = (string) ($row['value'] ?? '');
                    }
                }
            } catch (\Throwable $e) {
                // Defaults.
            }
            self::$settingsCache = $settings;
            return $settings;
        }

        public static function opt(string $key, ?string $default = null): string
        {
            $settings = self::settings();
            return (string) ($settings[$key] ?? $default ?? self::$defaults[$key] ?? '');
        }

        public static function setOption(string $key, string $value): void
        {
            try {
                $db = \Core\Database::getConnection();
                $stmt = $db->prepare("INSERT INTO settings (key, value) VALUES (:k, :v) ON CONFLICT(key) DO UPDATE SET value = :v2");
                $stmt->execute([':k' => self::PREFIX . $key, ':v' => $value, ':v2' => $value]);
                if (self::$settingsCache !== null) {
                    self::$settingsCache[$key] = $value;
                }
            } catch (\Throwable $e) {
                // Silent.
            }
        }

        public static function assetUrl(string $file): string
        {
            $base = class_exists('\Core\Router') ? rtrim(\Core\Router::getBaseSubdirectory(), '/') : '';
            return $base . '/plugins/' . self::ID . '/assets/' . ltrim($file, '/') . '?v=' . rawurlencode(self::VERSION);
        }

        public static function sanitizeUrl(string $url): string
        {
            $url = trim(strip_tags($url));
            if ($url === '') {
                return '';
            }
            if (preg_match('#^(https?://|mailto:|tel:)#i', $url)) {
                return $url;
            }
            if ($url[0] === '/' && !str_starts_with($url, '//')) {
                return $url;
            }
            return '';
        }

        public static function adminUrl(string $query = ''): string
        {
            $base = class_exists('\Core\Router') ? rtrim(\Core\Router::getBaseSubdirectory(), '/') : '';
            $url = $base . '/admin/plugins.php?id=' . urlencode(self::ID);
            return $query !== '' ? $url . '&' . ltrim($query, '&') : $url;
        }

        public static function t(string $key, array $args = []): string
        {
            return ModoShare_I18n::t($key, $args);
        }

        /** @param array<int,string|int|float> $args */
        public static function e(string $key, array $args = []): void
        {
            echo htmlspecialchars(self::t($key, $args), ENT_QUOTES, 'UTF-8');
        }
    }
}

if (!class_exists('ModoShare_Frontend')) {
    final class ModoShare_Frontend
    {
        private static bool $rendered = false;
        private static bool $assetsDone = false;

        public static function filterContent(string $content): string
        {
            if (defined('IN_ADMIN') && IN_ADMIN === true) {
                return $content;
            }
            if ($content === '' || stripos($content, '[modo_share') === false) {
                return $content;
            }
            $result = preg_replace_callback('/\[modo_share\b([^\]]*)\]/i', static function (array $m): string {
                $attrs = self::parseAttributes((string) $m[1]);
                $html = self::render($attrs);
                if ($html !== '') {
                    self::$rendered = true;
                }
                return $html;
            }, $content);
            return $result === null ? $content : $result;
        }

        /** @param array<string,string> $attrs */
        public static function render(array $attrs = []): string
        {
            $defaults = array_map('trim', explode(',', ModoShare::opt('networks', 'facebook,x,linkedin,whatsapp,telegram,email,copy')));
            $networks = $defaults;
            if (isset($attrs['networks']) && trim($attrs['networks']) !== '') {
                $networks = array_map('trim', explode(',', (string) $attrs['networks']));
            }
            $allowed = ['facebook', 'x', 'linkedin', 'whatsapp', 'telegram', 'email', 'copy'];
            $networks = array_values(array_intersect($allowed, array_map('strtolower', $networks)));
            if ($networks === []) {
                return '';
            }

            $url = trim((string) ($attrs['url'] ?? ''));
            if ($url === '') {
                $url = self::currentUrl();
            }
            $url = ModoShare::sanitizeUrl($url);
            if ($url === '') {
                return '';
            }
            $title = trim((string) ($attrs['title'] ?? ''));
            if ($title === '') {
                $title = self::currentTitle();
            }
            $style = in_array(ModoShare::opt('style', 'buttons'), ['buttons', 'icons'], true) ? ModoShare::opt('style', 'buttons') : 'buttons';
            if (isset($attrs['style']) && in_array($attrs['style'], ['buttons', 'icons'], true)) {
                $style = $attrs['style'];
            }
            $showLabels = ModoShare::opt('labels', '1') === '1';
            if (isset($attrs['labels'])) {
                $showLabels = in_array(strtolower((string) $attrs['labels']), ['1', 'true', 'yes'], true);
            }
            $heading = trim((string) ($attrs['heading'] ?? ModoShare::opt('heading', '')));
            $encodedUrl = rawurlencode($url);
            $encodedTitle = rawurlencode($title);

            $html = '<div class="modo-share modo-share--' . $style . '" data-modo-share data-share-url="' . self::esc($url) . '">';
            if ($heading !== '') {
                $html .= '<div class="modo-share__label">' . self::esc($heading) . '</div>';
            }
            $html .= '<div class="modo-share__buttons">';
            foreach ($networks as $network) {
                $html .= self::button($network, $encodedUrl, $encodedTitle, $showLabels, $url, $title);
            }
            $html .= '</div></div>';
            return $html;
        }

        private static function button(string $network, string $u, string $t, bool $labels, string $url, string $title): string
        {
            $label = ModoShare::t(ucfirst($network === 'x' ? 'X' : $network));
            $href = '';
            $extra = '';
            switch ($network) {
                case 'facebook':
                    $href = 'https://www.facebook.com/sharer/sharer.php?u=' . $u;
                    break;
                case 'x':
                    $href = 'https://twitter.com/intent/tweet?url=' . $u . '&text=' . $t;
                    break;
                case 'linkedin':
                    $href = 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u;
                    break;
                case 'whatsapp':
                    $href = 'https://wa.me/?text=' . rawurlencode($title . ' ' . $url);
                    break;
                case 'telegram':
                    $href = 'https://t.me/share/url?url=' . $u . '&text=' . $t;
                    break;
                case 'email':
                    $href = 'mailto:?subject=' . $t . '&body=' . rawurlencode($url);
                    break;
                case 'copy':
                    return '<button type="button" class="modo-share__btn modo-share__btn--copy" data-modo-share-copy="' . self::esc($url) . '" aria-label="' . self::esc(ModoShare::t('Copy link')) . '"><span class="modo-share__icon" aria-hidden="true">🔗</span>' . ($labels ? '<span class="modo-share__text">' . self::esc(ModoShare::t('Copy link')) . '</span>' : '') . '</button>';
                default:
                    return '';
            }
            return '<a class="modo-share__btn modo-share__btn--' . self::esc($network) . '" href="' . self::esc($href) . '" target="_blank" rel="noopener noreferrer nofollow" aria-label="' . self::esc(sprintf(ModoShare::t('Share on %s'), $label)) . '">'
                . '<span class="modo-share__icon" aria-hidden="true">' . self::icon($network) . '</span>'
                . ($labels ? '<span class="modo-share__text">' . self::esc($label) . '</span>' : '')
                . '</a>';
        }

        private static function icon(string $network): string
        {
            $map = [
                'facebook' => 'f',
                'x' => 'X',
                'linkedin' => 'in',
                'whatsapp' => '☎',
                'telegram' => '✈',
                'email' => '✉',
            ];
            return $map[$network] ?? '↗';
        }

        public static function footerAssets(): void
        {
            if (defined('IN_ADMIN') && IN_ADMIN === true) {
                return;
            }
            if (!self::$rendered || self::$assetsDone) {
                return;
            }
            self::$assetsDone = true;
            echo '<link rel="stylesheet" href="' . self::esc(ModoShare::assetUrl('share.css')) . '">' . PHP_EOL;
            echo '<script src="' . self::esc(ModoShare::assetUrl('share.js')) . '" defer></script>' . PHP_EOL;
        }

        private static function currentUrl(): string
        {
            if (class_exists('\ThemeState') && !empty(\ThemeState::$currentPage) && function_exists('page_url')) {
                $url = (string) page_url(\ThemeState::$currentPage, false);
                if ($url !== '' && !preg_match('#^https?://#i', $url)) {
                    $base = class_exists('\Core\Router') ? rtrim((string) \Core\Router::getSiteUrl(), '/') : '';
                    $url = $base . '/' . ltrim($url, '/');
                }
                return $url;
            }
            $base = class_exists('\Core\Router') ? rtrim((string) \Core\Router::getSiteUrl(), '/') : '';
            $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
            return $base . ($path !== '' ? $path : '/');
        }

        private static function currentTitle(): string
        {
            if (class_exists('\ThemeState') && !empty(\ThemeState::$currentPage['title'])) {
                return (string) \ThemeState::$currentPage['title'];
            }
            return function_exists('get_the_title') ? (string) get_the_title() : '';
        }

        /** @param array<string,string> $raw @return array<string,string> */
        private static function parseAttributes(string $raw): array
        {
            $attrs = [];
            if (preg_match_all('/([a-zA-Z0-9_\-]+)\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s]+))/', $raw, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $value = $match[3] !== '' ? $match[3] : ($match[4] !== '' ? $match[4] : $match[5]);
                    $attrs[strtolower($match[1])] = $value;
                }
            }
            return $attrs;
        }

        private static function esc(string $value): string
        {
            return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        }
    }
}

if (!class_exists('ModoShare_Admin')) {
    final class ModoShare_Admin
    {
        public static function init(): void
        {
            self::handleActions();
            if (class_exists('\Core\Hooks')) {
                \Core\Hooks::addAction('admin_head', [self::class, 'headAssets']);
            }
        }

        private static function handleActions(): void
        {
            if (!class_exists('\Core\Auth') || !\Core\Auth::can('manage_settings')) {
                return;
            }
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset($_POST['msh_save'])) {
                return;
            }
            if (($_GET['id'] ?? '') !== ModoShare::ID) {
                return;
            }
            if (!\Core\Security::verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
                self::redirect('msh_notice=csrf');
            }
            $networks = $_POST['networks'] ?? [];
            $networks = is_array($networks) ? array_values(array_intersect(['facebook', 'x', 'linkedin', 'whatsapp', 'telegram', 'email', 'copy'], array_map('strval', $networks))) : [];
            if ($networks === []) {
                $networks = ['facebook', 'x', 'linkedin', 'whatsapp', 'telegram', 'email', 'copy'];
            }
            ModoShare::setOption('networks', implode(',', $networks));
            ModoShare::setOption('style', ($_POST['style'] ?? 'buttons') === 'icons' ? 'icons' : 'buttons');
            ModoShare::setOption('labels', isset($_POST['labels']) ? '1' : '0');
            ModoShare::setOption('heading', trim(strip_tags((string) ($_POST['heading'] ?? ''))));
            if (class_exists('\Core\Audit')) {
                \Core\Audit::log('modo_share.settings', ModoShare::ID);
            }
            self::redirect('msh_notice=saved');
        }

        public static function headAssets(): void
        {
            if (($_GET['id'] ?? '') !== ModoShare::ID) {
                return;
            }
            echo '<link rel="stylesheet" href="' . self::esc(ModoShare::assetUrl('admin.css')) . '">' . PHP_EOL;
        }

        public static function render(): void
        {
            if (!class_exists('\Core\Auth') || !\Core\Auth::can('manage_settings')) {
                echo '<div class="card"><p>' . self::esc(ModoShare::t('You do not have permission to manage share buttons.')) . '</p></div>';
                return;
            }
            $notice = (string) ($_GET['msh_notice'] ?? '');
            $selected = array_map('trim', explode(',', ModoShare::opt('networks', '')));
            $all = ['facebook' => 'Facebook', 'x' => 'X (Twitter)', 'linkedin' => 'LinkedIn', 'whatsapp' => 'WhatsApp', 'telegram' => 'Telegram', 'email' => 'E-mail', 'copy' => 'Copy link'];
            ?>
            <div class="msh-admin">
                <div class="page-header"><div><h1 class="page-title"><?= self::esc(ModoShare::t('Modo Share')) ?></h1>
                    <p style="color:var(--text-muted);font-size:13px;margin:4px 0 0;"><?= self::esc(ModoShare::t('Privacy-friendly share buttons without third-party scripts.')) ?></p></div></div>
                <?php if ($notice === 'saved'): ?><div class="card" style="border-left:4px solid var(--success);padding:12px;margin-bottom:16px;"><?= self::esc(ModoShare::t('Settings saved.')) ?></div><?php elseif ($notice === 'csrf'): ?><div class="card" style="border-left:4px solid var(--danger);padding:12px;margin-bottom:16px;"><?= self::esc(ModoShare::t('Invalid security token.')) ?></div><?php endif; ?>
                <form method="post" action="<?= self::esc(ModoShare::adminUrl()) ?>" class="card msh-settings">
                    <input type="hidden" name="csrf_token" value="<?= self::esc(\Core\Security::generateCsrfToken()) ?>">
                    <input type="hidden" name="msh_save" value="1">
                    <h2><?= self::esc(ModoShare::t('Settings')) ?></h2>
                    <div class="form-group">
                        <span class="form-label"><?php ModoShare::e('Networks'); ?></span>
                        <div class="msh-checks">
                            <?php foreach ($all as $key => $label): ?>
                                <label class="msh-check"><input type="checkbox" name="networks[]" value="<?= self::esc($key) ?>"<?= in_array($key, $selected, true) ? ' checked' : '' ?>> <span><?= self::esc($label) ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="msh-grid">
                        <div class="form-group"><label class="form-label" for="msh-style"><?php ModoShare::e('Style'); ?></label>
                            <select class="form-control" id="msh-style" name="style">
                                <option value="buttons"<?= ModoShare::opt('style') === 'buttons' ? ' selected' : '' ?>><?php ModoShare::e('Buttons with labels'); ?></option>
                                <option value="icons"<?= ModoShare::opt('style') === 'icons' ? ' selected' : '' ?>><?php ModoShare::e('Compact icons'); ?></option>
                            </select></div>
                        <div class="form-group"><label class="form-label" for="msh-heading"><?php ModoShare::e('Heading (optional)'); ?></label>
                            <input class="form-control" id="msh-heading" name="heading" value="<?= self::esc(ModoShare::opt('heading')) ?>"></div>
                    </div>
                    <label class="msh-check"><input type="checkbox" name="labels" value="1"<?= ModoShare::opt('labels') === '1' ? ' checked' : '' ?>> <span><?php ModoShare::e('Show network names'); ?></span></label>
                    <div class="msh-actions"><button type="submit" class="btn btn-primary"><?php ModoShare::e('Save settings'); ?></button></div>
                </form>
                <div class="card msh-help">
                    <h2><?php ModoShare::e('Shortcode'); ?></h2>
                    <pre><code>[modo_share]
[modo_share networks="facebook,x,linkedin,email"]
[modo_share networks="facebook,x" labels="0"]</code></pre>
                    <h2><?php ModoShare::e('Template function'); ?></h2>
                    <pre><code>&lt;?php echo modo_share(['networks' =&gt; 'facebook,x,linkedin']); ?&gt;</code></pre>
                    <p><?php ModoShare::e('The plugin does not load any third-party scripts. Share links open in a new tab; the copy button uses the local clipboard API.'); ?></p>
                </div>
            </div>
            <?php
        }

        private static function redirect(string $query): void
        {
            if (!headers_sent()) {
                header('Location: ' . ModoShare::adminUrl($query), true, 303);
            }
            exit;
        }

        private static function esc(string $value): string
        {
            return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        }
    }
}

if (!function_exists('modo_share')) {
    /** @param array<string,mixed> $args */
    function modo_share(array $args = []): string
    {
        return ModoShare_Frontend::render($args);
    }
}

ModoShare::init();
