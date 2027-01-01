<?php
/**
 * Lightweight theme update metadata client.
 */

if (!class_exists('ThemeUpdateChecker')):
class ThemeUpdateChecker {
    public $theme = '';
    public $metadataUrl = '';
    protected $optionName = '';
    protected static $filterPrefix = 'tuc_request_update_';

    public function __construct($theme, $metadataUrl, $enableAutomaticChecking = true) {
        $this->theme = (string) $theme;
        $this->metadataUrl = (string) $metadataUrl;
        $this->optionName = 'external_theme_updates-' . $this->theme;
        add_filter('site_transient_update_themes', array($this, 'injectUpdate'));
        add_action('delete_site_transient_update_themes', array($this, 'deleteStoredData'));
    }

    public function requestUpdate($queryArgs = array()) {
        $queryArgs['installed_version'] = $this->getInstalledVersion();
        $queryArgs = apply_filters(self::$filterPrefix . 'query_args-' . $this->theme, $queryArgs);
        $options = apply_filters(self::$filterPrefix . 'options-' . $this->theme, array('timeout' => 5));
        $url = $this->metadataUrl;
        if (!empty($queryArgs)) {
            $url = add_query_arg($queryArgs, $url);
        }
        $result = wp_remote_get($url, $options);
        $themeUpdate = null;
        $code = wp_remote_retrieve_response_code($result);
        $body = wp_remote_retrieve_body($result);
        if ($code == 200 && !empty($body)) {
            $themeUpdate = ThemeUpdate::fromJson($body);
            if ($themeUpdate !== null && version_compare($themeUpdate->version, $this->getInstalledVersion(), '<=')) {
                $themeUpdate = null;
            }
        }
        return apply_filters(self::$filterPrefix . 'result-' . $this->theme, $themeUpdate, $result);
    }

    public function getInstalledVersion() {
        if (function_exists('wp_get_theme')) {
            $theme = wp_get_theme($this->theme);
            return $theme->get('Version');
        }
        return '';
    }

    public function checkForUpdates() {
        $state = get_option($this->optionName);
        if (!is_object($state)) {
            $state = new StdClass();
            $state->lastCheck = 0;
            $state->checkedVersion = '';
            $state->update = null;
        }
        $state->lastCheck = time();
        $state->checkedVersion = $this->getInstalledVersion();
        update_option($this->optionName, $state);
        update_option('git_theme_update_last_check', time(), false);
        $state->update = $this->requestUpdate();
        update_option($this->optionName, $state);
        update_option('git_theme_update_last_check', time(), false);
    }

    public function injectUpdate($updates) {
        $state = get_option($this->optionName);
        if (!empty($state) && isset($state->update) && !empty($state->update)) {
            $updates->response[$this->theme] = $state->update->toWpFormat();
        }
        return $updates;
    }

    public function deleteStoredData() {
        delete_option($this->optionName);
    }
}
endif;

if (!class_exists('ThemeUpdate')):
class ThemeUpdate {
    public $version;
    public $details_url;
    public $download_url;

    public static function fromJson($json) {
        $apiResponse = json_decode($json);
        if (empty($apiResponse) || !is_object($apiResponse)) {
            return null;
        }
        $valid = isset($apiResponse->version) && !empty($apiResponse->version)
            && isset($apiResponse->details_url) && !empty($apiResponse->details_url);
        if (!$valid) {
            return null;
        }
        $update = new self();
        foreach (get_object_vars($apiResponse) as $key => $value) {
            $update->$key = $value;
        }
        return $update;
    }

    public function toWpFormat() {
        $update = array(
            'new_version' => $this->version,
            'url' => $this->details_url,
        );
        if (!empty($this->download_url)) {
            $update['package'] = $this->download_url;
        }
        return $update;
    }
}
endif;
